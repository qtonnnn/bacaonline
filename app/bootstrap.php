<?php
declare(strict_types=1);

/**
 * Bootstrap inti AryaBook (PHP native, tanpa dependency eksternal).
 * Dimuat sekali di bagian paling atas setiap halaman .php.
 */

require_once __DIR__ . '/core/helpers.php';
require_once __DIR__ . '/core/security.php';
require_once __DIR__ . '/core/view.php';
require_once __DIR__ . '/core/database.php';
require_once __DIR__ . '/core/auth.php';
require_once __DIR__ . '/core/upload.php';
require_once __DIR__ . '/core/books.php';
require_once __DIR__ . '/core/reader.php';

date_default_timezone_set((string) config('timezone', 'Asia/Jakarta'));
send_security_headers();
