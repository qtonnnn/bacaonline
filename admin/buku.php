<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';
$adminUser = require_admin('masuk.php');

$search = trim((string) ($_GET['q'] ?? ''));
$genreFilter = trim((string) ($_GET['genre'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));

$flashMessage = pull_flash('admin_flash');
$flashError = pull_flash('admin_error');

$genres = [];
$books = [];
$dbError = '';

try {
    $genres = fetch_all_genres();
    $books = fetch_admin_books($search, $genreFilter, $statusFilter);
} catch (Throwable $error) {
    $dbError = 'Katalog buku belum dapat dimuat. Pastikan konfigurasi database (DB_NAME, DB_USER, DB_PASS) sudah diisi dan schema.sql sudah dijalankan.';
}

$hasActiveFilter = $search !== '' || $genreFilter !== '' || $statusFilter !== '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php render_partial('admin/head', array (
  'title' => 'Buku · Admin AryaBook',
  'description' => 'Kelola katalog buku admin AryaBook.',
)); ?>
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
        button, input, select { font: inherit; }
        button:disabled { cursor: not-allowed; }
        :focus-visible { outline: 3px solid var(--lembut); outline-offset: 3px; }
        .prototype-banner { position: sticky; z-index: 50; top: 0; padding: 9px 16px; background: #2c2c2c; color: #faf9f6; font-size: 12px; text-align: center; }
        .admin-layout { display: grid; grid-template-columns: 248px minmax(0, 1fr); min-height: calc(100vh - 38px); }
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
        .content-wrap { width: min(100%, 1160px); margin: 0 auto; padding-top: 24px; }
        .page-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; margin-bottom: 14px; }
        .page-heading h2 { margin: 0 0 3px; font-family: 'Cormorant Garamond', Georgia, serif; font-size: 31px; font-weight: 600; }
        .page-heading p { margin: 0; color: var(--redup); font-size: 12px; }
        .data-note { margin: 0 0 18px; padding: 10px 12px; border-left: 3px solid var(--lembut); background: #f2eee7; color: var(--redup); font-size: 12px; }
        .primary-link { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 44px; padding: 9px 14px; border: 1px solid var(--aksen); background: var(--aksen); color: #fff; font-size: 13px; font-weight: 600; text-decoration: none; }
        .primary-link:hover { border-color: var(--hover); background: var(--hover); }
        .primary-link:active { background: #4a382d; }
        .filters { display: grid; grid-template-columns: minmax(190px, 1.5fr) repeat(2, minmax(150px, 1fr)); gap: 12px; margin-bottom: 14px; }
        .filter-field label { display: block; margin-bottom: 5px; font-size: 12px; font-weight: 600; }
        .filter-field input, .filter-field select { width: 100%; min-height: 44px; padding: 9px 11px; border: 1px solid #9a8f83; border-radius: 2px; background: var(--permukaan); color: var(--teks); }
        .result-count { margin: 0 0 9px; color: var(--redup); font-size: 12px; }
        .table-scroll { overflow-x: auto; border: 1px solid var(--garis); background: var(--permukaan); }
        table { width: 100%; min-width: 900px; border-collapse: collapse; text-align: left; }
        th, td { padding: 12px 10px; border-bottom: 1px solid var(--garis); vertical-align: middle; }
        th { background: #f2eee7; color: #453c34; font-size: 11px; font-weight: 600; }
        td { font-size: 12px; }
        tbody tr:last-child td { border-bottom: 0; }
        .cover-thumb { display: grid; width: 42px; height: 56px; place-items: center; border: 1px solid #c8b9a7; color: var(--aksen); font-size: 20px; }
        .cover-1 { background: #d9d2c5; } .cover-2 { background: #cfc5b8; } .cover-3 { background: #e2d9cd; }
        .cover-4 { background: #d4c9bc; } .cover-5 { background: #e3dbce; } .cover-6 { background: #cdc1b2; }
        .cover-7 { background: #dbd1c2; } .cover-8 { background: #d6cbbd; } .cover-9 { background: #cbbfb0; }
        .book-title { display: block; max-width: 220px; overflow-wrap: anywhere; font-weight: 600; }
        .book-author { display: block; margin-top: 3px; color: var(--redup); font-size: 11px; }
        .badge { display: inline-flex; min-height: 26px; align-items: center; padding: 3px 8px; border: 1px solid var(--garis); font-size: 11px; font-weight: 600; white-space: nowrap; }
        .badge-terbit { border-color: #8c9b81; background: #eef2e9; color: #33442b; }
        .badge-draf { border-color: #b7a089; background: #f5eee5; color: #584330; }
        .badge-akses { border-color: #9c8873; background: #f1ece5; color: #46382c; }
        .row-actions { display: flex; flex-wrap: wrap; gap: 6px; min-width: 166px; }
        .small-button, .small-link { display: inline-flex; align-items: center; justify-content: center; min-height: 38px; padding: 7px 9px; border: 1px solid var(--garis); background: var(--permukaan); color: var(--teks); font-size: 11px; font-weight: 600; text-decoration: none; }
        .small-button:hover, .small-link:hover { border-color: var(--lembut); background: #f2eee7; }
        .small-button:active, .small-link:active { background: #e9e1d7; }
        .small-button.danger { color: #762d26; }
        .empty-state { margin-top: 12px; padding: 26px 18px; border: 1px solid var(--garis); background: var(--permukaan); text-align: center; }
        .empty-state h3 { margin: 0 0 6px; font-family: 'Cormorant Garamond', Georgia, serif; font-size: 25px; }
        .empty-state p { margin: 0 0 15px; color: var(--redup); font-size: 13px; }
        .reset-button { min-height: 42px; padding: 8px 13px; border: 1px solid var(--aksen); background: transparent; color: var(--aksen); font-size: 12px; font-weight: 600; }
        .reset-button:hover { background: #f2eee7; }
        .loading-state { margin: 20px 0; color: var(--redup); font-size: 13px; }
        .storage-error { margin: 12px 0; padding: 13px; border: 1px solid #c7867d; background: #fff4f1; color: var(--galat); font-size: 13px; }
        .access-panel { width: min(100% - 32px, 560px); margin: 12vh auto; padding: clamp(24px, 5vw, 40px); border: 1px solid var(--garis); background: var(--permukaan); }
        .access-panel h1 { margin: 0 0 8px; font-family: 'Cormorant Garamond', Georgia, serif; font-size: 36px; }
        .access-panel p { margin: 0 0 20px; color: var(--redup); font-size: 14px; }
        .access-panel > a:not(.primary-link) { display: inline-flex; align-items: center; min-height: 44px; margin-left: 12px; color: var(--aksen); font-size: 13px; }
        dialog { width: min(460px, calc(100vw - 28px)); padding: 24px; border: 1px solid var(--garis); background: var(--permukaan); color: var(--teks); }
        dialog::backdrop { background: rgb(25 21 18 / 52%); }
        dialog h2 { margin: 0 0 9px; font-family: 'Cormorant Garamond', Georgia, serif; font-size: 28px; }
        dialog p { margin: 0 0 20px; color: var(--redup); font-size: 14px; overflow-wrap: anywhere; }
        .dialog-actions { display: flex; justify-content: flex-end; gap: 9px; }
        .dialog-actions button { min-height: 44px; padding: 9px 14px; border: 1px solid var(--garis); background: var(--permukaan); color: var(--teks); font-weight: 600; }
        .dialog-actions .delete-confirm { border-color: #762d26; background: #762d26; color: #fff; }
        .dialog-actions button:hover { filter: brightness(0.94); }
        .toast { position: fixed; z-index: 60; right: 18px; bottom: 18px; max-width: min(420px, calc(100vw - 36px)); padding: 12px 16px; background: #2c2c2c; color: #fff; font-size: 13px; }
        .admin-footer { grid-column: 2; padding: 18px 16px 26px; border-top: 1px solid var(--garis); color: var(--redup); font-size: 11px; text-align: center; }
        @media (max-width: 950px) { .admin-layout { grid-template-columns: 210px minmax(0, 1fr); } .admin-sidebar { padding-right: 12px; padding-left: 12px; } .filters { grid-template-columns: 1fr 1fr; } .filter-search { grid-column: 1 / -1; } }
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
            .page-heading { align-items: flex-start; flex-direction: column; }
            .admin-footer { padding-right: 16px; padding-left: 16px; }
        }
        @media (max-width: 480px) { .prototype-banner { padding: 9px 12px; font-size: 11px; } .filters { grid-template-columns: 1fr; } .filter-search { grid-column: auto; } .page-heading h2 { font-size: 28px; } .toast { right: 12px; bottom: 12px; } }
    </style>
</head>
<body>
    <?php render_partial('admin/banner'); ?>
    <div class="admin-layout" id="adminLayout">
        <?php render_partial('admin/sidebar', ['activeNav' => 'buku']); ?>
        <main class="admin-main">
            <header class="topbar">
                <button class="menu-toggle" id="openMenu" type="button" aria-label="Buka menu admin" aria-controls="adminSidebar" aria-expanded="false"><i class="fas fa-bars" aria-hidden="true"></i></button>
                <h1>Buku</h1>
                <span class="topbar-user" id="adminName"><?= e((string) $adminUser['name']) ?></span>
            </header>
            <div class="content-wrap">
                <div class="page-heading">
                    <div><h2>Katalog buku</h2><p>Cari, saring, dan kelola buku sebagai admin.</p></div>
                    <a class="primary-link" href="buku-form.php"><i class="fas fa-plus" aria-hidden="true"></i> Tambah buku</a>
                </div>
                <?php if ($flashError !== null): ?>
                    <p class="storage-error" role="alert"><?= e($flashError) ?></p>
                <?php endif; ?>
                <?php if ($dbError !== ''): ?>
                    <p class="storage-error" id="storageError" role="alert"><?= e($dbError) ?></p>
                <?php endif; ?>
                <section id="bookListContent" aria-label="Daftar buku">
                    <form class="filters" method="get" action="buku.php">
                        <div class="filter-field filter-search">
                            <label for="searchBooks">Cari judul atau penulis</label>
                            <input id="searchBooks" name="q" type="search" autocomplete="off" value="<?= e($search) ?>" placeholder="Ketik judul atau nama penulis">
                        </div>
                        <div class="filter-field">
                            <label for="genreFilter">Genre</label>
                            <select id="genreFilter" name="genre">
                                <option value="">Semua genre</option>
                                <?php foreach ($genres as $genre): ?>
                                    <option value="<?= e((string) $genre['slug']) ?>"<?= $genreFilter === (string) $genre['slug'] ? ' selected' : '' ?>><?= e((string) $genre['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-field">
                            <label for="statusFilter">Status</label>
                            <select id="statusFilter" name="status">
                                <option value="">Semua status</option>
                                <option value="terbit"<?= $statusFilter === 'terbit' ? ' selected' : '' ?>>Terbit</option>
                                <option value="draf"<?= $statusFilter === 'draf' ? ' selected' : '' ?>>Draf</option>
                            </select>
                        </div>
                        <div class="filter-field" style="display:flex;align-items:flex-end;gap:8px;grid-column:1 / -1;">
                            <button class="primary-link" type="submit">Terapkan filter</button>
                            <?php if ($hasActiveFilter): ?>
                                <a class="reset-button" href="buku.php" style="display:inline-flex;align-items:center;text-decoration:none;">Reset filter</a>
                            <?php endif; ?>
                        </div>
                    </form>
                    <p class="result-count" id="resultCount" aria-live="polite">Menampilkan <?= count($books) ?> buku.</p>
                    <?php if ($books !== []): ?>
                        <div class="table-scroll" id="tableScroll" role="region" aria-label="Tabel buku, dapat digulir mendatar" tabindex="0">
                            <table>
                                <thead>
                                    <tr><th scope="col">Sampul</th><th scope="col">Judul dan penulis</th><th scope="col">Genre</th><th scope="col">Status</th><th scope="col">Akses</th><th scope="col">Tindakan</th></tr>
                                </thead>
                                <tbody id="bookRows">
                                    <?php foreach ($books as $book):
                                        $bookId = (int) $book['id'];
                                        $bookTitle = (string) $book['title'];
                                        $coverMode = (string) ($book['cover_mode'] ?? 'tema');
                                        $coverPath = (string) ($book['cover_image_path'] ?? '');
                                        $coverClass = in_array((string) ($book['cover_class'] ?? ''), BOOK_COVER_CLASSES, true) ? (string) $book['cover_class'] : 'cover-1';
                                        $coverIcon = in_array((string) ($book['cover_icon'] ?? ''), BOOK_COVER_ICONS, true) ? (string) $book['cover_icon'] : 'fas fa-feather';
                                        $isPublished = ($book['status'] ?? 'draf') === 'terbit';
                                        $isMember = ($book['akses'] ?? 'gratis') === 'anggota';
                                    ?>
                                    <tr>
                                        <td>
                                            <?php if ($coverMode === 'gambar' && $coverPath !== ''): ?>
                                                <img class="cover-thumb" src="../<?= e($coverPath) ?>" alt="Sampul <?= e($bookTitle) ?>" style="object-fit:cover;">
                                            <?php else: ?>
                                                <span class="cover-thumb <?= e($coverClass) ?>"><i class="<?= e($coverIcon) ?>" aria-hidden="true"></i></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="book-title"><?= e($bookTitle) ?></span>
                                            <span class="book-author"><?= e((string) $book['author']) ?></span>
                                        </td>
                                        <td><?= e((string) ($book['genre_name'] ?? 'Belum diisi')) ?></td>
                                        <td><span class="badge <?= $isPublished ? 'badge-terbit' : 'badge-draf' ?>"><?= $isPublished ? 'Terbit' : 'Draf' ?></span></td>
                                        <td><span class="badge badge-akses"><?= $isMember ? 'Anggota' : 'Gratis' ?></span></td>
                                        <td>
                                            <div class="row-actions">
                                                <a class="small-link" href="buku-form.php?id=<?= $bookId ?>">Ubah</a>
                                                <button class="small-button danger js-delete-book" type="button" data-id="<?= $bookId ?>" data-title="<?= e($bookTitle) ?>">Hapus</button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php elseif ($hasActiveFilter): ?>
                        <section class="empty-state" id="noResultsState" aria-labelledby="noResultsHeading">
                            <h3 id="noResultsHeading">Tidak ada hasil</h3>
                            <p>Coba ubah kata pencarian atau filter yang dipilih.</p>
                            <a class="reset-button" href="buku.php" style="display:inline-flex;align-items:center;text-decoration:none;">Reset filter</a>
                        </section>
                    <?php else: ?>
                        <section class="empty-state" id="noBooksState" aria-labelledby="noBooksHeading">
                            <h3 id="noBooksHeading">Belum ada buku</h3>
                            <p>Tambahkan buku pertama untuk mulai mengisi katalog admin.</p>
                            <a class="primary-link" href="buku-form.php">Tambah buku</a>
                        </section>
                    <?php endif; ?>
                </section>
            </div>
        </main>
        <?php render_partial('admin/footer'); ?>
    </div>
    <dialog id="deleteDialog" role="dialog" aria-modal="true" aria-labelledby="deleteHeading" aria-describedby="deleteMessage">
        <h2 id="deleteHeading">Hapus buku?</h2>
        <p id="deleteMessage"></p>
        <form method="post" action="buku-hapus.php" class="dialog-actions">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="deleteBookId" value="">
            <button id="cancelDelete" type="button">Batal</button>
            <button class="delete-confirm" id="confirmDelete" type="submit">Hapus</button>
        </form>
    </dialog>
    <?php if ($flashMessage !== null): ?>
        <div class="toast" id="toast" role="status" aria-live="polite"><?= e($flashMessage) ?></div>
    <?php endif; ?>
    <script>
        (function () {
            const deleteDialog = document.getElementById('deleteDialog');
            const deleteMessage = document.getElementById('deleteMessage');
            const deleteBookId = document.getElementById('deleteBookId');
            let deleteTrigger = null;

            document.querySelectorAll('.js-delete-book').forEach(function (button) {
                button.addEventListener('click', function () {
                    deleteTrigger = button;
                    deleteBookId.value = button.dataset.id || '';
                    deleteMessage.textContent = 'Buku “' + (button.dataset.title || '') + '” dan seluruh babnya akan dihapus dari database.';
                    deleteDialog.showModal();
                    document.getElementById('cancelDelete').focus();
                });
            });

            document.getElementById('cancelDelete').addEventListener('click', function () {
                deleteDialog.close();
            });

            deleteDialog.addEventListener('close', function () {
                if (deleteTrigger && deleteTrigger.isConnected) deleteTrigger.focus();
                deleteTrigger = null;
            });

            const toast = document.getElementById('toast');
            if (toast) {
                window.setTimeout(function () { toast.hidden = true; }, 3500);
            }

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
</body>
</html>
