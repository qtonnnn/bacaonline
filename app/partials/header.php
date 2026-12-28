<?php
declare(strict_types=1);

$navItems = config('public_nav', []);
$activeNav = $activeNav ?? '';
$logoSub = $logoSub ?? 'BACA';
$searchHref = $searchHref ?? 'index.php#pencarian';
$searchLabel = $searchLabel ?? 'Pencarian';
$bookmarkActive = $bookmarkActive ?? false;
$useNavTag = $useNavTag ?? false;
$currentUser = current_user();
?>
<header class="main-header">
    <div class="logo-area">
        <i class="fas fa-feather-alt logo-icon" aria-hidden="true"></i>
        <span class="logo-text"><?= e((string) config('app_name', 'AryaBook')) ?></span>
        <span class="logo-sub"><?= e($logoSub) ?></span>
    </div>
    <?php if ($useNavTag): ?>
    <nav class="nav-links" aria-label="Navigasi utama">
    <?php else: ?>
    <div class="nav-links">
    <?php endif; ?>
        <?php foreach ($navItems as $key => $item): ?>
            <a href="<?= e($item['href']) ?>"<?= $activeNav === $key ? ' class="active"' : '' ?>><?= e($item['label']) ?></a>
        <?php endforeach; ?>
    <?php if ($useNavTag): ?>
    </nav>
    <?php else: ?>
    </div>
    <?php endif; ?>
    <div class="user-actions">
        <a href="<?= e($searchHref) ?>" aria-label="<?= e($searchLabel) ?>"><i class="fas fa-search" aria-hidden="true"></i></a>
        <a href="koleksi.php" aria-label="Koleksi saya"><i class="<?= $bookmarkActive ? 'fas' : 'far' ?> fa-bookmark"<?= $bookmarkActive ? ' style="color: #7a5d4a;"' : '' ?> aria-hidden="true"></i></a>
        <?php if ($currentUser !== null):
            $namaPengguna = trim((string) $currentUser['name']);
            $namaTampil = mb_strlen($namaPengguna) > 16 ? mb_substr($namaPengguna, 0, 15) . '…' : $namaPengguna;
        ?>
        <a href="koleksi.php" id="profilLink" data-server-session="true" aria-label="Akun <?= e($namaPengguna) ?>"><span class="akun-nama"><?= e($namaTampil) ?></span></a>
        <form method="post" action="keluar.php" style="display:inline;margin:0;">
            <?= csrf_field() ?>
            <button type="submit" class="btn-keluar">Keluar</button>
        </form>
        <?php else: ?>
        <a href="masuk.php" id="profilLink" aria-label="Masuk"><i class="far fa-user-circle" aria-hidden="true"></i></a>
        <?php endif; ?>
    </div>
</header>
