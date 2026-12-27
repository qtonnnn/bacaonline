<?php
declare(strict_types=1);

$footerText = $footerText ?? ('© 2025 ' . config('app_name', 'AryaBook') . ' · Baca dengan rasa');
$secondLinkLabel = $secondLinkLabel ?? 'Bantuan';
?>
<footer class="main-footer">
    <div><?= e($footerText) ?></div>
    <div class="footer-links">
        <a href="#">Privasi</a>
        <a href="#"><?= e($secondLinkLabel) ?></a>
        <a href="#">Kontak</a>
        <a href="#" aria-label="Instagram <?= e((string) config('app_name', 'AryaBook')) ?>"><i class="fab fa-instagram" aria-hidden="true"></i></a>
        <a href="#" aria-label="Twitter <?= e((string) config('app_name', 'AryaBook')) ?>"><i class="fab fa-twitter" aria-hidden="true"></i></a>
    </div>
</footer>
