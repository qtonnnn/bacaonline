<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';
start_secure_session();

if (is_admin()) {
    redirect_to('index.php');
}

$emailValue = '';
$emailError = '';
$passwordError = '';
$formError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = trim((string) ($_POST['email'] ?? ''));
    $passwordValue = (string) ($_POST['password'] ?? '');

    if (!csrf_verify($_POST['_csrf'] ?? null)) {
        $formError = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
        if ($emailValue === '') {
            $emailError = 'Email wajib diisi.';
        } elseif (!filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
            $emailError = 'Masukkan alamat email yang valid.';
        }

        if (trim($passwordValue) === '') {
            $passwordError = 'Kata sandi wajib diisi.';
        }

        if ($emailError === '' && $passwordError === '') {
            $result = attempt_login($emailValue, $passwordValue);
            if ($result['ok'] && is_array($result['user'])) {
                if (($result['user']['role'] ?? '') !== 'admin') {
                    $formError = 'Akun ini tidak memiliki akses panel admin.';
                } else {
                    login_user($result['user']);
                    redirect_to('index.php');
                }
            } else {
                $formError = $result['error'] ?? 'Email atau kata sandi tidak sesuai.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php render_partial('admin/head', array (
  'title' => 'Masuk Admin · AryaBook',
  'description' => 'Halaman masuk panel admin AryaBook.',
)); ?>
    <style>
        :root {
            --latar: #faf9f6;
            --permukaan: #fffefa;
            --teks: #2c2c2c;
            --teks-redup: #625c55;
            --aksen: #7a5d4a;
            --aksen-hover: #5e4739;
            --garis: #e0dcd3;
            --aksen-lembut: #b7a089;
            --galat: #8a3027;
        }

        * { box-sizing: border-box; }

        body {
            min-width: 320px;
            min-height: 100vh;
            margin: 0;
            background: var(--latar);
            color: var(--teks);
            font-family: 'Inter', sans-serif;
            line-height: 1.55;
        }

        button, input { font: inherit; }
        a, button, label[for] { cursor: pointer; }
        button:disabled { cursor: not-allowed; }

        :focus-visible {
            outline: 3px solid var(--aksen-lembut);
            outline-offset: 3px;
        }

        [hidden] { display: none !important; }

        .prototype-banner {
            position: sticky;
            z-index: 5;
            top: 0;
            padding: 10px 16px;
            background: #2c2c2c;
            color: #faf9f6;
            font-size: 12px;
            text-align: center;
        }

        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            max-width: 1120px;
            margin: 0 auto;
            padding: 22px 24px;
        }

        .brand {
            color: var(--teks);
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 25px;
            font-weight: 600;
            text-decoration: none;
        }

        .site-link {
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--aksen);
            font-size: 13px;
            text-decoration: none;
        }

        .site-link:hover { color: var(--aksen-hover); }

        .page-footer {
            padding: 18px 16px 26px;
            border-top: 1px solid var(--garis);
            color: var(--teks-redup);
            font-size: 11px;
            text-align: center;
        }

        main {
            display: grid;
            min-height: calc(100vh - 112px);
            place-items: start center;
            padding: 50px 18px 72px;
        }

        .login-card {
            width: min(100%, 440px);
            padding: clamp(24px, 6vw, 42px);
            border: 1px solid var(--garis);
            background: var(--permukaan);
        }

        .eyebrow {
            margin: 0 0 6px;
            color: var(--aksen);
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.06em;
        }

        h1 {
            margin: 0 0 8px;
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 38px;
            font-weight: 600;
            line-height: 1.05;
        }

        .intro, .demo-note {
            color: var(--teks-redup);
            font-size: 13px;
        }

        .intro { margin: 0 0 22px; }

        .demo-note {
            margin: 0 0 22px;
            padding: 10px 12px;
            border-left: 3px solid var(--aksen-lembut);
            background: #f3efe8;
        }

        .field { margin-bottom: 17px; }

        label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 600;
        }

        input {
            width: 100%;
            min-height: 46px;
            padding: 10px 12px;
            border: 1px solid #9a8f83;
            border-radius: 2px;
            background: var(--permukaan);
            color: var(--teks);
        }

        input[aria-invalid="true"] { border-color: var(--galat); }

        .field-error {
            display: block;
            min-height: 0;
            margin-top: 5px;
            color: var(--galat);
            font-size: 12px;
        }

        .field-error:empty { display: none; }

        .submit-button {
            width: 100%;
            min-height: 48px;
            margin-top: 4px;
            border: 0;
            background: var(--aksen);
            color: #fff;
            font-size: 14px;
            font-weight: 600;
        }

        .submit-button:hover { background: var(--aksen-hover); }
        .submit-button:active { background: #4a382d; }

        .form-status {
            min-height: 22px;
            margin: 12px 0 0;
            color: var(--galat);
            font-size: 12px;
        }

        @media (max-width: 520px) {
            .page-header { padding: 16px; }
            main { min-height: calc(100vh - 84px); padding-top: 24px; }
            .site-link { font-size: 12px; }
        }
    </style>
</head>
<body>
    <?php render_partial('admin/banner'); ?>
    <header class="page-header">
        <span class="brand">AryaBook · Admin</span>
        <a class="site-link" href="../index.php"><i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i> Lihat situs</a>
    </header>
    <main>
        <section class="login-card" aria-labelledby="loginHeading">
            <p class="eyebrow">RUANG PENGELOLAAN</p>
            <h1 id="loginHeading">Masuk admin</h1>
            <p class="intro">Masuk dengan akun admin untuk mengelola katalog buku AryaBook.</p>
            <form id="loginForm" method="post" action="masuk.php" novalidate>
                <?= csrf_field() ?>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" autocomplete="email" required value="<?= e($emailValue) ?>"<?= $emailError !== '' ? ' aria-invalid="true"' : '' ?> aria-describedby="emailError">
                    <small class="field-error" id="emailError"><?= e($emailError) ?></small>
                </div>
                <div class="field">
                    <label for="password">Kata sandi</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required<?= $passwordError !== '' ? ' aria-invalid="true"' : '' ?> aria-describedby="passwordError">
                    <small class="field-error" id="passwordError"><?= e($passwordError) ?></small>
                </div>
                <button class="submit-button" type="submit">Masuk ke panel</button>
                <p class="form-status" id="formStatus" role="status" aria-live="polite"><?= e($formError) ?></p>
            </form>
        </section>
    </main>
    <footer class="page-footer">Panel admin · AryaBook</footer>
    <script>
        const loginForm = document.getElementById('loginForm');
        const emailField = document.getElementById('email');
        const passwordField = document.getElementById('password');
        const emailError = document.getElementById('emailError');
        const passwordError = document.getElementById('passwordError');
        const loginStatus = document.getElementById('formStatus');

        loginForm.addEventListener('submit', function (event) {
            emailError.textContent = '';
            passwordError.textContent = '';
            emailField.removeAttribute('aria-invalid');
            passwordField.removeAttribute('aria-invalid');
            loginStatus.textContent = '';

            const email = emailField.value.trim();
            const password = passwordField.value;
            const invalidFields = [];

            if (!email) {
                emailError.textContent = 'Email wajib diisi.';
                invalidFields.push(emailField);
            } else if (!emailField.validity.valid) {
                emailError.textContent = 'Masukkan alamat email yang valid.';
                invalidFields.push(emailField);
            }

            if (!password.trim()) {
                passwordError.textContent = 'Kata sandi wajib diisi.';
                invalidFields.push(passwordField);
            }

            invalidFields.forEach(function (field) {
                field.setAttribute('aria-invalid', 'true');
            });

            if (invalidFields.length) {
                event.preventDefault();
                invalidFields[0].focus();
            }
        });
    </script>
</body>
</html>
