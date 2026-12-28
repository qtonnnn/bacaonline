<?php
declare(strict_types=1);

/**
 * Repository koleksi pengguna, progres baca, bab buku, dan preferensi reader.
 * Menggunakan prepared statement PDO MySQL.
 */

const VALID_COLLECTION_STATUSES = ['ingin', 'sedang', 'selesai'];
const VALID_READER_THEMES = ['light', 'sepia', 'dark'];
const VALID_READER_FONTS = ['serif', 'sans'];

/**
 * Mencari ID buku terbit berdasarkan slug.
 */
function find_published_book_by_slug(string $slug): ?array
{
    $cleanSlug = trim($slug);
    if ($cleanSlug === '') {
        return null;
    }

    $stmt = db()->prepare(
        "SELECT b.id, b.title, b.slug, b.author, b.akses, b.status,
                b.cover_mode, b.cover_class, b.cover_icon, b.cover_image_path,
                g.name AS genre_name
         FROM books b
         LEFT JOIN genres g ON g.id = b.genre_id
         WHERE b.slug = :slug AND b.status = 'terbit'
         LIMIT 1"
    );
    $stmt->execute([':slug' => $cleanSlug]);
    $row = $stmt->fetch();
    return is_array($row) ? $row : null;
}

/**
 * Mengecek apakah pengguna berhak membaca buku dengan akses tertentu.
 */
function user_can_read_book(array $book, ?array $user): bool
{
    if (($book['akses'] ?? 'gratis') !== 'anggota') {
        return true;
    }
    if ($user === null) {
        return false;
    }
    if (($user['role'] ?? '') === 'admin') {
        return true;
    }
    if (($user['membership_status'] ?? 'gratis') !== 'anggota') {
        return false;
    }

    $expiresAt = $user['membership_expires_at'] ?? null;
    if (is_string($expiresAt) && $expiresAt !== '') {
        $expiryTs = strtotime($expiresAt);
        if ($expiryTs !== false && $expiryTs < time()) {
            return false;
        }
    }

    return true;
}

/**
 * Mengambil seluruh daftar koleksi milik pengguna.
 */
function fetch_user_collections(int $userId, string $statusFilter = ''): array
{
    $sql = "SELECT c.id AS collection_id, c.status AS collection_status, c.progress, c.updated_at AS collection_updated_at,
                   b.id AS book_id, b.title, b.slug, b.author, b.year, b.pages, b.rating,
                   b.synopsis, b.quote, b.quote_type,
                   b.cover_mode, b.cover_class, b.cover_icon, b.cover_image_path, b.akses,
                   g.name AS genre_name,
                   (SELECT COUNT(*) FROM chapters ch WHERE ch.book_id = b.id AND TRIM(ch.content) <> '') AS chapter_count
            FROM collections c
            INNER JOIN books b ON b.id = c.book_id
            LEFT JOIN genres g ON g.id = b.genre_id
            WHERE c.user_id = :user_id AND b.status = 'terbit'";

    $params = [':user_id' => $userId];
    if (in_array($statusFilter, VALID_COLLECTION_STATUSES, true)) {
        $sql .= ' AND c.status = :status';
        $params[':status'] = $statusFilter;
    }

    $sql .= ' ORDER BY c.updated_at DESC, c.id DESC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    return is_array($rows) ? $rows : [];
}

/**
 * Menambahkan atau memperbarui status/progres buku di koleksi pengguna.
 */
function upsert_collection_item(int $userId, int $bookId, string $status = 'ingin', ?int $progress = null): void
{
    $safeStatus = in_array($status, VALID_COLLECTION_STATUSES, true) ? $status : 'ingin';

    if ($progress === null) {
        $stmt = db()->prepare(
            'INSERT INTO collections (user_id, book_id, status, progress)
             VALUES (:user_id, :book_id, :status, 0)
             ON DUPLICATE KEY UPDATE status = VALUES(status)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':book_id' => $bookId,
            ':status' => $safeStatus,
        ]);
        return;
    }

    $clampedProgress = max(0, min(100, $progress));
    $stmt = db()->prepare(
        'INSERT INTO collections (user_id, book_id, status, progress)
         VALUES (:user_id, :book_id, :status, :progress)
         ON DUPLICATE KEY UPDATE status = VALUES(status), progress = VALUES(progress)'
    );
    $stmt->execute([
        ':user_id' => $userId,
        ':book_id' => $bookId,
        ':status' => $safeStatus,
        ':progress' => $clampedProgress,
    ]);
}

