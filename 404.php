<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php render_partial('head', [
        'title' => 'Halaman Tidak Ditemukan · AryaBook',
        'description' => 'Halaman yang kamu cari tidak ditemukan di AryaBook.',
        'robots' => 'noindex, nofollow',
    ]); ?>
    <style>
        .not-found-panel {
            text-align: center;
            background: #ffffffd6;
            border: 1px solid #e4dfd7;
            border-radius: 24px;
            padding: 4rem 1.5rem;
            margin: 2rem auto 4rem;
            max-width: 680px;
            box-shadow: 0 8px 18px -8px rgba(70, 50, 35, 0.04);
        }

        .not-found-code {
            font-family: 'Cormorant Garamond', serif;
            font-size: 4.5rem;
            font-weight: 600;
            line-height: 1;
            color: #7a5d4a;
            margin-bottom: 0.75rem;
        }

        .not-found-panel h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.3rem;
            font-weight: 600;
            color: #1f1e1c;
            margin-bottom: 0.6rem;
        }

        .not-found-panel p {
            color: #5f584f;
            max-width: 44ch;
            margin: 0 auto 2rem;
            font-weight: 300;
        }

        .not-found-actions {
            display: flex;
            gap: 0.85rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-kembali,
        .btn-jelajah {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.8rem 1.9rem;
            border-radius: 40px;
            text-decoration: none;
            font-size: 0.95rem;
            transition: background-color 0.2s, border-color 0.2s;
        }

        .btn-kembali {
            background: #7a5d4a;
            color: #ffffff;
        }

        .btn-kembali:hover {
            background: #5e4739;
        }

        .btn-jelajah {
            background: #ffffff;
            color: #3a3632;
            border: 1px solid #d5cdc2;
        }

        .btn-jelajah:hover {
            border-color: #7a5d4a;
        }
    </style>
</head>
<body>
<div class="wrapper">
    <?php render_partial('header', ['logoSub' => 'BACA']); ?>

    <main>
        <section class="not-found-panel" aria-labelledby="judul404">
            <div class="not-found-code" aria-hidden="true">404</div>
            <h1 id="judul404">Halaman tidak ditemukan</h1>
            <p>Tautan yang kamu tuju mungkin sudah dipindahkan atau belum tersedia. Mari kembali ke beranda atau jelajahi katalog buku kami.</p>
            <div class="not-found-actions">
                <a class="btn-kembali" href="index.php">
                    <i class="fas fa-home" aria-hidden="true"></i>
                    <span>Kembali ke Beranda</span>
                </a>
                <a class="btn-jelajah" href="jelajah.php">
                    <i class="fas fa-compass" aria-hidden="true"></i>
                    <span>Jelajah Katalog</span>
                </a>
            </div>
        </section>
    </main>

    <?php render_partial('footer', ['footerText' => '© 2025 AryaBook · Sebuah perjalanan membaca']); ?>
</div>
</body>
</html>
