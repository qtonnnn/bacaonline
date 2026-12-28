<?php
declare(strict_types=1);

$config = [
    'app_name' => 'AryaBook',
    'app_tagline' => 'Baca Online Elegan',
    'default_description' => 'AryaBook · Baca buku online berbahasa Indonesia dengan tampilan tenang dan elegan.',
    'locale' => 'id_ID',
    'timezone' => 'Asia/Jakarta',
    'base_url' => '',

    // Daftar navigasi publik (dipakai oleh app/partials/header.php)
    'public_nav' => [
        'index' => ['label' => 'Beranda', 'href' => 'index.php'],
        'jelajah' => ['label' => 'Jelajah', 'href' => 'jelajah.php'],
        'koleksi' => ['label' => 'Koleksi', 'href' => 'koleksi.php'],
        'bisnis' => ['label' => 'Bisnis', 'href' => 'bisnis.php'],
        'tentang' => ['label' => 'Tentang', 'href' => 'tentang.php'],
    ],

    // Daftar navigasi panel admin (dipakai oleh app/partials/admin/sidebar.php)
    'admin_nav' => [
        'index' => ['label' => 'Dasbor', 'href' => 'index.php', 'icon' => 'fas fa-th-large'],
        'buku' => ['label' => 'Buku', 'href' => 'buku.php', 'icon' => 'fas fa-book'],
        'buku-form' => ['label' => 'Tambah buku', 'href' => 'buku-form.php', 'icon' => 'fas fa-plus'],
    ],

    // Halaman tujuan aman untuk parameter ?next= pada masuk.php (cegah open redirect)
    'allowed_redirects' => [
        'index.php',
        'jelajah.php',
        'koleksi.php',
        'bisnis.php',
        'tentang.php',
        'buku.php',
        'reader.php',
    ],

    // Konfigurasi MySQL (lazy connection: hanya dipakai saat migrasi database aktif)
    // Di InfinityFree, isi nilai ini lewat variabel lingkungan atau file lokal yang tidak di-commit.
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_NAME') ?: '',
        'user' => getenv('DB_USER') ?: '',
        'pass' => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
];

$localConfigPath = __DIR__ . '/local.php';
if (is_file($localConfigPath)) {
    $localConfig = require $localConfigPath;
    if (is_array($localConfig)) {
        $config = array_replace_recursive($config, $localConfig);
    }
}

return $config;
