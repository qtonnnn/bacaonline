<?php
declare(strict_types=1);

/**
 * Memulai sesi PHP dengan pengaturan cookie yang aman bila belum aktif.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Mengambil atau membuat token CSRF per sesi untuk melindungi formulir POST.
 */
function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

/**
 * Mencetak input tersembunyi token CSRF di dalam elemen <form>.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/**
 * Memvalidasi token CSRF yang dikirim dari formulir dengan perbandingan konstan.
 */
function csrf_verify(?string $token): bool
{
    start_secure_session();
    $expected = $_SESSION['_csrf_token'] ?? '';
    if (!is_string($expected) || $expected === '' || !is_string($token) || $token === '') {
        return false;
    }

    return hash_equals($expected, $token);
}

/**
 * Menyaring tujuan redirect ?next= agar hanya mengarah ke halaman internal yang diizinkan.
 */
function safe_redirect_target(?string $rawTarget, string $fallback = 'koleksi.php'): string
{
    $candidate = trim((string) ($rawTarget ?? ''));
    if ($candidate === '' || str_starts_with($candidate, '//') || str_contains($candidate, '://')) {
        return $fallback;
    }

    if (preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:/', $candidate) === 1) {
        return $fallback;
    }

    $parts = explode('?', $candidate, 2);
    $file = $parts[0];
    $allowed = config('allowed_redirects', []);
    if (!is_array($allowed) || !in_array($file, $allowed, true)) {
        return $fallback;
    }

    return $candidate;
}

/**
 * Menambahkan header keamanan dasar yang ringan dan kompatibel dengan InfinityFree.
 */
function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
