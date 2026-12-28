<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';
$adminUser = require_admin('masuk.php');

$bookId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_id'])) {
    $bookId = (int) $_POST['book_id'];
}
$isEdit = $bookId > 0;

$genres = [];
$dbError = '';
$notFound = false;
$existingCoverPath = null;

$form = [
    'title' => '',
    'slug' => '',
    'author' => '',
    'genre_id' => '',
    'custom_genre' => '',
    'year' => '',
    'pages' => '',
    'rating' => '0.00',
    'synopsis' => '',
    'quote' => '',
    'cover_mode' => 'tema',
    'cover_class' => 'cover-1',
    'cover_icon' => 'fas fa-feather',
    'cover_image_path' => '',
    'status' => 'draf',
    'akses' => 'gratis',
];
$chapters = [];
$errors = [];

try {
    $genres = fetch_all_genres();

    if ($isEdit && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $existingBook = fetch_book_with_chapters($bookId);
        if ($existingBook === null) {
            $notFound = true;
        } else {
            $form['title'] = (string) $existingBook['title'];
            $form['slug'] = (string) $existingBook['slug'];
            $form['author'] = (string) $existingBook['author'];
            $form['genre_id'] = $existingBook['genre_id'] !== null ? (string) $existingBook['genre_id'] : '';
            $form['year'] = $existingBook['year'] !== null ? (string) $existingBook['year'] : '';
            $form['pages'] = $existingBook['pages'] !== null ? (string) $existingBook['pages'] : '';
            $form['rating'] = number_format((float) ($existingBook['rating'] ?? 0), 2, '.', '');
            $form['synopsis'] = (string) $existingBook['synopsis'];
            $form['quote'] = (string) ($existingBook['quote'] ?? '');
            $form['cover_mode'] = ($existingBook['cover_mode'] ?? 'tema') === 'gambar' ? 'gambar' : 'tema';
            $form['cover_class'] = in_array((string) ($existingBook['cover_class'] ?? ''), BOOK_COVER_CLASSES, true) ? (string) $existingBook['cover_class'] : 'cover-1';
            $form['cover_icon'] = in_array((string) ($existingBook['cover_icon'] ?? ''), BOOK_COVER_ICONS, true) ? (string) $existingBook['cover_icon'] : 'fas fa-feather';
            $form['cover_image_path'] = (string) ($existingBook['cover_image_path'] ?? '');
            $form['status'] = ($existingBook['status'] ?? 'draf') === 'terbit' ? 'terbit' : 'draf';
            $form['akses'] = ($existingBook['akses'] ?? 'gratis') === 'anggota' ? 'anggota' : 'gratis';
            $chapters = is_array($existingBook['chapters'] ?? null) ? $existingBook['chapters'] : [];
        }
    }
} catch (Throwable $error) {
    $dbError = 'Database belum siap. Pastikan konfigurasi (DB_NAME, DB_USER, DB_PASS) sudah diisi dan schema.sql sudah dijalankan.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $dbError === '') {
    if (!csrf_verify($_POST['_csrf'] ?? null)) {
        $errors[] = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
        if ($isEdit) {
            $existingBook = fetch_book_with_chapters($bookId);
            if ($existingBook === null) {
                $notFound = true;
            } else {
                $existingCoverPath = is_string($existingBook['cover_image_path'] ?? null) ? $existingBook['cover_image_path'] : null;
                $form['rating'] = number_format((float) ($existingBook['rating'] ?? 0), 2, '.', '');
                $form['cover_image_path'] = (string) ($existingCoverPath ?? '');
            }
        }

        $form['title'] = trim((string) ($_POST['title'] ?? ''));
        $rawSlug = trim((string) ($_POST['slug'] ?? ''));
        $form['slug'] = book_slug($rawSlug !== '' ? $rawSlug : $form['title']);
        $form['author'] = trim((string) ($_POST['author'] ?? ''));
        $form['genre_id'] = trim((string) ($_POST['genre_id'] ?? ''));
        $form['custom_genre'] = trim((string) ($_POST['custom_genre'] ?? ''));
        $form['year'] = trim((string) ($_POST['year'] ?? ''));
        $form['pages'] = trim((string) ($_POST['pages'] ?? ''));
        $form['synopsis'] = trim((string) ($_POST['synopsis'] ?? ''));
        $form['quote'] = trim((string) ($_POST['quote'] ?? ''));
        $form['cover_mode'] = ($_POST['cover_mode'] ?? 'tema') === 'gambar' ? 'gambar' : 'tema';
        $form['cover_class'] = in_array((string) ($_POST['cover_class'] ?? ''), BOOK_COVER_CLASSES, true) ? (string) $_POST['cover_class'] : 'cover-1';
        $form['cover_icon'] = in_array((string) ($_POST['cover_icon'] ?? ''), BOOK_COVER_ICONS, true) ? (string) $_POST['cover_icon'] : 'fas fa-feather';
        $form['status'] = ($_POST['status'] ?? 'draf') === 'terbit' ? 'terbit' : 'draf';
        $form['akses'] = ($_POST['akses'] ?? 'gratis') === 'anggota' ? 'anggota' : 'gratis';

        $chapterTitles = $_POST['chapter_title'] ?? [];
        $chapterContents = $_POST['chapter_content'] ?? [];
        $chapters = [];
        if (is_array($chapterTitles) && is_array($chapterContents)) {
            $count = max(count($chapterTitles), count($chapterContents));
            for ($i = 0; $i < $count; $i++) {
                $chTitle = trim((string) ($chapterTitles[$i] ?? ''));
                $chContent = trim((string) ($chapterContents[$i] ?? ''));
                if ($chTitle !== '' || $chContent !== '') {
                    $chapters[] = ['title' => $chTitle !== '' ? $chTitle : 'Bab ' . ($i + 1), 'content' => $chContent];
                }
            }
        }

        if ($form['title'] === '') {
            $errors[] = 'Judul buku wajib diisi.';
        }
        if ($form['slug'] === '') {
            $errors[] = 'Slug buku tidak valid.';
        } elseif (!$notFound && is_book_slug_taken($form['slug'], $isEdit ? $bookId : null)) {
            $errors[] = 'Slug “' . $form['slug'] . '” sudah digunakan buku lain.';
        }
        if ($form['author'] === '') {
            $errors[] = 'Penulis wajib diisi.';
        }
        if ($form['genre_id'] === '__genre_baru__' && $form['custom_genre'] === '') {
            $errors[] = 'Isi nama genre baru.';
        }
        if ($form['year'] !== '') {
            $yearInt = filter_var($form['year'], FILTER_VALIDATE_INT);
            $maxYear = (int) date('Y') + 1;
            if ($yearInt === false || $yearInt < 1000 || $yearInt > $maxYear) {
                $errors[] = 'Tahun terbit harus berupa angka antara 1000 dan ' . $maxYear . '.';
            }
        }
        if ($form['pages'] !== '') {
            $pagesInt = filter_var($form['pages'], FILTER_VALIDATE_INT);
            if ($pagesInt === false || $pagesInt < 1) {
                $errors[] = 'Jumlah halaman harus berupa angka positif.';
            }
        }
        if ($form['synopsis'] === '') {
            $errors[] = 'Sinopsis wajib diisi.';
        }
        if ($form['status'] === 'terbit') {
            $hasFilledChapter = false;
            foreach ($chapters as $ch) {
                if ($ch['content'] !== '') {
                    $hasFilledChapter = true;
                    break;
                }
            }
            if (!$hasFilledChapter) {
                $errors[] = 'Buku perlu memiliki minimal satu bab berisi teks sebelum diterbitkan.';
            }
        }

        $newUploadedPath = null;
        $finalCoverPath = $form['cover_image_path'] !== '' ? $form['cover_image_path'] : null;

        if ($form['cover_mode'] === 'gambar') {
            $fileInput = $_FILES['cover_file'] ?? null;
            $hasUpload = is_array($fileInput) && (int) ($fileInput['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            if ($hasUpload) {
                $upload = store_cover_upload($fileInput);
                if (!$upload['ok']) {
                    $errors[] = (string) ($upload['error'] ?? 'Gambar sampul gagal diunggah.');
                } else {
                    $newUploadedPath = $upload['path'];
                    $finalCoverPath = $newUploadedPath;
                }
            } elseif ($finalCoverPath === null) {
                $errors[] = 'Unggah gambar sampul (JPG, PNG, atau WebP maksimal 2 MB).';
            }
        } else {
            $finalCoverPath = null;
        }

        if (!$notFound && $errors === []) {
            try {
                $resolvedGenreId = resolve_genre_id(
                    $form['genre_id'] !== '' && $form['genre_id'] !== '__genre_baru__' ? (int) $form['genre_id'] : null,
                    $form['genre_id'] === '__genre_baru__' ? $form['custom_genre'] : ''
                );

                save_book_with_chapters([
                    'genre_id' => $resolvedGenreId,
                    'title' => $form['title'],
                    'slug' => $form['slug'],
                    'author' => $form['author'],
                    'year' => $form['year'] !== '' ? (int) $form['year'] : null,
                    'pages' => $form['pages'] !== '' ? (int) $form['pages'] : null,
                    'synopsis' => $form['synopsis'],
                    'quote' => $form['quote'] !== '' ? $form['quote'] : null,
                    'cover_mode' => $form['cover_mode'],
                    'cover_class' => $form['cover_class'],
                    'cover_icon' => $form['cover_icon'],
                    'cover_image_path' => $finalCoverPath,
                    'status' => $form['status'],
                    'akses' => $form['akses'],
                    'created_by' => (int) $adminUser['id'],
                ], $chapters, $isEdit ? $bookId : null);

                if ($existingCoverPath !== null && $existingCoverPath !== $finalCoverPath) {
                    delete_cover_file($existingCoverPath);
                }

                set_flash('admin_flash', $isEdit ? 'Perubahan buku berhasil disimpan.' : 'Buku baru berhasil ditambahkan.');
                redirect_to('buku.php');
            } catch (Throwable $error) {
                if ($newUploadedPath !== null) {
                    delete_cover_file($newUploadedPath);
                }
                $errors[] = 'Data buku gagal disimpan. Periksa kembali isian atau koneksi database.';
            }
        } elseif ($newUploadedPath !== null) {
            delete_cover_file($newUploadedPath);
        }
    }
}

$pageTitle = $isEdit ? 'Ubah buku' : 'Tambah buku';
$coverClassOptions = [
    'cover-1' => 'Kertas hangat',
    'cover-2' => 'Batu lembut',
    'cover-3' => 'Pasir',
    'cover-4' => 'Tanah',
    'cover-5' => 'Krem',
    'cover-6' => 'Kayu',
    'cover-7' => 'Senja',
    'cover-8' => 'Kabut',
    'cover-9' => 'Arang',
];
$coverIconOptions = [
    'fas fa-feather' => 'Bulu',
    'fas fa-tree' => 'Pohon',
    'fas fa-mountain' => 'Gunung',
    'fas fa-crown' => 'Mahkota',
    'fas fa-cloud-sun' => 'Langit',
    'fas fa-compass' => 'Kompas',
    'fas fa-water' => 'Air',
    'fas fa-moon' => 'Bulan',
    'fas fa-user' => 'Sosok',
    'fas fa-brain' => 'Pikiran',
    'fas fa-flask' => 'Sains',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php render_partial('admin/head', [
        'title' => $pageTitle . ' · Admin AryaBook',
        'description' => 'Tambah dan ubah data buku admin AryaBook.',
    ]); ?>
    <style>
        :root {
            --latar: #faf9f6; --permukaan: #fffefa; --teks: #2c2c2c; --redup: #625c55;
            --aksen: #7a5d4a; --hover: #5e4739; --lembut: #b7a089; --garis: #e0dcd3;
            --galat: #8a3027; --samping: #302b28;
        }
        * { box-sizing: border-box; }
        [hidden] { display: none !important; }
        body { min-width: 320px; min-height: 100vh; margin: 0; background: var(--latar); color: var(--teks); font-family: 'Inter', sans-serif; line-height: 1.55; }
        a, button, select, label[for] { cursor: pointer; }
        button, input, select, textarea { font: inherit; }
        button:disabled { cursor: not-allowed; }
        :focus-visible { outline: 3px solid var(--lembut); outline-offset: 3px; }
        .admin-layout { display: grid; grid-template-columns: 248px minmax(0, 1fr); min-height: 100vh; }
        .admin-sidebar { display: flex; flex-direction: column; min-height: 100%; padding: 24px 16px; background: var(--samping); color: #faf9f6; }
        .sidebar-brand { margin: 0 10px 28px; color: #faf9f6; font-family: 'Cormorant Garamond', Georgia, serif; font-size: 25px; font-weight: 600; line-height: 1.1; }
        .sidebar-brand span { display: block; margin-top: 5px; color: #d7c6b5; font-family: 'Inter', sans-serif; font-size: 10px; font-weight: 500; letter-spacing: 0.1em; }
        .admin-nav { display: grid; gap: 5px; }
        .admin-nav a, .admin-nav button { display: flex; align-items: center; gap: 12px; width: 100%; min-height: 46px; padding: 10px 12px; border: 0; background: transparent; color: #f5eee7; font-size: 13px; text-align: left; text-decoration: none; }
        .admin-nav a:hover, .admin-nav button:hover { background: #453b35; }
        .admin-nav a:active, .admin-nav button:active { background: #55463c; }
        .admin-nav a[aria-current="page"] { background: var(--hover); color: #fff; }
        .nav-separator { height: 1px; margin: 12px 8px; background: #66584d; }
        .sidebar-spacer { flex: 1; min-height: 30px; }
        .sidebar-close { display: none !important; }
        .sidebar-scrim { display: none; }
        .admin-main { min-width: 0; padding: 0 clamp(16px, 3vw, 36px) 36px; }
        .topbar { display: flex; align-items: center; justify-content: space-between; gap: 16px; min-height: 74px; border-bottom: 1px solid var(--garis); }
        .topbar h1 { margin: 0; font-family: 'Cormorant Garamond', Georgia, serif; font-size: 30px; font-weight: 600; }
        .topbar-user { color: var(--redup); font-size: 12px; }
        .menu-toggle { display: none; width: 44px; height: 44px; border: 1px solid var(--garis); background: var(--permukaan); color: var(--aksen); }
        .content-wrap { width: min(100%, 1120px); margin: 0 auto; padding-top: 22px; }
        .page-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; margin-bottom: 14px; }
        .page-heading h2 { margin: 0 0 3px; font-family: 'Cormorant Garamond', Georgia, serif; font-size: 31px; font-weight: 600; }
        .page-heading p { margin: 0; color: var(--redup); font-size: 12px; }
        .form-section { margin: 0 0 16px; padding: clamp(18px, 3vw, 26px); border: 1px solid var(--garis); background: var(--permukaan); }
        .form-section h3 { margin: 0 0 18px; font-family: 'Cormorant Garamond', Georgia, serif; font-size: 25px; font-weight: 600; }
        .field-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .field { min-width: 0; }
        .field.full { grid-column: 1 / -1; }
        .field label, .chapter-field label { display: block; margin-bottom: 6px; font-size: 12px; font-weight: 600; }
        .field input, .field select, .field textarea, .chapter-field input, .chapter-field textarea {
            width: 100%; min-height: 44px; padding: 9px 11px; border: 1px solid #9a8f83;
            border-radius: 2px; background: var(--permukaan); color: var(--teks);
        }
        .field textarea, .chapter-field textarea { min-height: 138px; resize: vertical; }
        .field input[readonly] { background: #f2eee7; color: var(--redup); }
        .field-help { display: block; margin-top: 5px; color: var(--redup); font-size: 11px; }
        .char-count { margin: 4px 0 0; color: var(--redup); font-size: 11px; text-align: right; }
        .error-summary { margin: 0 0 16px; padding: 14px 18px; border: 1px solid #c7867d; background: #fff4f1; color: var(--galat); }
        .error-summary h3 { margin: 0 0 7px; font-size: 14px; }
        .error-summary ul { margin: 0; padding-left: 20px; font-size: 12px; }
        .radio-list { display: flex; flex-wrap: wrap; gap: 10px 18px; }
        .radio-option { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; font-size: 13px; }
        .radio-option input { width: 18px; height: 18px; accent-color: var(--aksen); }
        .upload-note { margin: 0 0 10px; color: var(--redup); font-size: 12px; }
        .cover-controls { display: grid; grid-template-columns: minmax(0, 1fr) 120px; align-items: start; gap: 22px; margin-top: 16px; }
        .cover-preview { display: grid; width: 104px; height: 146px; place-items: center; overflow: hidden; border: 1px solid #c8b9a7; color: var(--aksen); font-size: 34px; }
        .cover-preview img { width: 100%; height: 100%; object-fit: cover; }
        .cover-1 { background: #d9d2c5; } .cover-2 { background: #cfc5b8; } .cover-3 { background: #e2d9cd; }
        .cover-4 { background: #d4c9bc; } .cover-5 { background: #e3dbce; } .cover-6 { background: #cdc1b2; }
        .cover-7 { background: #dbd1c2; } .cover-8 { background: #d6cbbd; } .cover-9 { background: #cbbfb0; }
        .publish-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .chapter-editor { margin-bottom: 12px; padding: 16px; border: 1px solid var(--garis); background: #fcfaf6; }
        .chapter-editor-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
        .chapter-editor-heading strong { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 21px; }
        .icon-action { display: inline-grid; width: 40px; height: 40px; place-items: center; border: 1px solid var(--garis); background: var(--permukaan); color: var(--aksen); }
        .chapter-fields { display: grid; gap: 13px; }
        .add-chapter { min-height: 44px; margin-top: 12px; padding: 8px 13px; border: 1px solid var(--aksen); background: transparent; color: var(--aksen); font-size: 12px; font-weight: 600; }
        .add-chapter:hover { background: #f2eee7; }
        .form-actions { display: flex; justify-content: flex-end; gap: 10px; margin: 18px 0 8px; }
        .primary-button, .secondary-link { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 46px; padding: 10px 17px; border: 1px solid var(--aksen); background: var(--aksen); color: #fff; font-size: 13px; font-weight: 600; text-decoration: none; }
        .primary-button:hover { border-color: var(--hover); background: var(--hover); }
        .secondary-link { border-color: var(--garis); background: var(--permukaan); color: var(--teks); }
        .secondary-link:hover { border-color: var(--lembut); background: #f2eee7; }
        .storage-error { margin: 12px 0; padding: 13px; border: 1px solid #c7867d; background: #fff4f1; color: var(--galat); font-size: 13px; }
        .not-found { width: min(100%, 620px); margin: 14vh auto; padding: clamp(24px, 5vw, 40px); border: 1px solid var(--garis); background: var(--permukaan); }
        .not-found h2 { margin: 0 0 8px; font-family: 'Cormorant Garamond', Georgia, serif; font-size: 36px; }
        .not-found p { margin: 0 0 18px; color: var(--redup); font-size: 14px; }
        .admin-footer { grid-column: 2; padding: 18px 16px 26px; border-top: 1px solid var(--garis); color: var(--redup); font-size: 11px; text-align: center; }
        @media (max-width: 950px) { .admin-layout { grid-template-columns: 210px minmax(0, 1fr); } .admin-sidebar { padding-right: 12px; padding-left: 12px; } }
        @media (max-width: 720px) {
            .admin-layout { display: block; }
            .admin-sidebar { display: none; position: fixed; z-index: 42; inset: 0 auto 0 0; width: min(300px, 86vw); min-height: 100vh; padding-top: 16px; box-shadow: 12px 0 30px rgb(34 27 22 / 20%); }
            .admin-sidebar.is-open { display: flex; }
            .sidebar-close { display: inline-flex !important; align-items: center; justify-content: flex-end; min-height: 44px; margin: 0 6px 12px 0; border: 0; background: transparent; color: #faf9f6; font-size: 13px; }
            .sidebar-scrim:not([hidden]) { display: block; position: fixed; z-index: 41; inset: 0; width: 100%; border: 0; background: rgb(25 21 18 / 48%); }
            .admin-main { padding: 0 16px 30px; }
            .topbar { justify-content: flex-start; min-height: 66px; }
            .menu-toggle { display: inline-grid; flex: 0 0 auto; place-items: center; }
            .topbar h1 { font-size: 27px; }
            .topbar-user { margin-left: auto; }
            .content-wrap { padding-top: 20px; }
            .admin-footer { padding-right: 16px; padding-left: 16px; }
        }
        @media (max-width: 560px) { .field-grid, .publish-grid { grid-template-columns: 1fr; } .field.full { grid-column: auto; } .cover-controls { grid-template-columns: 1fr; } .cover-preview { grid-row: 1; } .form-actions { flex-direction: column-reverse; } .form-actions > * { width: 100%; } }
    </style>
</head>
<body>
    <?php render_partial('admin/banner'); ?>
    <?php if ($notFound): ?>
        <section class="not-found" aria-labelledby="notFoundHeading">
            <h2 id="notFoundHeading">Buku tidak ditemukan</h2>
            <p>Periksa tautan ubah buku atau kembali ke daftar katalog.</p>
            <a class="primary-button" href="buku.php">Kembali ke daftar buku</a>
        </section>
    <?php else: ?>
    <div class="admin-layout" id="adminLayout">
        <?php render_partial('admin/sidebar', ['activeNav' => 'buku-form']); ?>
        <main class="admin-main">
            <header class="topbar">
                <button class="menu-toggle" id="openMenu" type="button" aria-label="Buka menu admin" aria-controls="adminSidebar" aria-expanded="false"><i class="fas fa-bars" aria-hidden="true"></i></button>
                <h1 id="pageTitle"><?= e($pageTitle) ?></h1>
                <span class="topbar-user" id="adminName"><?= e((string) $adminUser['name']) ?></span>
            </header>
            <div class="content-wrap">
                <div class="page-heading">
                    <div><h2>Informasi buku</h2><p>Data disimpan langsung ke database MySQL AryaBook.</p></div>
                </div>
                <?php if ($dbError !== ''): ?>
                    <p class="storage-error" role="alert"><?= e($dbError) ?></p>
                <?php endif; ?>
                <?php if ($errors !== []): ?>
                    <section class="error-summary" id="errorSummary" tabindex="-1" aria-labelledby="errorSummaryHeading">
                        <h3 id="errorSummaryHeading">Periksa kembali beberapa bagian formulir:</h3>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                <?php endif; ?>
                <form id="bookForm" method="post" action="buku-form.php<?= $isEdit ? '?id=' . $bookId : '' ?>" enctype="multipart/form-data" novalidate>
                    <?= csrf_field() ?>
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="book_id" value="<?= $bookId ?>">
                    <?php endif; ?>

                    <section class="form-section" aria-labelledby="basicHeading">
                        <h3 id="basicHeading">Informasi dasar</h3>
                        <div class="field-grid">
                            <div class="field">
                                <label for="title">Judul buku <span aria-hidden="true">*</span></label>
                                <input id="title" name="title" type="text" autocomplete="off" required value="<?= e($form['title']) ?>">
                            </div>
                            <div class="field">
                                <label for="slug">Slug</label>
                                <input id="slug" name="slug" type="text" autocomplete="off" spellcheck="false" value="<?= e($form['slug']) ?>">
                                <small class="field-help">Otomatis dibentuk dari judul bila dikosongkan.</small>
                            </div>
                            <div class="field">
                                <label for="author">Penulis <span aria-hidden="true">*</span></label>
                                <input id="author" name="author" type="text" autocomplete="name" required value="<?= e($form['author']) ?>">
                            </div>
                            <div class="field">
                                <label for="genre_id">Genre</label>
                                <select id="genre_id" name="genre_id">
                                    <option value="">Pilih genre</option>
                                    <?php foreach ($genres as $genre): ?>
                                        <option value="<?= (int) $genre['id'] ?>"<?= $form['genre_id'] === (string) $genre['id'] ? ' selected' : '' ?>><?= e((string) $genre['name']) ?></option>
                                    <?php endforeach; ?>
                                    <option value="__genre_baru__"<?= $form['genre_id'] === '__genre_baru__' ? ' selected' : '' ?>>+ Genre baru</option>
                                </select>
                            </div>
                            <div class="field full" id="customGenreField"<?= $form['genre_id'] === '__genre_baru__' ? '' : ' hidden' ?>>
                                <label for="custom_genre">Genre baru</label>
                                <input id="custom_genre" name="custom_genre" type="text" autocomplete="off" value="<?= e($form['custom_genre']) ?>">
                            </div>
                            <div class="field">
                                <label for="year">Tahun terbit</label>
                                <input id="year" name="year" type="number" inputmode="numeric" min="1000" value="<?= e($form['year']) ?>">
                            </div>
                            <div class="field">
                                <label for="pages">Jumlah halaman</label>
                                <input id="pages" name="pages" type="number" inputmode="numeric" min="1" step="1" value="<?= e($form['pages']) ?>">
                            </div>
                            <?php if ($isEdit): ?>
                            <div class="field full">
                                <label for="rating">Rating pembaca (baca-saja)</label>
                                <input id="rating" type="text" readonly value="<?= e($form['rating']) ?>">
                            </div>
                            <?php endif; ?>
                        </div>
                    </section>

                    <section class="form-section" aria-labelledby="contentHeading">
                        <h3 id="contentHeading">Konten</h3>
                        <div class="field-grid">
                            <div class="field full">
                                <label for="synopsis">Sinopsis <span aria-hidden="true">*</span></label>
                                <textarea id="synopsis" name="synopsis" required><?= e($form['synopsis']) ?></textarea>
                                <p class="char-count" id="synopsisCount" aria-live="polite"><?= strlen($form['synopsis']) ?> karakter</p>
                            </div>
                            <div class="field full">
                                <label for="quote">Kutipan</label>
                                <textarea id="quote" name="quote"><?= e($form['quote']) ?></textarea>
                            </div>
                        </div>
                    </section>

                    <section class="form-section" aria-labelledby="coverHeading">
                        <h3 id="coverHeading">Sampul</h3>
                        <div class="radio-list">
                            <label class="radio-option" for="coverTheme"><input id="coverTheme" type="radio" name="cover_mode" value="tema"<?= $form['cover_mode'] === 'tema' ? ' checked' : '' ?>> Tema bawaan</label>
                            <label class="radio-option" for="coverImage"><input id="coverImage" type="radio" name="cover_mode" value="gambar"<?= $form['cover_mode'] === 'gambar' ? ' checked' : '' ?>> Unggah gambar</label>
                        </div>
                        <div class="cover-controls">
                            <div>
                                <div class="field-grid" id="themeControls"<?= $form['cover_mode'] === 'gambar' ? ' hidden' : '' ?>>
                                    <div class="field">
                                        <label for="cover_class">Warna sampul</label>
                                        <select id="cover_class" name="cover_class">
                                            <?php foreach ($coverClassOptions as $value => $label): ?>
                                                <option value="<?= e($value) ?>"<?= $form['cover_class'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label for="cover_icon">Ikon sampul</label>
                                        <select id="cover_icon" name="cover_icon">
                                            <?php foreach ($coverIconOptions as $value => $label): ?>
                                                <option value="<?= e($value) ?>"<?= $form['cover_icon'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div id="uploadControls"<?= $form['cover_mode'] === 'gambar' ? '' : ' hidden' ?>>
                                    <p class="upload-note">JPG, PNG, atau WebP (maksimal 2 MB). Disimpan di <code>uploads/covers/</code>.</p>
                                    <input id="cover_file" name="cover_file" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                </div>
                            </div>
                            <div>
                                <span class="field-help">Pratinjau sampul</span>
                                <div class="cover-preview <?= e($form['cover_class']) ?>" id="coverPreview">
                                    <?php if ($form['cover_mode'] === 'gambar' && $form['cover_image_path'] !== ''): ?>
                                        <img src="../<?= e($form['cover_image_path']) ?>" alt="Pratinjau sampul saat ini">
                                    <?php else: ?>
                                        <i class="<?= e($form['cover_icon']) ?>" aria-hidden="true"></i>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="form-section" aria-labelledby="publishHeading">
                        <h3 id="publishHeading">Status &amp; akses</h3>
                        <div class="publish-grid">
                            <div class="field">
                                <label for="status">Status publikasi</label>
                                <select id="status" name="status">
                                    <option value="draf"<?= $form['status'] === 'draf' ? ' selected' : '' ?>>Draf</option>
                                    <option value="terbit"<?= $form['status'] === 'terbit' ? ' selected' : '' ?>>Terbit</option>
                                </select>
                                <small class="field-help">Buku wajib memiliki minimal satu bab berisi teks untuk diterbitkan.</small>
                            </div>
                            <div class="field">
                                <label for="akses">Kategori akses</label>
                                <select id="akses" name="akses">
                                    <option value="gratis"<?= $form['akses'] === 'gratis' ? ' selected' : '' ?>>Gratis</option>
                                    <option value="anggota"<?= $form['akses'] === 'anggota' ? ' selected' : '' ?>>Anggota</option>
                                </select>
                            </div>
                        </div>
                    </section>

                    <section class="form-section" aria-labelledby="chapterHeading">
                        <h3 id="chapterHeading">Bab buku</h3>
                        <div id="chaptersContainer">
                            <?php foreach ($chapters as $index => $chapter): ?>
                                <div class="chapter-editor">
                                    <div class="chapter-editor-heading">
                                        <strong>Bab <?= $index + 1 ?></strong>
                                        <button class="icon-action js-remove-chapter" type="button" aria-label="Hapus bab"><i class="fas fa-trash" aria-hidden="true"></i></button>
                                    </div>
                                    <div class="chapter-fields">
                                        <div class="chapter-field">
                                            <label>Judul bab</label>
                                            <input type="text" name="chapter_title[]" value="<?= e((string) ($chapter['title'] ?? '')) ?>">
                                        </div>
                                        <div class="chapter-field">
                                            <label>Isi bab</label>
                                            <textarea name="chapter_content[]"><?= e((string) ($chapter['content'] ?? '')) ?></textarea>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button class="add-chapter" id="addChapterButton" type="button"><i class="fas fa-plus" aria-hidden="true"></i> Tambah bab</button>
                    </section>

                    <div class="form-actions">
                        <a class="secondary-link" href="buku.php">Batal</a>
                        <button class="primary-button" type="submit"><i class="fas fa-save" aria-hidden="true"></i> Simpan buku</button>
                    </div>
                </form>
            </div>
        </main>
        <?php render_partial('admin/footer'); ?>
    </div>
    <script>
        (function () {
            const titleInput = document.getElementById('title');
            const slugInput = document.getElementById('slug');
            let slugEditedManually = slugInput.value.trim() !== '';

            function toSlug(text) {
                return String(text || '').toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
            }

            slugInput.addEventListener('input', function () {
                slugEditedManually = slugInput.value.trim() !== '';
            });
            titleInput.addEventListener('input', function () {
                if (!slugEditedManually) slugInput.value = toSlug(titleInput.value);
            });

            const genreSelect = document.getElementById('genre_id');
            const customGenreField = document.getElementById('customGenreField');
            genreSelect.addEventListener('change', function () {
                customGenreField.hidden = genreSelect.value !== '__genre_baru__';
            });

            const synopsisInput = document.getElementById('synopsis');
            const synopsisCount = document.getElementById('synopsisCount');
            synopsisInput.addEventListener('input', function () {
                synopsisCount.textContent = synopsisInput.value.length + ' karakter';
            });

            const themeControls = document.getElementById('themeControls');
            const uploadControls = document.getElementById('uploadControls');
            const coverClass = document.getElementById('cover_class');
            const coverIcon = document.getElementById('cover_icon');
            const coverFile = document.getElementById('cover_file');
            const coverPreview = document.getElementById('coverPreview');

            function updateThemePreview() {
                coverPreview.className = 'cover-preview ' + coverClass.value;
                coverPreview.replaceChildren();
                const icon = document.createElement('i');
                icon.className = coverIcon.value;
                icon.setAttribute('aria-hidden', 'true');
                coverPreview.appendChild(icon);
            }

            document.querySelectorAll('input[name="cover_mode"]').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    const isImage = radio.value === 'gambar' && radio.checked;
                    themeControls.hidden = isImage;
                    uploadControls.hidden = !isImage;
                    if (!isImage) updateThemePreview();
                });
            });

            coverClass.addEventListener('change', updateThemePreview);
            coverIcon.addEventListener('change', updateThemePreview);
            coverFile.addEventListener('change', function () {
                const file = coverFile.files && coverFile.files[0];
                if (!file) return;
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                img.alt = 'Pratinjau gambar sampul';
                coverPreview.replaceChildren(img);
            });

            const chaptersContainer = document.getElementById('chaptersContainer');
            function renumberChapters() {
                chaptersContainer.querySelectorAll('.chapter-editor').forEach(function (el, idx) {
                    el.querySelector('strong').textContent = 'Bab ' + (idx + 1);
                });
            }

            function attachRemoveHandler(el) {
                el.querySelector('.js-remove-chapter').addEventListener('click', function () {
                    el.remove();
                    renumberChapters();
                });
            }

            chaptersContainer.querySelectorAll('.chapter-editor').forEach(attachRemoveHandler);

            document.getElementById('addChapterButton').addEventListener('click', function () {
                const wrapper = document.createElement('div');
                wrapper.className = 'chapter-editor';
                wrapper.innerHTML =
                    '<div class="chapter-editor-heading">' +
                    '<strong>Bab</strong>' +
                    '<button class="icon-action js-remove-chapter" type="button" aria-label="Hapus bab"><i class="fas fa-trash" aria-hidden="true"></i></button>' +
                    '</div>' +
                    '<div class="chapter-fields">' +
                    '<div class="chapter-field"><label>Judul bab</label><input type="text" name="chapter_title[]"></div>' +
                    '<div class="chapter-field"><label>Isi bab</label><textarea name="chapter_content[]"></textarea></div>' +
                    '</div>';
                chaptersContainer.appendChild(wrapper);
                attachRemoveHandler(wrapper);
                renumberChapters();
            });

            const menuButton = document.getElementById('openMenu');
            const sidebar = document.getElementById('adminSidebar');
            const scrim = document.getElementById('sidebarScrim');
            const closeBtn = document.getElementById('closeMenu');

            function closeSidebar() {
                sidebar.classList.remove('is-open');
                scrim.hidden = true;
                menuButton.setAttribute('aria-expanded', 'false');
                menuButton.focus();
            }

            menuButton.addEventListener('click', function () {
                sidebar.classList.add('is-open');
                scrim.hidden = false;
                menuButton.setAttribute('aria-expanded', 'true');
                closeBtn.focus();
            });
            closeBtn.addEventListener('click', closeSidebar);
            scrim.addEventListener('click', closeSidebar);
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && sidebar.classList.contains('is-open')) closeSidebar();
            });
            sidebar.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    if (window.matchMedia('(max-width: 720px)').matches) closeSidebar();
                });
            });
        })();
    </script>
    <?php endif; ?>
</body>
</html>
