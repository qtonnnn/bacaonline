<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Metode tidak diizinkan.'], 405);
}

$user = current_user();
if ($user === null) {
    json_response(['ok' => false, 'error' => 'Silakan masuk terlebih dahulu.'], 401);
}

$rawBody = file_get_contents('php://input');
$jsonBody = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;
$payload = is_array($jsonBody) ? $jsonBody : $_POST;

$csrfToken = $payload['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if (!csrf_verify(is_string($csrfToken) ? $csrfToken : null)) {
    json_response(['ok' => false, 'error' => 'Token CSRF tidak valid.'], 403);
}

$action = trim((string) ($payload['action'] ?? ''));
$userId = (int) $user['id'];

try {
    if ($action === 'progress') {
        $bookId = (int) ($payload['book_id'] ?? 0);
        if ($bookId <= 0) {
            json_response(['ok' => false, 'error' => 'ID buku tidak valid.'], 422);
        }

        $chapterId = isset($payload['chapter_id']) ? (int) $payload['chapter_id'] : null;
        $scrollY = max(0, (int) ($payload['scroll_y'] ?? 0));
        $percent = isset($payload['percent']) ? max(0, min(100, (int) $payload['percent'])) : null;

        save_reading_progress($userId, $bookId, $chapterId, $scrollY);

        if ($percent !== null) {
            $status = $percent >= 100 ? 'selesai' : 'sedang';
            upsert_collection_item($userId, $bookId, $status, $percent);
        }

        json_response(['ok' => true]);
    }

    if ($action === 'preferences') {
        $theme = (string) ($payload['theme'] ?? 'light');
        $font = (string) ($payload['font'] ?? 'serif');
        $sizePx = (int) ($payload['size_px'] ?? 20);
        $bookmark = !empty($payload['bookmark']);

        save_reader_preferences($userId, $theme, $font, $sizePx, $bookmark);
        json_response(['ok' => true]);
    }

    json_response(['ok' => false, 'error' => 'Aksi tidak dikenal.'], 400);
} catch (Throwable $error) {
    json_response(['ok' => false, 'error' => 'Gagal menyimpan status baca.'], 500);
}
