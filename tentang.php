<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php render_partial('head', array (
  'title' => 'Tentang · AryaBook',
  'description' => 'Tentang AryaBook · Kisah, nilai, dan tim di balik ruang baca digital yang tenang.',
)); ?>
    <style>
        body {
            line-height: 1.6;
        }

        /* === JUDUL HALAMAN === */
        .page-hero {
            text-align: center;
            margin: 2rem 0 3.5rem;
        }

        .page-hero h1 {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 500;
            font-size: 4rem;
            color: #1f1e1c;
            margin-bottom: 0.8rem;
            letter-spacing: -0.5px;
        }

        .hero-divider {
            width: 80px;
            height: 2px;
            background: #b7a089;
            margin: 1.2rem auto 1.5rem;
        }

        .page-hero .tagline {
            font-size: 1.3rem;
            font-weight: 300;
            color: #5f584f;
            max-width: 650px;
            margin: 0 auto;
        }

        /* === BAGIAN VISI & CERITA === */
        .story-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3.5rem;
            margin-bottom: 4rem;
            align-items: center;
        }

        .story-text h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.4rem;
            font-weight: 500;
            color: #2b2a28;
            margin-bottom: 1.2rem;
        }

        .story-text p {
            color: #4a443c;
            margin-bottom: 1.5rem;
            font-weight: 300;
            font-size: 1.05rem;
        }

        .signature {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.8rem;
            color: #7a5d4a;
            margin-top: 1rem;
        }

        .story-visual {
            background: #e8e2d9;
            border-radius: 32px;
            aspect-ratio: 1/0.9;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #ddd4c9;
            box-shadow: 0 20px 30px -10px rgba(70, 50, 35, 0.06);
            overflow: hidden;
        }

        .visual-content {
            text-align: center;
            color: #5e4e40;
        }

        .visual-content i {
            font-size: 5rem;
            color: #7a5d4a;
            opacity: 0.7;
            margin-bottom: 0.5rem;
        }

        .visual-content p {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.8rem;
        }

        /* === TIM / KURATOR === */
        .section-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 3rem 0 1.8rem;
        }

        .section-label h2 {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 500;
            font-size: 2.2rem;
            color: #2b2a28;
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
        }

        .team-card {
            background: #ffffffc7;
            padding: 2rem 1.5rem;
            border-radius: 24px;
            border: 1px solid #e7e0d8;
            text-align: center;
            backdrop-filter: blur(2px);
            transition: transform 0.2s;
        }

        .team-card:hover {
            transform: translateY(-5px);
            border-color: #cfc3b6;
        }

        .team-avatar {
            width: 100px;
            height: 100px;
            background: #d9d2c5;
            border-radius: 50%;
            margin: 0 auto 1.2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.8rem;
            color: #7a5d4a;
            border: 3px solid #f0ebe4;
        }

        .team-card h3 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 0.2rem;
        }

        .team-role {
            color: #7a5d4a;
            font-weight: 400;
            font-size: 0.9rem;
            letter-spacing: 1px;
            margin-bottom: 0.8rem;
        }

        .team-quote {
            font-size: 0.9rem;
            color: #635b52;
            font-style: italic;
        }

        /* === NILAI / VALUE === */
        .values-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
            margin: 2rem 0 3rem;
        }

        .value-item {
            text-align: left;
            padding: 1.5rem;
            background: #ffffffd6;
            border-radius: 20px;
            border: 1px solid #eae3db;
        }

        .value-icon {
            font-size: 2rem;
            color: #7a5d4a;
            margin-bottom: 1rem;
        }

        .value-item h4 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.6rem;
            margin-bottom: 0.5rem;
        }

        .value-item p {
            color: #5f574e;
            font-weight: 300;
        }

        /* === STATISTIK SEDERHANA === */
        .stats-banner {
            display: flex;
            justify-content: space-around;
            background: #ffffffec;
            border-radius: 48px;
            padding: 2.5rem 2rem;
            margin: 4rem 0 3rem;
            border: 1px solid #e4dfd7;
            flex-wrap: wrap;
        }

        .stat-block {
            text-align: center;
        }

        .stat-number-lg {
            font-family: 'Cormorant Garamond', serif;
            font-size: 3.5rem;
            font-weight: 600;
            color: #1f1e1c;
            line-height: 1;
        }

        .stat-caption {
            color: #6b635a;
            letter-spacing: 1px;
            font-size: 0.9rem;
        }

        /* === KONTAK / NEWSLETTER === */
        .contact-box {
            background: #e8e2d9b0;
            border-radius: 32px;
            padding: 2.8rem 2.5rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            margin: 2.5rem 0 1rem;
            border: 1px solid #dbd2c7;
        }

        .contact-text h3 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.2rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .contact-text p {
            color: #4a443c;
        }

        .newsletter-input {
            display: flex;
            gap: 0.5rem;
        }

        .newsletter-input input {
            padding: 0.9rem 1.5rem;
            border: 1px solid #cfc3b6;
            border-radius: 60px;
            background: white;
            font-family: 'Inter', sans-serif;
            min-width: 260px;
            outline: none;
        }

        .newsletter-input input:focus {
            outline: 2px solid #7a5d4a;
            outline-offset: 2px;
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

        .btn-primary {
            background: #7a5d4a;
            border: none;
            color: white;
            padding: 0.9rem 2rem;
            border-radius: 60px;
            font-weight: 400;
            cursor: pointer;
            transition: 0.2s;
            font-family: 'Inter', sans-serif;
        }

        .btn-primary:hover {
            background: #5e4739;
        }

        /* responsif */
        @media (max-width: 900px) {
            .story-section {
                grid-template-columns: 1fr;
            }
            .team-grid, .values-grid {
                grid-template-columns: 1fr;
            }
            .stats-banner {
                gap: 2rem;
            }
            .contact-box {
                flex-direction: column;
                align-items: flex-start;
                gap: 1.5rem;
            }
        }

        @media (max-width: 600px) {
            .page-hero h1 {
                font-size: 2.5rem;
            }
            .contact-box {
                padding: 2rem 1.5rem;
            }
            .contact-text h3 {
                font-size: 1.8rem;
            }
            .newsletter-input {
                width: 100%;
                flex-wrap: wrap;
            }
            .newsletter-input input {
                min-width: 0;
                flex: 1 1 180px;
                width: 100%;
            }
        }
    </style>
</head>
<body>
<div class="wrapper">
    <?php render_partial('header', array (
  'activeNav' => 'tentang',
  'logoSub' => 'TENTANG',
)); ?>

    <!-- Hero Tentang -->
    <div class="page-hero">
        <h1>Di Balik Setiap Halaman</h1>
        <div class="hero-divider"></div>
        <div class="tagline">Informasi tentang AryaBook belum tersedia.</div>
    </div>

    <?php render_partial('footer', array (
  'footerText' => '© 2025 AryaBook · Sebuah perjalanan membaca',
)); ?>
</div>
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<script>
    (function () {
        var toast = document.getElementById('toast');

        function tampilkanToast(pesan) {
            toast.textContent = pesan;
            toast.classList.add('show');
            window.clearTimeout(tampilkanToast._timer);
            tampilkanToast._timer = window.setTimeout(function () {
                toast.classList.remove('show');
            }, 2600);
        }

        const newsletterButton = document.querySelector('.newsletter-input .btn-primary');
        if (newsletterButton) {
            newsletterButton.addEventListener('click', function () {
                tampilkanToast('Fitur ini belum tersedia di prototipe');
            });
        }
    })();
</script>

</body>
</html>