/**
 * Menghapus buku dari koleksi pengguna.
 */
function remove_collection_item(int $userId, int $bookId): void
{
    $stmt = db()->prepare('DELETE FROM collections WHERE user_id = :user_id AND book_id = :book_id');
    $stmt->execute([':user_id' => $userId, ':book_id' => $bookId]);
}

/**
 * Mengambil seluruh bab berisi teks untuk sebuah buku terbit.
 */
function fetch_chapters_for_book(int $bookId): array
{
    $stmt = db()->prepare(
        "SELECT id, title, content, sort_order
         FROM chapters
         WHERE book_id = :book_id AND TRIM(content) <> ''
         ORDER BY sort_order ASC, id ASC"
    );
    $stmt->execute([':book_id' => $bookId]);
    $rows = $stmt->fetchAll();
    return is_array($rows) ? $rows : [];
}

/**
 * Mengambil posisi baca terakhir pengguna pada suatu buku.
 */
function fetch_reading_progress(int $userId, int $bookId): ?array
{
    $stmt = db()->prepare(
        'SELECT chapter_id, scroll_y, updated_at
         FROM reading_progress
         WHERE user_id = :user_id AND book_id = :book_id
         LIMIT 1'
    );
    $stmt->execute([':user_id' => $userId, ':book_id' => $bookId]);
    $row = $stmt->fetch();
    return is_array($row) ? $row : null;
}

/**
 * Menyimpan posisi baca terakhir pengguna pada suatu buku.
 */
function save_reading_progress(int $userId, int $bookId, ?int $chapterId, int $scrollY): void
{
    $stmt = db()->prepare(
        'INSERT INTO reading_progress (user_id, book_id, chapter_id, scroll_y)
         VALUES (:user_id, :book_id, :chapter_id, :scroll_y)
         ON DUPLICATE KEY UPDATE chapter_id = VALUES(chapter_id), scroll_y = VALUES(scroll_y)'
    );
    $stmt->execute([
        ':user_id' => $userId,
        ':book_id' => $bookId,
        ':chapter_id' => $chapterId !== null && $chapterId > 0 ? $chapterId : null,
        ':scroll_y' => max(0, $scrollY),
    ]);
}

/**
 * Mengambil preferensi tampilan reader milik pengguna.
 */
function fetch_reader_preferences(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT theme, font, size_px, bookmark
         FROM reader_preferences
         WHERE user_id = :user_id
         LIMIT 1'
    );
    $stmt->execute([':user_id' => $userId]);
    $row = $stmt->fetch();

    if (!is_array($row)) {
        return [
            'theme' => 'light',
            'font' => 'serif',
            'size_px' => 20,
            'bookmark' => false,
        ];
    }

    return [
        'theme' => in_array((string) $row['theme'], VALID_READER_THEMES, true) ? (string) $row['theme'] : 'light',
        'font' => in_array((string) $row['font'], VALID_READER_FONTS, true) ? (string) $row['font'] : 'serif',
        'size_px' => max(16, min(28, (int) $row['size_px'])),
        'bookmark' => (bool) $row['bookmark'],
    ];
}

/**
 * Menyimpan preferensi tampilan reader milik pengguna.
 */
function save_reader_preferences(int $userId, string $theme, string $font, int $sizePx, bool $bookmark): void
{
    $safeTheme = in_array($theme, VALID_READER_THEMES, true) ? $theme : 'light';
    $safeFont = in_array($font, VALID_READER_FONTS, true) ? $font : 'serif';
    $safeSize = max(16, min(28, $sizePx));
    if ($safeSize % 2 !== 0) {
        $safeSize += 1;
    }

    $stmt = db()->prepare(
        'INSERT INTO reader_preferences (user_id, theme, font, size_px, bookmark)
         VALUES (:user_id, :theme, :font, :size_px, :bookmark)
         ON DUPLICATE KEY UPDATE
            theme = VALUES(theme),
            font = VALUES(font),
            size_px = VALUES(size_px),
            bookmark = VALUES(bookmark)'
    );
    $stmt->execute([
        ':user_id' => $userId,
        ':theme' => $safeTheme,
        ':font' => $safeFont,
        ':size_px' => min(28, $safeSize),
        ':bookmark' => $bookmark ? 1 : 0,
    ]);
}
