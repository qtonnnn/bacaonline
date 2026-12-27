<?php
declare(strict_types=1);

/**
 * Mengambil nilai konfigurasi menggunakan notasi titik (contoh: 'db.host').
 */
function config(string $key, mixed $default = null): mixed
{
    static $settings = null;
    if ($settings === null) {
        $settings = require dirname(__DIR__) . '/config/app.php';
    }

    $segments = explode('.', $key);
    $value = $settings;
    foreach ($segments as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }

    return $value;
}

/**
 * Escape teks untuk output HTML agar aman dari XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Membentuk URL relatif/aset sesuai prefix halaman (mis. '../' untuk admin/).
 */
function asset(string $path, string $basePath = ''): string
{
    $cleanPath = ltrim($path, '/');
    return $basePath . $cleanPath;
}

/**
 * Membuat slug ID buku konsisten dengan aturan proyek (huruf kecil + tanda hubung).
 */
function book_slug(string $title): string
{
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-');
}

/**
 * Mengarahkan browser ke halaman tujuan dengan aman lalu menghentikan eksekusi.
 */
function redirect_to(string $url, int $statusCode = 302): never
{
    header('Location: ' . $url, true, $statusCode);
    exit;
}

/**
 * Mengirim respons JSON standar untuk endpoint dinamis di tahap berikutnya.
 */
function json_response(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
