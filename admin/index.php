<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';
$adminUser = require_admin('masuk.php');

$stats = [
    'total' => 0,
    'published' => 0,
    'draft' => 0,
    'member' => 0,
    'recent' => [],
];
$dbError = '';

try {
    $stats = fetch_admin_dashboard_stats(5);
} catch (Throwable $error) {
    $dbError = 'Data katalog belum dapat dimuat. Pastikan konfigurasi database (DB_NAME, DB_USER, DB_PASS) sudah diisi dan schema.sql sudah dijalankan.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php render_partial('admin/head', array (
  'title' => 'Dasbor · Admin AryaBook',
  'description' => 'Dasbor ringkas admin AryaBook.',
)); ?>
    <style>
        :root {
            --latar: #faf9f6;
            --permukaan: #fffefa;
            --teks: #2c2c2c;
            --redup: #625c55;
            --aksen: #7a5d4a;
            --hover: #5e4739;
            --lembut: #b7a089;
            --garis: #e0dcd3;
            --galat: #8a3027;
            --samping: #302b28;
        }

        * { box-sizing: border-box; }
        [hidden] { display: none !important; }

        body {
            min-width: 320px;
            min-height: 100vh;
            margin: 0;
            background: var(--latar);
            color: var(--teks);
            font-family: 'Inter', sans-serif;
            line-height: 1.55;
        }

        a, button, label[for] { cursor: pointer; }
        button { font: inherit; }
        button:disabled { cursor: not-allowed; }

        :focus-visible {
            outline: 3px solid var(--lembut);
            outline-offset: 3px;
        }

        .prototype-banner {
            position: sticky;
            z-index: 50;
            top: 0;
            padding: 9px 16px;
            background: #2c2c2c;
            color: #faf9f6;
            font-size: 12px;
            text-align: center;
        }

        .admin-layout {
            display: grid;
            grid-template-columns: 248px minmax(0, 1fr);
            min-height: calc(100vh - 38px);
        }

        .admin-sidebar {
            display: flex;
            flex-direction: column;
            min-height: 100%;
            padding: 24px 16px;
            background: var(--samping);
            color: #faf9f6;
        }

        .sidebar-brand {
            margin: 0 10px 28px;
            color: #faf9f6;
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 25px;
            font-weight: 600;
            line-height: 1.1;
        }

        .sidebar-brand span {
            display: block;
            margin-top: 5px;
            color: #d7c6b5;
            font-family: 'Inter', sans-serif;
            font-size: 10px;
            font-weight: 500;
            letter-spacing: 0.1em;
        }

        .admin-nav {
            display: grid;
            gap: 5px;
        }

        .admin-nav a,
        .admin-nav button {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            min-height: 46px;
            padding: 10px 12px;
            border: 0;
            background: transparent;
            color: #f5eee7;
            font-size: 13px;
            text-align: left;
            text-decoration: none;
        }

        .admin-nav a:hover,
        .admin-nav button:hover { background: #453b35; }

        .admin-nav a:active,
        .admin-nav button:active { background: #55463c; }

        .admin-nav a[aria-current="page"] {
            background: var(--hover);
            color: #fff;
        }

        .nav-separator {
            height: 1px;
            margin: 12px 8px;
            background: #66584d;
        }

        .sidebar-spacer { flex: 1; min-height: 30px; }

        .sidebar-close { display: none !important; }
        .sidebar-scrim { display: none; }

        .admin-main {
            min-width: 0;
            padding: 0 clamp(18px, 4vw, 48px) 48px;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            min-height: 74px;
            border-bottom: 1px solid var(--garis);
        }

        .topbar h1 {
            margin: 0;
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 30px;
            font-weight: 600;
        }

        .topbar-user {
            color: var(--redup);
            font-size: 12px;
        }

        .menu-toggle {
            display: none;
            width: 44px;
            height: 44px;
            border: 1px solid var(--garis);
            background: var(--permukaan);
            color: var(--aksen);
        }

        .content-wrap {
            width: min(100%, 1120px);
            margin: 0 auto;
            padding-top: 28px;
        }

        .page-intro {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 22px;
        }

        .page-intro h2 {
            margin: 0 0 4px;
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 31px;
            font-weight: 600;
        }

        .page-intro p,
        .data-note {
            margin: 0;
            color: var(--redup);
            font-size: 12px;
        }

        .data-note {
            margin-bottom: 20px;
            padding: 10px 12px;
            border-left: 3px solid var(--lembut);
            background: #f2eee7;
        }

        .loading-state { margin: 20px 0; color: var(--redup); font-size: 13px; }

        .primary-link,
        .primary-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 46px;
            padding: 10px 16px;
            border: 1px solid var(--aksen);
            background: var(--aksen);
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }

        .primary-link:hover,
        .primary-button:hover { border-color: var(--hover); background: var(--hover); }

        .primary-link:active,
        .primary-button:active { background: #4a382d; }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }

        .summary-card {
            min-height: 124px;
            padding: 18px;
            border: 1px solid var(--garis);
            background: var(--permukaan);
        }

        .summary-card span {
            display: block;
            min-height: 38px;
            color: var(--redup);
            font-size: 12px;
        }

        .summary-card strong {
            display: block;
            margin-top: 6px;
            color: var(--aksen);
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 37px;
            font-weight: 600;
            line-height: 1;
        }

        .section-heading {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
            margin: 34px 0 12px;
        }

        .section-heading h2 {
            margin: 0;
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 26px;
            font-weight: 600;
        }

        .section-heading a {
            color: var(--aksen);
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
        }

        .recent-list {
            display: grid;
            gap: 8px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .recent-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            min-height: 70px;
            padding: 12px 16px;
            border: 1px solid var(--garis);
            background: var(--permukaan);
        }

        .recent-item a {
            overflow: hidden;
            color: var(--teks);
            font-size: 13px;
            font-weight: 600;
            text-overflow: ellipsis;
            text-decoration: none;
        }

        .recent-item a:hover { color: var(--aksen-hover); }

        .recent-item span {
            flex: 0 0 auto;
            color: var(--redup);
            font-size: 11px;
            text-align: right;
        }

        .empty-note {
            padding: 18px;
            border: 1px solid var(--garis);
            color: var(--redup);
            font-size: 13px;
        }

        .storage-error {
            padding: 14px;
            border: 1px solid #c7867d;
            background: #fff4f1;
            color: var(--galat);
            font-size: 13px;
        }

        .access-panel {
            width: min(100% - 32px, 560px);
            margin: 12vh auto;
            padding: clamp(24px, 5vw, 40px);
            border: 1px solid var(--garis);
            background: var(--permukaan);
        }

        .access-panel h1 {
            margin: 0 0 8px;
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 36px;
        }

        .access-panel p { margin: 0 0 20px; color: var(--redup); font-size: 14px; }

        .admin-footer {
            grid-column: 2;
            padding: 18px 16px 26px;
            border-top: 1px solid var(--garis);
            color: var(--redup);
            font-size: 11px;
            text-align: center;
        }

        .menu-toggle:focus-visible,
        .sidebar-close:focus-visible { outline-color: #e8c7a6; }

        @media (max-width: 950px) {
            .admin-layout { grid-template-columns: 210px minmax(0, 1fr); }
            .admin-sidebar { padding-right: 12px; padding-left: 12px; }
            .summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 720px) {
            .admin-layout { display: block; }
            .admin-sidebar {
                display: none;
                position: fixed;
                z-index: 42;
                inset: 0 auto 0 0;
                width: min(300px, 86vw);
                min-height: 100vh;
                padding-top: 16px;
                box-shadow: 12px 0 30px rgb(34 27 22 / 20%);
            }

            .admin-sidebar.is-open { display: flex; }

            .sidebar-close {
                display: inline-flex !important;
                align-items: center;
                justify-content: flex-end;
                min-height: 44px;
                margin: 0 6px 12px 0;
                border: 0;
                background: transparent;
                color: #faf9f6;
                font-size: 13px;
            }

            .sidebar-scrim:not([hidden]) {
                display: block;
                position: fixed;
                z-index: 41;
                inset: 0;
                width: 100%;
                border: 0;
                background: rgb(25 21 18 / 48%);
            }

            .admin-main { padding: 0 16px 36px; }
            .topbar { justify-content: flex-start; min-height: 66px; }
            .menu-toggle { display: inline-grid; flex: 0 0 auto; place-items: center; }
            .topbar h1 { font-size: 27px; }
            .topbar-user { margin-left: auto; }
            .content-wrap { padding-top: 20px; }
            .page-intro { align-items: flex-start; flex-direction: column; }
            .admin-footer { padding-right: 16px; padding-left: 16px; }
        }

        @media (max-width: 480px) {
            .prototype-banner { padding: 9px 12px; font-size: 11px; }
            .summary-grid { gap: 9px; }
            .summary-card { min-height: 112px; padding: 14px; }
            .summary-card span { font-size: 11px; }
            .summary-card strong { font-size: 33px; }
            .recent-item { align-items: flex-start; flex-direction: column; gap: 5px; }
            .recent-item span { text-align: left; }
        }
    </style>
</head>
<body>
    <?php render_partial('admin/banner'); ?>
    <div class="admin-layout" id="adminLayout">
        <?php render_partial('admin/sidebar', ['activeNav' => 'index']); ?>
        <main class="admin-main">
            <header class="topbar">
                <button class="menu-toggle" id="openMenu" type="button" aria-label="Buka menu admin" aria-controls="adminSidebar" aria-expanded="false">
                    <i class="fas fa-bars" aria-hidden="true"></i>
                </button>
                <h1>Dasbor</h1>
                <span class="topbar-user" id="adminName"><?= e((string) $adminUser['name']) ?></span>
            </header>
            <div class="content-wrap">
                <section class="page-intro">
                    <div>
                        <h2>Ringkasan katalog</h2>
                        <p>Pengelolaan buku hanya dilakukan oleh admin.</p>
                    </div>
                    <a class="primary-link" href="buku-form.php"><i class="fas fa-plus" aria-hidden="true"></i> Tambah buku</a>
                </section>
                <?php if ($dbError !== ''): ?>
                    <p class="storage-error" id="storageError" role="alert"><?= e($dbError) ?></p>
                <?php endif; ?>
                <section id="dashboardContent" aria-label="Ringkasan buku">
                    <div class="summary-grid">
                        <article class="summary-card"><span>Total buku</span><strong id="totalBooks"><?= $stats['total'] ?></strong></article>
                        <article class="summary-card"><span>Buku terbit</span><strong id="publishedBooks"><?= $stats['published'] ?></strong></article>
                        <article class="summary-card"><span>Buku draf</span><strong id="draftBooks"><?= $stats['draft'] ?></strong></article>
                        <article class="summary-card"><span>Akses anggota</span><strong id="memberBooks"><?= $stats['member'] ?></strong></article>
                    </div>
                    <div class="section-heading">
                        <h2>Terakhir diubah</h2>
                        <a href="buku.php">Lihat semua buku</a>
                    </div>
                    <?php if ($stats['recent'] !== []): ?>
                        <ul class="recent-list" id="recentBooks">
                            <?php foreach ($stats['recent'] as $book): ?>
                                <li class="recent-item">
                                    <a href="buku-form.php?id=<?= (int) $book['id'] ?>"><?= e((string) $book['title']) ?></a>
                                    <span><?= e((string) $book['author']) ?> · <?= ($book['status'] ?? '') === 'terbit' ? 'Terbit' : 'Draf' ?> · <?= e(date('d M Y', strtotime((string) $book['updated_at']))) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="empty-note" id="recentEmpty">Belum ada buku di katalog. Tambahkan buku pertama untuk memulai.</p>
                    <?php endif; ?>
                </section>
            </div>
        </main>
        <?php render_partial('admin/footer'); ?>
    </div>
    <script>
        (function () {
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
