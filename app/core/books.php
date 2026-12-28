<?php
declare(strict_types=1);

/**
 * Repository data buku, genre, dan bab untuk AryaBook (MySQL + PDO prepared statement).
 */

const BOOK_COVER_CLASSES = [
    'cover-1', 'cover-2', 'cover-3', 'cover-4', 'cover-5',
    'cover-6', 'cover-7', 'cover-8', 'cover-9',
];

const BOOK_COVER_ICONS = [
    'fas fa-feather', 'fas fa-tree', 'fas fa-mountain', 'fas fa-crown',
    'fas fa-cloud-sun', 'fas fa-compass', 'fas fa-water', 'fas fa-moon',
    'fas fa-user', 'fas fa-brain', 'fas fa-flask',
];

/**
 * Menyimpan pesan flash sekali-pakai di sesi PHP.
 */
function set_flash(string $key, string $message): void
{
    start_secure_session();
    $_SESSION['_flash'][$key] = $message;
}

/**
 * Mengambil dan menghapus pesan flash sekali-pakai dari sesi PHP.
 */
function pull_flash(string $key): ?string
{
    start_secure_session();
    $value = $_SESSION['_flash'][$key] ?? null;
    if (isset($_SESSION['_flash'][$key])) {
        unset($_SESSION['_flash'][$key]);
    }
    return is_string($value) && $value !== '' ? $value : null;
}

/**
 * Mengambil semua genre terurut berdasarkan nama.
 *
 * @return array<int, array{id: int, name: string, slug: string}>
 */
function fetch_all_genres(): array
{
    $stmt = db()->query('SELECT id, name, slug FROM genres ORDER BY name ASC');
    $rows = $stmt->fetchAll();
    return is_array($rows) ? $rows : [];
}

/**
 * Mencari genre berdasarkan ID atau nama; bila belum ada dan nama valid, buat genre baru.
 */
function resolve_genre_id(?int $genreId, string $customGenreName): ?int
{
    $cleanCustom = trim($customGenreName);
    if ($cleanCustom !== '') {
        $slug = book_slug($cleanCustom);
        if ($slug === '') {
            throw new InvalidArgumentException('Nama genre baru tidak valid.');
        }

        $pdo = db();
        $find = $pdo->prepare('SELECT id FROM genres WHERE slug = :slug OR LOWER(name) = LOWER(:name) LIMIT 1');
        $find->execute([':slug' => $slug, ':name' => $cleanCustom]);
        $existing = $find->fetchColumn();
        if ($existing !== false) {
            return (int) $existing;
        }

        $insert = $pdo->prepare('INSERT INTO genres (name, slug) VALUES (:name, :slug)');
        $insert->execute([':name' => $cleanCustom, ':slug' => $slug]);
        return (int) $pdo->lastInsertId();
    }

    if ($genreId !== null && $genreId > 0) {
        $check = db()->prepare('SELECT id FROM genres WHERE id = :id LIMIT 1');
        $check->execute([':id' => $genreId]);
        $found = $check->fetchColumn();
        if ($found !== false) {
            return (int) $found;
        }
    }

    return null;
}

/**
 * Mengambil ringkasan jumlah buku dan daftar buku terbaru untuk dasbor admin.
 *
 * @return array{total: int, published: int, draft: int, member: int, recent: array}
 */
function fetch_admin_dashboard_stats(int $recentLimit = 5): array
{
    $pdo = db();
    $counts = $pdo->query(
        "SELECT
            COUNT(*) AS total,
            COALESCE(SUM(status = 'terbit'), 0) AS published,
            COALESCE(SUM(status = 'draf'), 0) AS draft,
            COALESCE(SUM(akses = 'anggota'), 0) AS member
         FROM books"
    )->fetch();

    $recentStmt = $pdo->prepare(
        'SELECT b.id, b.title, b.author, b.status, b.akses, b.updated_at, g.name AS genre_name
         FROM books b
         LEFT JOIN genres g ON g.id = b.genre_id
         ORDER BY b.updated_at DESC, b.id DESC
         LIMIT :lim'
    );
    $recentStmt->bindValue(':lim', $recentLimit, PDO::PARAM_INT);
    $recentStmt->execute();
    $recent = $recentStmt->fetchAll();

    return [
        'total' => (int) ($counts['total'] ?? 0),
        'published' => (int) ($counts['published'] ?? 0),
        'draft' => (int) ($counts['draft'] ?? 0),
        'member' => (int) ($counts['member'] ?? 0),
        'recent' => is_array($recent) ? $recent : [],
    ];
}

/**
 * Mengambil daftar buku untuk halaman admin dengan pencarian dan filter opsional.
 */
