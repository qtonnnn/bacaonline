<?php
declare(strict_types=1);

$navItems = config('admin_nav', []);
$activeNav = $activeNav ?? '';
?>
<button class="sidebar-scrim" id="sidebarScrim" type="button" aria-label="Tutup menu admin" hidden></button>
<aside class="admin-sidebar" id="adminSidebar" aria-label="Navigasi admin">
    <button class="sidebar-close" id="closeMenu" type="button" aria-label="Tutup navigasi">Tutup menu</button>
    <p class="sidebar-brand"><?= e((string) config('app_name', 'AryaBook')) ?><span>PANEL ADMIN</span></p>
    <nav class="admin-nav">
        <?php foreach ($navItems as $key => $item): ?>
            <a href="<?= e($item['href']) ?>"<?= $activeNav === $key ? ' aria-current="page"' : '' ?>><i class="<?= e($item['icon']) ?>" aria-hidden="true"></i> <?= e($item['label']) ?></a>
        <?php endforeach; ?>
        <div class="nav-separator"></div>
        <a href="../index.php"><i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i> Lihat situs</a>
        <form method="post" action="keluar.php" style="margin:0;">
            <?= csrf_field() ?>
            <button id="logoutButton" type="submit"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> Keluar</button>
        </form>
    </nav>
    <div class="sidebar-spacer"></div>
</aside>
