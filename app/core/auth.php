<?php
declare(strict_types=1);

/**
 * Modul autentikasi dan otorisasi berbasis sesi PHP untuk AryaBook.
 * Menggunakan prepared statement dan password_hash()/password_verify().
 */

/**
 * Mengembalikan data pengguna yang sedang masuk dari sesi PHP, atau null bila belum masuk.
 * Tidak memanggil db() agar tetap aman di halaman yang belum memerlukan koneksi database.
 */
function current_user(): ?array
{
    start_secure_session();
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user) || !isset($user['id'], $user['name'], $user['email'], $user['role'])) {
        return null;
    }

    return $user;
}

/**
 * Mengecek apakah pengguna saat ini sudah masuk.
 */
function is_logged_in(): bool
{
    return current_user() !== null;
}

/**
 * Mengecek apakah pengguna saat ini memiliki peran admin.
 */
function is_admin(): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

/**
 * Menyimpan identitas ringkas pengguna ke sesi PHP setelah login/daftar berhasil.
 * Kata sandi maupun password_hash tidak pernah disimpan di sesi.
 */
function login_user(array $user): void
{
    start_secure_session();
    // Regenerasi ID sesi untuk mencegah session fixation.
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'name' => (string) $user['name'],
        'email' => (string) $user['email'],
        'role' => (string) ($user['role'] ?? 'user'),
        'membership_status' => (string) ($user['membership_status'] ?? 'gratis'),
        'membership_plan' => $user['membership_plan'] ?? null,
        'membership_expires_at' => $user['membership_expires_at'] ?? null,
    ];
}

/**
 * Menghapus sesi pengguna beserta cookie sesinya.
 */
function logout_user(): void
{
    start_secure_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $params['path'] ?: '/',
                'domain' => $params['domain'] ?: '',
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]
        );
    }

    session_destroy();
}

/**
 * Memverifikasi kredensial email dan kata sandi ke tabel users.
 *
 * @return array{ok: bool, error: ?string, user: ?array}
 */
function attempt_login(string $email, string $password): array
{
    $normalizedEmail = strtolower(trim($email));

    try {
        $stmt = db()->prepare(
            'SELECT id, name, email, password_hash, role, membership_status, membership_plan, membership_expires_at
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => $normalizedEmail]);
        $row = $stmt->fetch();
    } catch (Throwable $error) {
        return [
            'ok' => false,
            'error' => 'Koneksi database belum siap. Pastikan konfigurasi DB_NAME, DB_USER, dan DB_PASS sudah diisi.',
            'user' => null,
        ];
    }

    if (!is_array($row) || !password_verify($password, (string) ($row['password_hash'] ?? ''))) {
        return [
            'ok' => false,
            'error' => 'Email atau kata sandi tidak sesuai.',
            'user' => null,
        ];
    }

    unset($row['password_hash']);
    return [
        'ok' => true,
        'error' => null,
        'user' => $row,
    ];
}

/**
 * Mendaftarkan pengguna baru dengan peran 'user' dan status keanggotaan 'gratis'.
 *
 * @return array{ok: bool, error: ?string, user: ?array}
 */
function register_user(string $name, string $email, string $password): array
{
    $cleanName = trim($name);
    $normalizedEmail = strtolower(trim($email));

    try {
        $pdo = db();
        $check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $check->execute([':email' => $normalizedEmail]);
        if ($check->fetch()) {
            return [
                'ok' => false,
                'error' => 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.',
                'user' => null,
            ];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $insert = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role, membership_status)
             VALUES (:name, :email, :password_hash, :role, :membership_status)'
        );
        $insert->execute([
            ':name' => $cleanName,
            ':email' => $normalizedEmail,
            ':password_hash' => $hash,
            ':role' => 'user',
            ':membership_status' => 'gratis',
        ]);

        $newUser = [
            'id' => (int) $pdo->lastInsertId(),
            'name' => $cleanName,
            'email' => $normalizedEmail,
            'role' => 'user',
            'membership_status' => 'gratis',
            'membership_plan' => null,
            'membership_expires_at' => null,
        ];
    } catch (Throwable $error) {
        return [
            'ok' => false,
            'error' => 'Pendaftaran gagal karena database belum siap. Pastikan konfigurasi database sudah diisi.',
            'user' => null,
        ];
    }

    return [
        'ok' => true,
        'error' => null,
        'user' => $newUser,
    ];
}

/**
 * Wajibkan pengguna sudah masuk. Bila belum, alihkan ke halaman masuk.
 */
function require_login(string $loginUrl = 'masuk.php'): array
{
    $user = current_user();
    if ($user !== null) {
        return $user;
    }

    $currentScript = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
    $next = $currentScript . ($query !== '' ? '?' . $query : '');
    $safeNext = safe_redirect_target($next, 'koleksi.php');

    redirect_to($loginUrl . '?next=' . rawurlencode($safeNext));
}

/**
 * Wajibkan pengguna memiliki peran admin. Bila belum masuk atau bukan admin, alihkan ke login admin.
 */
function require_admin(string $loginUrl = 'masuk.php'): array
{
    $user = current_user();
    if ($user !== null && ($user['role'] ?? '') === 'admin') {
        return $user;
    }

    redirect_to($loginUrl);
}

/**
 * Memperbarui data sesi pengguna aktif dari tabel users (mis. setelah ubah status keanggotaan).
 */
function refresh_user_session(int $userId): void
{
    $stmt = db()->prepare(
        'SELECT id, name, email, role, membership_status, membership_plan, membership_expires_at
         FROM users
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $userId]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        return;
    }

    start_secure_session();
    $_SESSION['user'] = [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'email' => (string) $row['email'],
        'role' => (string) ($row['role'] ?? 'user'),
        'membership_status' => (string) ($row['membership_status'] ?? 'gratis'),
        'membership_plan' => $row['membership_plan'] ?? null,
        'membership_expires_at' => $row['membership_expires_at'] ?? null,
    ];
}

/**
 * Mengubah status keanggotaan pengguna pada tabel users.
 */
function update_user_membership(int $userId, string $status, ?string $plan = null, ?string $expiresAt = null): bool
{
    $safeStatus = $status === 'anggota' ? 'anggota' : 'gratis';
    $allowedPlans = ['bulanan', 'per_buku', 'seikhlasnya'];
    $safePlan = ($safeStatus === 'anggota' && $plan !== null && in_array($plan, $allowedPlans, true)) ? $plan : null;
    $safeExpires = ($safeStatus === 'anggota' && $expiresAt !== null && trim($expiresAt) !== '') ? trim($expiresAt) : null;

    $stmt = db()->prepare(
        'UPDATE users
         SET membership_status = :status,
             membership_plan = :plan,
             membership_expires_at = :expires_at
         WHERE id = :id'
    );
    return $stmt->execute([
        ':status' => $safeStatus,
        ':plan' => $safePlan,
        ':expires_at' => $safeExpires,
        ':id' => $userId,
    ]);
}