function fetch_admin_books(string $search = '', string $genreSlug = '', string $status = ''): array
{
    $conditions = [];
    $params = [];

    $cleanSearch = trim($search);
    if ($cleanSearch !== '') {
        $conditions[] = '(b.title LIKE :q_title OR b.author LIKE :q_author)';
        $params[':q_title'] = '%' . $cleanSearch . '%';
        $params[':q_author'] = '%' . $cleanSearch . '%';
    }

    if ($genreSlug !== '') {
        $conditions[] = 'g.slug = :genre_slug';
        $params[':genre_slug'] = $genreSlug;
    }

    if ($status === 'terbit' || $status === 'draf') {
        $conditions[] = 'b.status = :status';
        $params[':status'] = $status;
    }

    $sql = 'SELECT b.id, b.title, b.slug, b.author, b.status, b.akses,
                   b.cover_mode, b.cover_class, b.cover_icon, b.cover_image_path,
                   b.updated_at, g.name AS genre_name, g.slug AS genre_slug
            FROM books b
            LEFT JOIN genres g ON g.id = b.genre_id';

    if ($conditions !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $sql .= ' ORDER BY b.updated_at DESC, b.id DESC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    return is_array($rows) ? $rows : [];
}

/**
 * Mengambil detail satu buku beserta daftar babnya untuk formulir ubah admin.
 */
function fetch_book_with_chapters(int $bookId): ?array
{
    $stmt = db()->prepare(
        'SELECT b.*, g.name AS genre_name, g.slug AS genre_slug
         FROM books b
         LEFT JOIN genres g ON g.id = b.genre_id
         WHERE b.id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $bookId]);
    $book = $stmt->fetch();
    if (!is_array($book)) {
        return null;
    }

    $chapterStmt = db()->prepare(
        'SELECT id, title, content, sort_order
         FROM chapters
         WHERE book_id = :book_id
         ORDER BY sort_order ASC, id ASC'
    );
    $chapterStmt->execute([':book_id' => $bookId]);
    $chapters = $chapterStmt->fetchAll();
    $book['chapters'] = is_array($chapters) ? $chapters : [];

    return $book;
}

/**
 * Mengecek apakah slug buku sudah dipakai oleh buku lain.
 */
function is_book_slug_taken(string $slug, ?int $excludeBookId = null): bool
{
    if ($excludeBookId !== null && $excludeBookId > 0) {
        $stmt = db()->prepare('SELECT id FROM books WHERE slug = :slug AND id <> :id LIMIT 1');
        $stmt->execute([':slug' => $slug, ':id' => $excludeBookId]);
    } else {
        $stmt = db()->prepare('SELECT id FROM books WHERE slug = :slug LIMIT 1');
        $stmt->execute([':slug' => $slug]);
    }

    return $stmt->fetchColumn() !== false;
}

/**
 * Menyimpan buku baru atau memperbarui buku yang sudah ada beserta daftar bab dalam satu transaksi.
 *
 * @param array<string, mixed> $data
 * @param array<int, array{title: string, content: string}> $chapters
 */
function save_book_with_chapters(array $data, array $chapters, ?int $bookId = null): int
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        if ($bookId !== null && $bookId > 0) {
            $stmt = $pdo->prepare(
                'UPDATE books
                 SET genre_id = :genre_id,
                     title = :title,
                     slug = :slug,
                     author = :author,
                     year = :year,
                     pages = :pages,
                     synopsis = :synopsis,
                     quote = :quote,
                     cover_mode = :cover_mode,
                     cover_class = :cover_class,
                     cover_icon = :cover_icon,
                     cover_image_path = :cover_image_path,
                     status = :status,
                     akses = :akses
                 WHERE id = :id'
            );
            $stmt->execute([
                ':genre_id' => $data['genre_id'],
                ':title' => $data['title'],
                ':slug' => $data['slug'],
                ':author' => $data['author'],
                ':year' => $data['year'],
                ':pages' => $data['pages'],
                ':synopsis' => $data['synopsis'],
                ':quote' => $data['quote'],
                ':cover_mode' => $data['cover_mode'],
                ':cover_class' => $data['cover_class'],
                ':cover_icon' => $data['cover_icon'],
                ':cover_image_path' => $data['cover_image_path'],
                ':status' => $data['status'],
                ':akses' => $data['akses'],
                ':id' => $bookId,
            ]);
            $savedId = $bookId;

            $deleteChapters = $pdo->prepare('DELETE FROM chapters WHERE book_id = :book_id');
            $deleteChapters->execute([':book_id' => $savedId]);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO books
                    (genre_id, title, slug, author, year, pages, synopsis, quote,
                     cover_mode, cover_class, cover_icon, cover_image_path, status, akses, created_by)
                 VALUES
                    (:genre_id, :title, :slug, :author, :year, :pages, :synopsis, :quote,
                     :cover_mode, :cover_class, :cover_icon, :cover_image_path, :status, :akses, :created_by)'
            );
            $stmt->execute([
                ':genre_id' => $data['genre_id'],
                ':title' => $data['title'],
                ':slug' => $data['slug'],
                ':author' => $data['author'],
                ':year' => $data['year'],
                ':pages' => $data['pages'],
                ':synopsis' => $data['synopsis'],
                ':quote' => $data['quote'],
                ':cover_mode' => $data['cover_mode'],
                ':cover_class' => $data['cover_class'],
                ':cover_icon' => $data['cover_icon'],
                ':cover_image_path' => $data['cover_image_path'],
                ':status' => $data['status'],
                ':akses' => $data['akses'],
                ':created_by' => $data['created_by'],
            ]);
            $savedId = (int) $pdo->lastInsertId();
        }

        if ($chapters !== []) {
            $insertChapter = $pdo->prepare(
                'INSERT INTO chapters (book_id, title, content, sort_order)
                 VALUES (:book_id, :title, :content, :sort_order)'
            );
            foreach ($chapters as $index => $chapter) {
                $insertChapter->execute([
                    ':book_id' => $savedId,
                    ':title' => $chapter['title'],
                    ':content' => $chapter['content'],
                    ':sort_order' => $index + 1,
                ]);
            }
        }

        $pdo->commit();
        return $savedId;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

