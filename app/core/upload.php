<?php
declare(strict_types=1);

/**
 * Helper unggah dan hapus berkas sampul buku secara aman.
 * Hanya mengizinkan JPG, PNG, dan WebP maksimal 2 MB dengan pemeriksaan MIME asli.
 */

const COVER_UPLOAD_MAX_BYTES = 2 * 1024 * 1024;
const COVER_UPLOAD_REL_DIR = 'uploads/covers';

const COVER_ALLOWED_MIME = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];

/**
 * Memvalidasi dan menyimpan berkas unggahan sampul ke uploads/covers/.
 *
 * @return array{ok: bool, path: ?string, error: ?string}
 */
function store_cover_upload(array $file): array
{
    $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'path' => null, 'error' => 'Pilih file gambar sampul terlebih dahulu.'];
    }

    if ($errorCode !== UPLOAD_ERR_OK) {
        if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
            return ['ok' => false, 'path' => null, 'error' => 'Ukuran gambar melebihi batas maksimal 2 MB.'];
        }
        return ['ok' => false, 'path' => null, 'error' => 'Gagal mengunggah gambar sampul. Silakan coba lagi.'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > COVER_UPLOAD_MAX_BYTES) {
        return ['ok' => false, 'path' => null, 'error' => 'Ukuran gambar harus di antara 1 byte hingga 2 MB.'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'path' => null, 'error' => 'Berkas unggahan tidak valid.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo !== false ? (string) finfo_file($finfo, $tmpPath) : '';
    if ($finfo !== false) {
        finfo_close($finfo);
    }

    if (!isset(COVER_ALLOWED_MIME[$mime])) {
        return ['ok' => false, 'path' => null, 'error' => 'Format gambar harus JPG, PNG, atau WebP.'];
    }

    $imageInfo = @getimagesize($tmpPath);
    if ($imageInfo === false) {
        return ['ok' => false, 'path' => null, 'error' => 'Berkas yang diunggah bukan gambar yang valid.'];
    }

    $rootDir = dirname(__DIR__, 2);
    $targetDir = $rootDir . '/' . COVER_UPLOAD_REL_DIR;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        return ['ok' => false, 'path' => null, 'error' => 'Folder unggahan sampul tidak dapat dibuat.'];
    }

    ensure_upload_htaccess($targetDir);

    $ext = COVER_ALLOWED_MIME[$mime];
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = $targetDir . '/' . $filename;

    if (!move_uploaded_file($tmpPath, $destination)) {
        return ['ok' => false, 'path' => null, 'error' => 'Berkas sampul gagal disimpan ke server.'];
    }

    return [
        'ok' => true,
        'path' => COVER_UPLOAD_REL_DIR . '/' . $filename,
        'error' => null,
    ];
}

/**
 * Menghapus berkas sampul yang sebelumnya diunggah bila berada di dalam uploads/covers/.
 */
function delete_cover_file(?string $relativePath): void
{
    $clean = trim((string) ($relativePath ?? ''));
    if ($clean === '' || !str_starts_with($clean, COVER_UPLOAD_REL_DIR . '/')) {
        return;
    }

    $filename = basename($clean);
    if ($filename === '' || $clean !== COVER_UPLOAD_REL_DIR . '/' . $filename) {
        return;
    }

    $fullPath = dirname(__DIR__, 2) . '/' . COVER_UPLOAD_REL_DIR . '/' . $filename;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

/**
 * Memasang .htaccess di folder unggahan untuk mematikan eksekusi skrip PHP.
 */
function ensure_upload_htaccess(string $targetDir): void
{
    $htaccessPath = $targetDir . '/.htaccess';
    if (is_file($htaccessPath)) {
        return;
    }

    $rules = "# Larang eksekusi skrip di folder unggahan sampul\n"
        . "<FilesMatch \"\\.(php|phtml|php3|php4|php5|php7|php8|phar)$\">\n"
        . "    Order allow,deny\n"
        . "    Deny from all\n"
        . "</FilesMatch>\n"
        . "Options -Indexes\n";
    @file_put_contents($htaccessPath, $rules);
}
