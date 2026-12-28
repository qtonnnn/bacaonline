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

$csrfToken = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if (!csrf_verify(is_string($csrfToken) ? $csrfToken : null)) {
    json_response(['ok' => false, 'error' => 'Token CSRF tidak valid.'], 403);
}

$action = trim((string) ($_POST['action'] ?? ''));
$bookSlug = trim((string) ($_POST['book_slug'] ?? ''));
$bookIdInput = isset($_POST['book_id']) ? (int) $_POST['book_id'] : 0;

try {
    $bookId = $bookIdInput;
    if ($bookId <= 0 && $bookSlug !== '') {
        $book = find_published_book_by_slug($bookSlug);
        $bookId = $book !== null ? (int) $book['id'] : 0;
    }

    if ($bookId <= 0) {
        json_response(['ok' => false, 'error' => 'Buku tidak ditemukan.'], 404);
    }

    $userId = (int) $user['id'];
    if ($action === 'add') {
        $status = trim((string) ($_POST['status'] ?? 'ingin'));
        upsert_collection_item($userId, $bookId, $status);
        json_response(['ok' => true, 'message' => 'Buku ditambahkan ke koleksi.']);
    }

    if ($action === 'update_status') {
        $status = trim((string) ($_POST['status'] ?? 'ingin'));
        if (!in_array($status, VALID_COLLECTION_STATUSES, true)) {
            json_response(['ok' => false, 'error' => 'Status koleksi tidak valid.'], 422);
        }
        $progress = $status === 'selesai' ? 100 : null;
        upsert_collection_item($userId, $bookId, $status, $progress);
        json_response(['ok' => true, 'message' => 'Status koleksi diperbarui.']);
    }

    if ($action === 'remove') {
        remove_collection_item($userId, $bookId);
        json_response(['ok' => true, 'message' => 'Buku dihapus dari koleksi.']);
    }

    json_response(['ok' => false, 'error' => 'Aksi tidak dikenal.'], 400);
} catch (Throwable $error) {
    json_response(['ok' => false, 'error' => 'Gagal memproses koleksi. Pastikan database siap.'], 500);
}
