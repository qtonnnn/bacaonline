<?php
declare(strict_types=1);

/**
 * Mengembalikan koneksi PDO MySQL tunggal (lazy connection).
 * Sengaja tidak dipanggil di bootstrap agar halaman tetap berjalan sebelum database disiapkan.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = (string) config('db.host', '127.0.0.1');
    $port = (string) config('db.port', '3306');
    $name = (string) config('db.name', 'aryabook');
    $user = (string) config('db.user', 'root');
    $pass = (string) config('db.pass', '');
    $charset = (string) config('db.charset', 'utf8mb4');

    if ($name === '') {
        throw new RuntimeException('Konfigurasi database (DB_NAME) belum diisi.');
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $name, $charset);
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}
