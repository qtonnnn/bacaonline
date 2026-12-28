<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_admin('masuk.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('buku.php');
}

if (!csrf_verify($_POST['_csrf'] ?? null)) {
    set_flash('admin_error', 'Permintaan hapus tidak valid (token CSRF tidak sesuai).');
    redirect_to('buku.php');
}

$bookId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($bookId <= 0) {
    set_flash('admin_error', 'ID buku tidak valid.');
    redirect_to('buku.php');
}

try {
    $coverPath = delete_book_by_id($bookId);
    if ($coverPath !== null) {
        delete_cover_file($coverPath);
    }
    set_flash('admin_flash', 'Buku berhasil dihapus dari katalog.');
} catch (Throwable $error) {
    set_flash('admin_error', 'Gagal menghapus buku. Pastikan koneksi database siap.');
}

redirect_to('buku.php');
