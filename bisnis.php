<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

$currentUser = current_user();
$membershipMessage = '';
$membershipError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $currentUser !== null) {
    if (!csrf_verify($_POST['_csrf'] ?? null)) {
        $membershipError = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
        $action = trim((string) ($_POST['action'] ?? ''));
        $userId = (int) $currentUser['id'];
        try {
            if ($action === 'activate') {
                $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
                update_user_membership($userId, 'anggota', 'bulanan', $expiresAt);
                refresh_user_session($userId);
                $currentUser = current_user();
                $membershipMessage = 'Keanggotaan uji coba aktif hingga ' . date('d M Y', strtotime($expiresAt)) . '.';
            } elseif ($action === 'cancel') {
                update_user_membership($userId, 'gratis', null, null);
                refresh_user_session($userId);
                $currentUser = current_user();
                $membershipMessage = 'Status akun dikembalikan ke paket Gratis.';
            }
        } catch (Throwable $error) {
            $membershipError = 'Status keanggotaan gagal diperbarui. Pastikan koneksi database siap.';
        }
    }
}

$isActiveMember = $currentUser !== null && user_can_read_book(['akses' => 'anggota'], $currentUser);
$isExplicitMember = $currentUser !== null && ($currentUser['membership_status'] ?? 'gratis') === 'anggota';
$expiryText = '';
if ($currentUser !== null && !empty($currentUser['membership_expires_at'])) {
    $ts = strtotime((string) $currentUser['membership_expires_at']);
    if ($ts !== false) {
        $expiryText = date('d M Y', $ts);
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <?php render_partial('head', array (
  'title' => 'Keanggotaan · AryaBook',
  'description' => 'Informasi keanggotaan AryaBook belum tersedia.',
)); ?>
    <style>
        /* === JUDUL HALAMAN === */
        .page-hero {
            text-align: center;
            margin: 1.5rem 0 3rem;
        }

        .page-hero h1 {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 500;
            font-size: 3.5rem;
            color: #1f1e1c;
            margin-bottom: 0.8rem;
        }

        .hero-divider {
            width: 70px;
            height: 2px;
            background: #b7a089;
            margin: 1.2rem auto 1.5rem;
        }

        .page-hero .subhead {
            font-size: 1.2rem;
            font-weight: 300;
            color: #5f584f;
            max-width: 600px;
            margin: 0 auto;
        }

        /* === TABEL PERBANDINGAN PAKET (GRATIS VS LANGGANAN BULANAN) === */
        .model-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
            max-width: 860px;
            margin: 3.5rem auto 2rem;
        }

        .model-card {
            background: #ffffffc7;
            border-radius: 28px;
            padding: 2.2rem 1.8rem;
            border: 1px solid #e7e0d8;
            backdrop-filter: blur(2px);
            box-shadow: 0 16px 28px -12px rgba(50, 40, 30, 0.04);
            transition: transform 0.25s, border-color 0.2s;
            display: flex;
            flex-direction: column;
        }

        .model-card:hover {
            transform: translateY(-6px);
            border-color: #cfc3b6;
        }

        .model-badge {
            font-family: 'Inter', sans-serif;
            font-weight: 500;
            font-size: 0.8rem;
            letter-spacing: 2px;
            color: #7a5d4a;
            margin-bottom: 1rem;
        }

        .model-icon {
            font-size: 2.6rem;
            color: #7a5d4a;
            margin-bottom: 1.2rem;
        }

        .model-card h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.4rem;
            font-weight: 600;
            margin-bottom: 0.8rem;
            color: #1f1e1c;
        }

        .price {
            font-size: 2rem;
            font-weight: 400;
            color: #2b2a28;
            margin-bottom: 0.8rem;
            font-family: 'Cormorant Garamond', serif;
        }

        .price small {
            font-size: 1rem;
            font-family: 'Inter', sans-serif;
            color: #6f675d;
            font-weight: 300;
        }

        .model-desc {
            color: #4f4940;
            margin-bottom: 1.8rem;
            font-weight: 300;
            flex: 1;
        }

        .feature-list {
            list-style: none;
            margin-bottom: 2rem;
        }

        .feature-list li {
            margin-bottom: 0.7rem;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.95rem;
        }

        .feature-list i.fa-check {
            color: #7a5d4a;
            font-size: 1rem;
        }

        .btn-outline-dark,
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-family: 'Inter', sans-serif;
            padding: 0.8rem 1.5rem;
            border-radius: 40px;
            font-weight: 400;
            cursor: pointer;
            transition: 0.2s;
            text-align: center;
            margin-top: auto;
            font-size: 0.95rem;
            min-height: 44px;
        }

        .btn-outline-dark {
            background: transparent;
            border: 1px solid #b7a089;
            color: #5e4739;
        }

        .btn-primary {
            background: #7a5d4a;
            border: 1px solid #7a5d4a;
            color: white;
        }

        .btn-outline-dark:hover {
            background: #7a5d4a;
            color: white;
        }

        .btn-primary:hover {
            background: #5e4739;
            border-color: #5e4739;
        }

        /* highlight untuk paket rekomendasi */
        .model-card.featured {
            border: 2px solid #b7a089;
            background: #ffffff;
            box-shadow: 0 22px 34px -16px rgba(100, 70, 50, 0.08);
        }

        /* === BAGIAN BAGI HASIL & TRANSPARANSI (PENERBIT/PENULIS) === */
        .section-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 4rem 0 1.8rem;
        }

        .section-label h2 {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 500;
            font-size: 2.2rem;
            color: #2b2a28;
        }

        .split-benefit {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2.5rem;
            margin-bottom: 2.5rem;
        }

        .benefit-card {
            background: #ffffffd6;
            border-radius: 24px;
            padding: 2rem;
            border: 1px solid #e4dfd7;
        }

        .benefit-card h3 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.9rem;
            font-weight: 500;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .benefit-card h3 i {
            color: #7a5d4a;
            font-size: 1.8rem;
        }

        .royalty-info {
            background: #f3efe9;
            border-radius: 18px;
            padding: 1.5rem;
            margin: 1.5rem 0;
            text-align: center;
        }

        .royalty-percent {
            font-family: 'Cormorant Garamond', serif;
            font-size: 3rem;
            font-weight: 600;
            color: #1f1e1c;
        }

        .divider-light {
            height: 1px;
            background: #ddd6ce;
            margin: 1.5rem 0;
        }

        /* === FAQ SINGKAT === */
        .faq-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.8rem;
            margin: 2rem 0 2rem;
        }

        .faq-item {
            background: #ffffffc7;
            padding: 1.5rem 1.8rem;
            border-radius: 18px;
            border: 1px solid #ece5dd;
        }

        .faq-item h4 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        /* === CTA PENUTUP === */
        .cta-box {
            background: #e8e2d9b0;
            border-radius: 36px;
            padding: 2.8rem 2.5rem;
            margin: 4rem 0 2rem;
            text-align: center;
            border: 1px solid #dbd2c7;
        }

        .cta-box h3 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.6rem;
            margin-bottom: 1rem;
        }

        .toast {
            position: fixed;
            bottom: 24px;
            left: 50%;
            transform: translateX(-50%) translateY(16px);
            background: #2c2c2c;
            color: #faf9f6;
            padding: 0.75rem 1.4rem;
            border-radius: 40px;
            font-size: 0.92rem;
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.2);
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.25s, transform 0.25s;
            z-index: 1000;
        }

        .toast.show {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }

        @media (max-width: 900px) {
            .model-grid {
                grid-template-columns: 1fr;
            }

            .split-benefit {
                grid-template-columns: 1fr;
            }

            .faq-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .page-hero h1 {
                font-size: 2.4rem;
            }
            .cta-box {
                padding: 2.2rem 1.5rem;
            }
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <?php render_partial('header', array (
  'activeNav' => 'bisnis',
  'logoSub' => 'KEANGGOTAAN',
)); ?>

        <section class="page-hero">
            <h1>Keanggotaan AryaBook</h1>
            <div class="hero-divider"></div>
            <p class="subhead">Pilih akses sesuai ritme bacamu. Pembayaran daring belum terintegrasi; aktivasi di halaman ini bersifat simulasi untuk pengujian lokal.</p>
            <?php if ($membershipMessage !== ''): ?>
                <p role="status" aria-live="polite" style="margin-top:1.2rem;color:#33442b;font-weight:500;"><?= e($membershipMessage) ?></p>
            <?php endif; ?>
            <?php if ($membershipError !== ''): ?>
                <p role="alert" style="margin-top:1.2rem;color:#8a3027;font-weight:500;"><?= e($membershipError) ?></p>
            <?php endif; ?>
        </section>

        <section class="model-grid" aria-label="Pilihan paket keanggotaan">
            <article class="model-card">
                <span class="model-badge">AKSES DASAR</span>
                <div class="model-icon"><i class="fas fa-book-open" aria-hidden="true"></i></div>
                <h2>Gratis</h2>
                <p class="price">Rp0 <small>/ selamanya</small></p>
                <p class="model-desc">Akses seluruh katalog berlabel Gratis, simpan koleksi, dan lanjutkan progres membaca dari perangkat mana pun.</p>
                <ul class="feature-list">
                    <li><i class="fas fa-check" aria-hidden="true"></i> Semua buku kategori Gratis</li>
                    <li><i class="fas fa-check" aria-hidden="true"></i> Koleksi &amp; status baca tersimpan di akun</li>
                    <li><i class="fas fa-check" aria-hidden="true"></i> Pengaturan tema, huruf, dan progres bab</li>
                </ul>
                <?php if ($currentUser === null): ?>
                    <a href="daftar.php" class="btn-outline-dark">Daftar gratis</a>
                <?php elseif (!$isExplicitMember): ?>
                    <a href="jelajah.php" class="btn-outline-dark">Paket aktif saat ini</a>
                <?php else: ?>
                    <form method="post" action="bisnis.php" style="margin-top:auto;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="cancel">
                        <button type="submit" class="btn-outline-dark" style="width:100%;">Kembali ke Gratis</button>
                    </form>
                <?php endif; ?>
            </article>

            <article class="model-card featured">
                <span class="model-badge">REKOMENDASI</span>
                <div class="model-icon"><i class="fas fa-feather-alt" aria-hidden="true"></i></div>
                <h2>Anggota Bulanan</h2>
                <p class="price">Uji coba <small>/ 30 hari</small></p>
                <p class="model-desc">Buka seluruh buku berlabel Khusus Anggota. Selama integrasi pembayaran belum aktif, tombol di bawah mengaktifkan status anggota di database.</p>
                <ul class="feature-list">
                    <li><i class="fas fa-check" aria-hidden="true"></i> Semua fitur paket Gratis</li>
                    <li><i class="fas fa-check" aria-hidden="true"></i> Akses penuh buku Khusus Anggota</li>
                    <li><i class="fas fa-check" aria-hidden="true"></i> Progres baca tersinkronisasi per akun</li>
                </ul>
                <?php if ($currentUser === null): ?>
                    <a href="masuk.php?next=bisnis.php" class="btn-primary">Masuk untuk aktifkan</a>
                <?php elseif ($isExplicitMember && $isActiveMember): ?>
                    <a href="jelajah.php" class="btn-primary">Aktif<?= $expiryText !== '' ? ' s.d. ' . e($expiryText) : '' ?></a>
                <?php else: ?>
                    <form method="post" action="bisnis.php" style="margin-top:auto;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="activate">
                        <button type="submit" class="btn-primary" style="width:100%;">Aktifkan anggota (simulasi)</button>
                    </form>
                <?php endif; ?>
            </article>
        </section>

        <?php render_partial('footer', array (
  'footerText' => '© 2025 AryaBook · Model bisnis berkelanjutan',
  'secondLinkLabel' => 'Syarat',
)); ?>
    </div>
</body>

</html>