<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
start_secure_session();

if (is_logged_in()) {
    redirect_to('koleksi.php');
}

$namaValue = '';
$emailValue = '';
$setujuChecked = false;
$errors = [
    'nama' => '',
    'email' => '',
    'sandi' => '',
    'konfirmasi' => '',
    'setuju' => '',
];
$formError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaValue = trim((string) ($_POST['nama'] ?? ''));
    $emailValue = trim((string) ($_POST['email'] ?? ''));
    $sandiValue = (string) ($_POST['sandi'] ?? '');
    $konfirmasiValue = (string) ($_POST['konfirmasi'] ?? '');
    $setujuChecked = isset($_POST['setuju']);

    if (!csrf_verify($_POST['_csrf'] ?? null)) {
        $formError = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
        if ($namaValue === '') {
            $errors['nama'] = 'Nama lengkap wajib diisi.';
        } elseif (strlen($namaValue) > 100) {
            $errors['nama'] = 'Nama lengkap maksimal 100 karakter.';
        }

        if ($emailValue === '') {
            $errors['email'] = 'Email wajib diisi.';
        } elseif (!filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format email belum benar, contoh: nama@email.com.';
        }

        if ($sandiValue === '') {
            $errors['sandi'] = 'Kata sandi wajib diisi.';
        } elseif (strlen($sandiValue) < 8) {
            $errors['sandi'] = 'Kata sandi minimal 8 karakter.';
        }

        if ($konfirmasiValue === '') {
            $errors['konfirmasi'] = 'Konfirmasi kata sandi wajib diisi.';
        } elseif ($konfirmasiValue !== $sandiValue) {
            $errors['konfirmasi'] = 'Konfirmasi kata sandi tidak sama.';
        }

        if (!$setujuChecked) {
            $errors['setuju'] = 'Kamu harus menyetujui syarat & ketentuan.';
        }

        $hasError = false;
        foreach ($errors as $message) {
            if ($message !== '') {
                $hasError = true;
                break;
            }
        }

        if (!$hasError) {
            $result = register_user($namaValue, $emailValue, $sandiValue);
            if ($result['ok'] && is_array($result['user'])) {
                login_user($result['user']);
                redirect_to('koleksi.php');
            }
            $formError = $result['error'] ?? 'Pendaftaran gagal. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php render_partial('head', [
        'title' => 'Daftar · AryaBook',
        'description' => 'Daftar akun AryaBook untuk mulai menyimpan koleksi dan progres membaca.',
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

        .kekuatan {
            font-size: 0.8rem;
            color: #6f675d;
            margin-top: 0.3rem;
            min-height: 1.1rem;
        }

        .kekuatan strong {
            font-weight: 500;
        }

        .kekuatan strong.lemah {
            color: #a4472f;
        }

        .kekuatan strong.sedang {
            color: #9b7348;
        }

        .kekuatan strong.kuat {
            color: #5e4739;
        }

        .check-row {
            display: flex;
            align-items: flex-start;
            gap: 0.55rem;
            font-size: 0.88rem;
            color: #5f584f;
            margin: 0.4rem 0 0.2rem;
        }

        .check-row input[type="checkbox"] {
            width: 1rem;
            height: 1rem;
            margin-top: 0.2rem;
            accent-color: #7a5d4a;
            flex-shrink: 0;
        }

        .check-row label {
            cursor: pointer;
        }

        .check-row a {
            color: #7a5d4a;
        }

        .form-status {
            min-height: 1.2rem;
            font-size: 0.88rem;
            color: #5e4739;
            margin: 0.6rem 0 0.7rem;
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

        .btn-utama:focus-visible {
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
    <?php render_partial('header', ['logoSub' => 'DAFTAR', 'useNavTag' => true]); ?>

    <main class="auth-area">
        <section class="auth-card" aria-labelledby="judulDaftar">
            <h1 id="judulDaftar">Daftar akun</h1>
            <p class="auth-intro">Buat akun untuk menyimpan koleksi dan progres bacamu.</p>

            <form id="formDaftar" method="post" action="daftar.php" novalidate>
                <?= csrf_field() ?>
                <div class="field">
                    <label for="nama">Nama lengkap</label>
                    <input type="text" id="nama" name="nama" autocomplete="name" placeholder="Budi Santoso" value="<?= e($namaValue) ?>"<?= $errors['nama'] !== '' ? ' aria-invalid="true"' : '' ?> aria-describedby="err-nama">
                    <p class="field-error" id="err-nama" aria-live="polite"><?= e($errors['nama']) ?></p>
                </div>

                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" autocomplete="email" placeholder="nama@email.com" value="<?= e($emailValue) ?>"<?= $errors['email'] !== '' ? ' aria-invalid="true"' : '' ?> aria-describedby="err-email">
                    <p class="field-error" id="err-email" aria-live="polite"><?= e($errors['email']) ?></p>
                </div>

                <div class="field">
                    <label for="sandi">Kata sandi</label>
                    <div class="input-wrap">
                        <input type="password" id="sandi" name="sandi" autocomplete="new-password"<?= $errors['sandi'] !== '' ? ' aria-invalid="true"' : '' ?> aria-describedby="err-sandi kekuatan">
                        <button type="button" class="toggle-pass" id="toggleSandi" aria-label="Tampilkan kata sandi" aria-pressed="false">
                            <i class="far fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    <p class="kekuatan" id="kekuatan" aria-live="polite">Kekuatan kata sandi: <strong id="kekuatanNilai">—</strong></p>
                    <p class="field-error" id="err-sandi" aria-live="polite"><?= e($errors['sandi']) ?></p>
                </div>

                <div class="field">
                    <label for="konfirmasi">Konfirmasi kata sandi</label>
                    <input type="password" id="konfirmasi" name="konfirmasi" autocomplete="new-password"<?= $errors['konfirmasi'] !== '' ? ' aria-invalid="true"' : '' ?> aria-describedby="err-konfirmasi">
                    <p class="field-error" id="err-konfirmasi" aria-live="polite"><?= e($errors['konfirmasi']) ?></p>
                </div>

                <div class="check-row">
                    <input type="checkbox" id="setuju" name="setuju" value="1"<?= $setujuChecked ? ' checked' : '' ?><?= $errors['setuju'] !== '' ? ' aria-invalid="true"' : '' ?> aria-describedby="err-setuju">
                    <label for="setuju">Saya setuju dengan syarat &amp; ketentuan</label>
                </div>
                <p class="field-error" id="err-setuju" aria-live="polite"><?= e($errors['setuju']) ?></p>

                <p class="form-status" id="formStatus" role="status" aria-live="polite"><?= e($formError) ?></p>

                <button type="submit" class="btn-utama" id="btnDaftar">Daftar</button>
            </form>

            <p class="auth-tambahan">Sudah punya akun? <a href="masuk.php">Masuk</a></p>
        </section>
    </main>

    <?php render_partial('footer'); ?>
</div>

<script>
    (function () {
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

        function hitungKekuatan(nilai) {
            if (!nilai) return { label: '—', kelas: '' };
            if (nilai.length < 8) return { label: 'Lemah', kelas: 'lemah' };
            var skor = 0;
            if (/[a-z]/.test(nilai) && /[A-Z]/.test(nilai)) skor++;
            if (/\d/.test(nilai)) skor++;
            if (/[^a-zA-Z0-9]/.test(nilai)) skor++;
            if (nilai.length >= 12) skor++;
            if (skor >= 3) return { label: 'Kuat', kelas: 'kuat' };
            if (skor >= 2) return { label: 'Sedang', kelas: 'sedang' };
            return { label: 'Lemah', kelas: 'lemah' };
        }

        var form = document.getElementById('formDaftar');
        var namaInput = document.getElementById('nama');
        var emailInput = document.getElementById('email');
        var sandiInput = document.getElementById('sandi');
        var konfirmasiInput = document.getElementById('konfirmasi');
        var setujuInput = document.getElementById('setuju');

        var daftarIsian = [
            [namaInput, 'err-nama'],
            [emailInput, 'err-email'],
            [sandiInput, 'err-sandi'],
            [konfirmasiInput, 'err-konfirmasi'],
            [setujuInput, 'err-setuju']
        ];

        daftarIsian.forEach(function (pasangan) {
            pasangan[0].addEventListener('input', function () {
                if (document.getElementById(pasangan[1]).textContent) {
                    tampilkanGalat(pasangan[0].id, pasangan[1], '');
                }
            });
        });

        function perbaruiKekuatan() {
            var hasil = hitungKekuatan(sandiInput.value);
            var nilaiEl = document.getElementById('kekuatanNilai');
            nilaiEl.textContent = hasil.label;
            nilaiEl.className = hasil.kelas;
        }
        sandiInput.addEventListener('input', perbaruiKekuatan);
        perbaruiKekuatan();

        document.getElementById('toggleSandi').addEventListener('click', function () {
            var sedangTampil = sandiInput.type === 'password';
            sandiInput.type = sedangTampil ? 'text' : 'password';
            this.setAttribute('aria-pressed', sedangTampil ? 'true' : 'false');
            this.setAttribute('aria-label', sedangTampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            this.querySelector('i').className = sedangTampil ? 'far fa-eye-slash' : 'far fa-eye';
        });

        form.addEventListener('submit', function (e) {
            var nama = namaInput.value.trim();
            var email = emailInput.value.trim();
            var sandi = sandiInput.value;
            var konfirmasi = konfirmasiInput.value;

            var hasil = [
                tampilkanGalat('nama', 'err-nama', nama ? '' : 'Nama lengkap wajib diisi.'),
                tampilkanGalat('email', 'err-email', !email
                    ? 'Email wajib diisi.'
                    : (validEmail(email) ? '' : 'Format email belum benar, contoh: nama@email.com.')),
                tampilkanGalat('sandi', 'err-sandi', !sandi
                    ? 'Kata sandi wajib diisi.'
                    : (sandi.length >= 8 ? '' : 'Kata sandi minimal 8 karakter.')),
                tampilkanGalat('konfirmasi', 'err-konfirmasi', !konfirmasi
                    ? 'Konfirmasi kata sandi wajib diisi.'
                    : (konfirmasi === sandi ? '' : 'Konfirmasi kata sandi tidak sama.')),
                tampilkanGalat('setuju', 'err-setuju', setujuInput.checked
                    ? '' : 'Kamu harus menyetujui syarat & ketentuan.')
            ];

            var urutan = ['nama', 'email', 'sandi', 'konfirmasi', 'setuju'];
            for (var i = 0; i < hasil.length; i++) {
                if (!hasil[i]) {
                    e.preventDefault();
                    document.getElementById(urutan[i]).focus();
                    return;
                }
            }
        });
    })();
</script>
</body>
</html>