/**
 * Menghapus buku berdasarkan ID dan mengembalikan path gambar sampul lama (jika ada).
 */
function delete_book_by_id(int $bookId): ?string
{
    $pdo = db();
    $find = $pdo->prepare('SELECT cover_image_path FROM books WHERE id = :id LIMIT 1');
    $find->execute([':id' => $bookId]);
    $row = $find->fetch();
    if (!is_array($row)) {
        return null;
    }

    $delete = $pdo->prepare('DELETE FROM books WHERE id = :id');
    $delete->execute([':id' => $bookId]);

    $coverPath = $row['cover_image_path'] ?? null;
    return is_string($coverPath) && $coverPath !== '' ? $coverPath : null;
}

/**
 * Mengambil daftar buku berstatus 'terbit' untuk halaman publik beserta jumlah bab.
 */
function fetch_published_books(int $limit = 0): array
{
    $sql = "SELECT b.id, b.title, b.slug, b.author, b.year, b.pages, b.rating,
                   b.synopsis, b.quote, b.quote_type,
                   b.cover_mode, b.cover_class, b.cover_icon, b.cover_image_path,
                   b.akses, b.updated_at,
                   g.name AS genre_name, g.slug AS genre_slug,
                   (SELECT COUNT(*) FROM chapters c WHERE c.book_id = b.id AND TRIM(c.content) <> '') AS chapter_count
            FROM books b
            LEFT JOIN genres g ON g.id = b.genre_id
            WHERE b.status = 'terbit'
            ORDER BY b.updated_at DESC, b.id DESC";

    if ($limit > 0) {
        $sql .= ' LIMIT :lim';
        $stmt = db()->prepare($sql);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
    } else {
        $stmt = db()->query($sql);
    }

    $rows = $stmt->fetchAll();
    return is_array($rows) ? $rows : [];
}

/**
 * Mengonversi baris buku MySQL ke format objek yang dipakai skrip detail publik (buku.php).
 */
function format_public_book_for_js(array $row): array
{
    $chapterCount = (int) ($row['chapter_count'] ?? 0);
    return [
        'id' => (string) ($row['slug'] ?? ''),
        'dbId' => (int) ($row['id'] ?? 0),
        'title' => (string) ($row['title'] ?? ''),
        'author' => (string) ($row['author'] ?? ''),
        'year' => $row['year'] !== null ? (string) $row['year'] : '',
        'rating' => number_format((float) ($row['rating'] ?? 0), 1, '.', ''),
        'genre' => (string) ($row['genre_name'] ?? ''),
        'genreSlug' => (string) ($row['genre_slug'] ?? ''),
        'pages' => $row['pages'] !== null ? (string) $row['pages'] : '',
        'synopsis' => (string) ($row['synopsis'] ?? ''),
        'quote' => (string) ($row['quote'] ?? ''),
        'quoteType' => (string) ($row['quote_type'] ?? ''),
        'coverMode' => (string) ($row['cover_mode'] ?? 'tema'),
        'coverClass' => in_array((string) ($row['cover_class'] ?? ''), BOOK_COVER_CLASSES, true)
            ? (string) $row['cover_class']
            : 'cover-1',
        'icon' => in_array((string) ($row['cover_icon'] ?? ''), BOOK_COVER_ICONS, true)
            ? (string) $row['cover_icon']
            : 'fas fa-feather',
        'coverImagePath' => (string) ($row['cover_image_path'] ?? ''),
        'akses' => (string) ($row['akses'] ?? 'gratis'),
        'hasChapters' => $chapterCount > 0,
        'chapterCount' => $chapterCount,
    ];
}
