<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
start_secure_session();

$safeNext = safe_redirect_target($_POST['next'] ?? $_GET['next'] ?? null, 'koleksi.php');
$loggedInUser = current_user();
$emailValue = '';
$errors = ['email' => '', 'sandi' => ''];
$formError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $loggedInUser === null) {
    $emailValue = trim((string) ($_POST['email'] ?? ''));
    $sandiValue = (string) ($_POST['sandi'] ?? '');

    if (!csrf_verify($_POST['_csrf'] ?? null)) {
        $formError = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
        if ($emailValue === '') {
            $errors['email'] = 'Email wajib diisi.';
        } elseif (!filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format email belum benar, contoh: nama@email.com.';
        }

        if ($sandiValue === '') {
            $errors['sandi'] = 'Kata sandi wajib diisi.';
        }

        if ($errors['email'] === '' && $errors['sandi'] === '') {
            $result = attempt_login($emailValue, $sandiValue);
            if ($result['ok'] && is_array($result['user'])) {
                login_user($result['user']);
                redirect_to($safeNext);
            }
            $formError = $result['error'] ?? 'Gagal masuk. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php render_partial('head', [
        'title' => 'Masuk · AryaBook',
        'description' => 'Masuk ke akun AryaBook untuk melanjutkan bacaan dan mengelola koleksimu.',
        'robots' => 'noindex, nofollow',
    ]); ?>
    <style>
        /* === FORMULIR AKUN === */
        .auth-area {
            display: flex;
            justify-content: center;
            padding: 0.5rem 0 1rem;
        }

        .auth-card {
            width: 100%;
            max-width: 470px;
            background: #ffffffd6;
            border: 1px solid #e4dfd7;
            border-radius: 28px;
            padding: 2.4rem 1.9rem;
            box-shadow: 0 8px 18px -8px rgba(70, 50, 35, 0.08);
        }

        .auth-card h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.3rem;
            font-weight: 600;
            color: #1f1e1c;
            margin-bottom: 0.3rem;
            line-height: 1.2;
        }

        .auth-intro {
            color: #6f675d;
            font-weight: 300;
            font-size: 0.95rem;
            margin-bottom: 1.3rem;
        }

        .catatan-prototipe {
            background: #f3efe9;
            border-left: 3px solid #b7a089;
            border-radius: 0 10px 10px 0;
            padding: 0.55rem 0.85rem;
            font-size: 0.8rem;
            color: #5f584f;
            margin-bottom: 1.5rem;
        }

        .catatan-prototipe i {
            color: #7a5d4a;
            margin-right: 5px;
        }

        .field {
            margin-bottom: 0.4rem;
        }

        .field > label {
            display: block;
            font-size: 0.88rem;
            font-weight: 500;
            color: #4f443b;
            margin-bottom: 0.4rem;
        }

        .input-wrap {
            position: relative;
        }

        .field input[type="text"],
        .field input[type="email"],
        .field input[type="password"] {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #e0dcd3;
            border-radius: 14px;
            background: #ffffff;
            font-family: 'Inter', sans-serif;
            font-size: 1rem;
            color: #2c2c2c;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .field .input-wrap input {
            padding-right: 2.7rem;
        }

        .field input:focus {
            border-color: #7a5d4a;
            box-shadow: 0 0 0 3px rgba(122, 93, 74, 0.16);
        }

        .field input[aria-invalid="true"] {
            border-color: #a4472f;
        }

        .toggle-pass {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #7a7166;
            font-size: 1rem;
            padding: 6px 8px;
            border-radius: 8px;
            cursor: pointer;
            transition: color 0.2s, background-color 0.2s;
        }

        .toggle-pass:hover {
            color: #5e4739;
            background: #f0ebe3;
        }

        .toggle-pass:focus-visible {
            outline: 2px solid #7a5d4a;
            outline-offset: 2px;
        }

        .field-error {
            min-height: 1.1rem;
            font-size: 0.8rem;
            color: #a4472f;
            margin-top: 0.3rem;
        }

        .form-status {
            min-height: 1.2rem;
            font-size: 0.88rem;
            color: #5e4739;
            margin-bottom: 0.7rem;
        }

        .btn-utama {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
            background: #7a5d4a;
            color: #ffffff;
            border: 1px solid #7a5d4a;
            padding: 0.85rem 1.5rem;
            border-radius: 40px;
            font-family: 'Inter', sans-serif;
            font-size: 0.98rem;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.2s, border-color 0.2s;
        }

        .btn-utama:hover {
            background: #5e4739;
            border-color: #5e4739;
        }

        .btn-utama:disabled {
            opacity: 0.6;
            cursor: default;
        }

        .btn-samping {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            background: transparent;
            color: #5e4739;
            border: 1px solid #b7a089;
            padding: 0.85rem 1.5rem;
            border-radius: 40px;
            font-family: 'Inter', sans-serif;
            font-size: 0.98rem;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            margin-top: 0.8rem;
            transition: background-color 0.2s, border-color 0.2s;
        }

        .btn-samping:hover {
            background: #f0ebe3;
            border-color: #7a5d4a;
        }

        .btn-utama:focus-visible,
        .btn-samping:focus-visible {
            outline: 2px solid #7a5d4a;
            outline-offset: 3px;
        }

        .auth-tambahan {
            text-align: center;
            font-size: 0.88rem;
            color: #6f675d;
            margin-top: 1.1rem;
        }

        .auth-tambahan a {
            color: #7a5d4a;
            text-decoration: none;
            border-bottom: 1px dotted #b7a089;
        }

        .auth-tambahan a:hover {
            color: #5e4739;
        }

        .auth-atas {
            margin-top: 1rem;
            text-align: right;
            font-size: 0.85rem;
        }

        .auth-atas a {
            color: #7a5d4a;
            text-decoration: none;
            border-bottom: 1px dotted #b7a089;
        }

        .auth-atas a:hover {
            color: #5e4739;
        }

        /* === TOAST === */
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
            .main-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
        }

        @media (max-width: 600px) {
            .auth-card {
                padding: 1.8rem 1.2rem;
            }
        }
    </style>
</head>
<body>
<div class="wrapper">
    <?php render_partial('header', ['logoSub' => 'MASUK', 'useNavTag' => true]); ?>

    <main class="auth-area">
        <?php if ($loggedInUser === null): ?>
        <section class="auth-card" id="kartuMasuk" aria-labelledby="judulMasuk">
            <h1 id="judulMasuk">Masuk</h1>
            <p class="auth-intro">Selamat datang kembali. Lanjutkan bacaanmu di AryaBook.</p>

            <form id="formMasuk" method="post" action="masuk.php" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="next" value="<?= e($safeNext) ?>">
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" autocomplete="email" placeholder="nama@email.com" value="<?= e($emailValue) ?>"<?= $errors['email'] !== '' ? ' aria-invalid="true"' : '' ?> aria-describedby="err-email">
                    <p class="field-error" id="err-email" aria-live="polite"><?= e($errors['email']) ?></p>
                </div>

                <div class="field">
                    <label for="sandi">Kata sandi</label>
                    <div class="input-wrap">
                        <input type="password" id="sandi" name="sandi" autocomplete="current-password"<?= $errors['sandi'] !== '' ? ' aria-invalid="true"' : '' ?> aria-describedby="err-sandi">
                        <button type="button" class="toggle-pass" id="toggleSandi" aria-label="Tampilkan kata sandi" aria-pressed="false">
                            <i class="far fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    <p class="field-error" id="err-sandi" aria-live="polite"><?= e($errors['sandi']) ?></p>
                </div>

                <p class="form-status" id="formStatus" role="status" aria-live="polite"><?= e($formError) ?></p>

                <button type="submit" class="btn-utama" id="btnMasuk">Masuk</button>
            </form>

            <p class="auth-atas"><a href="#" id="lupaSandi">Lupa kata sandi?</a></p>
            <p class="auth-tambahan">Belum punya akun? <a href="daftar.php">Daftar</a></p>
        </section>
        <?php else: ?>
        <section class="auth-card" id="kartuSudahMasuk" aria-labelledby="judulSudahMasuk">
            <h1 id="judulSudahMasuk">Kamu sudah masuk sebagai <span id="namaSesi"><?= e((string) $loggedInUser['name']) ?></span></h1>
            <p class="auth-intro">Koleksi dan progres bacamu sudah siap dilanjutkan.</p>
            <a class="btn-utama" href="koleksi.php">Ke Koleksi</a>
            <form method="post" action="keluar.php">
                <?= csrf_field() ?>
                <button type="submit" class="btn-samping" id="btnKeluarKartu">Keluar</button>
            </form>
        </section>
        <?php endif; ?>
    </main>

    <?php render_partial('footer'); ?>
</div>

<div id="toast" class="toast" role="status" aria-live="polite"></div>

<script>
    (function () {
        var form = document.getElementById('formMasuk');
        if (!form) return;

        function tampilkanToast(pesan) {
            var toast = document.getElementById('toast');
            toast.textContent = pesan;
            toast.classList.add('show');
            window.clearTimeout(tampilkanToast._timer);
            tampilkanToast._timer = window.setTimeout(function () {
                toast.classList.remove('show');
            }, 2600);
        }

        function tampilkanGalat(idInput, idGalat, pesan) {
            var input = document.getElementById(idInput);
            var galat = document.getElementById(idGalat);
            galat.textContent = pesan || '';
            if (pesan) {
                input.setAttribute('aria-invalid', 'true');
                return false;
            }
            input.removeAttribute('aria-invalid');
            return true;
        }

        function validEmail(nilai) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(nilai);
        }

        var emailInput = document.getElementById('email');
        var sandiInput = document.getElementById('sandi');

        [[emailInput, 'err-email'], [sandiInput, 'err-sandi']].forEach(function (pasangan) {
            pasangan[0].addEventListener('input', function () {
                if (document.getElementById(pasangan[1]).textContent) {
                    tampilkanGalat(pasangan[0].id, pasangan[1], '');
                }
            });
        });

        document.getElementById('toggleSandi').addEventListener('click', function () {
            var sedangTampil = sandiInput.type === 'password';
            sandiInput.type = sedangTampil ? 'text' : 'password';
            this.setAttribute('aria-pressed', sedangTampil ? 'true' : 'false');
            this.setAttribute('aria-label', sedangTampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            this.querySelector('i').className = sedangTampil ? 'far fa-eye-slash' : 'far fa-eye';
        });

        document.getElementById('lupaSandi').addEventListener('click', function (e) {
            e.preventDefault();
            tampilkanToast('Fitur reset kata sandi belum tersedia.');
        });

        form.addEventListener('submit', function (e) {
            var email = emailInput.value.trim();
            var sandi = sandiInput.value;
            var pesanEmail = !email
                ? 'Email wajib diisi.'
                : (validEmail(email) ? '' : 'Format email belum benar, contoh: nama@email.com.');
            var pesanSandi = sandi ? '' : 'Kata sandi wajib diisi.';

            var okEmail = tampilkanGalat('email', 'err-email', pesanEmail);
            var okSandi = tampilkanGalat('sandi', 'err-sandi', pesanSandi);

            if (!okEmail) {
                e.preventDefault();
                emailInput.focus();
                return;
            }
            if (!okSandi) {
                e.preventDefault();
                sandiInput.focus();
            }
        });
    })();
</script>
</body>
</html>
