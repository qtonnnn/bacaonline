-- Data contoh opsional AryaBook (JANGAN dijalankan di produksi bila tidak diperlukan).
-- Seluruh judul, penulis, sinopsis, dan bab di bawah ini adalah DATA CONTOH fiktif
-- untuk pengujian tampilan, pencarian, filter, koleksi, reader, dan gate anggota.

INSERT INTO books
    (genre_id, title, slug, author, year, pages, rating, synopsis, quote, quote_type,
     cover_mode, cover_class, cover_icon, status, akses, created_by)
SELECT
    g.id,
    '[Contoh] Catatan Hujan di Beranda',
    'contoh-catatan-hujan-di-beranda',
    'Penulis Contoh AryaBook',
    2026,
    120,
    4.50,
    'Data contoh untuk pengujian katalog publik dan pembaca buku. Kisah fiktif ringan tentang catatan harian yang ditulis saat hujan turun di beranda rumah.',
    'Setiap halaman yang tenang memberi ruang bagi pikiran untuk beristirahat.',
    'Kutipan contoh',
    'tema',
    'cover-1',
    'fas fa-cloud-sun',
    'terbit',
    'gratis',
    u.id
FROM genres g
CROSS JOIN (SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1) u
WHERE g.slug = 'fiksi'
ON DUPLICATE KEY UPDATE status = VALUES(status), akses = VALUES(akses);

INSERT INTO books
    (genre_id, title, slug, author, year, pages, rating, synopsis, quote, quote_type,
     cover_mode, cover_class, cover_icon, status, akses, created_by)
SELECT
    g.id,
    '[Contoh] Lampu Jalanan Tua',
    'contoh-lampu-jalanan-tua',
    'Redaksi Contoh',
    2025,
    96,
    4.20,
    'Data contoh untuk pengujian filter genre Sastra dan penyimpanan koleksi. Kumpulan esai pendek fiktif tentang sudut-sudut kota yang sering terlewat.',
    'Kota menyimpan ceritanya di sela cahaya lampu yang redup.',
    'Kutipan contoh',
    'tema',
    'cover-5',
    'fas fa-feather',
    'terbit',
    'gratis',
    u.id
FROM genres g
CROSS JOIN (SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1) u
WHERE g.slug = 'sastra'
ON DUPLICATE KEY UPDATE status = VALUES(status), akses = VALUES(akses);

INSERT INTO books
    (genre_id, title, slug, author, year, pages, rating, synopsis, quote, quote_type,
     cover_mode, cover_class, cover_icon, status, akses, created_by)
SELECT
    g.id,
    '[Contoh] Kompas di Atas Kabut',
    'contoh-kompas-di-atas-kabut',
    'Penulis Anggota Contoh',
    2026,
    184,
    4.80,
    'Data contoh khusus anggota untuk menguji pembatasan akses (gate membership). Cerita petualangan fiktif tentang peta kuno dan perjalanan melintasi pegunungan.',
    'Arah yang paling penting sering kali baru terlihat setelah kabut menipis.',
    'Kutipan contoh',
    'tema',
    'cover-7',
    'fas fa-compass',
    'terbit',
    'anggota',
    u.id
FROM genres g
CROSS JOIN (SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1) u
WHERE g.slug = 'fantasi'
ON DUPLICATE KEY UPDATE status = VALUES(status), akses = VALUES(akses);

-- Bab untuk [Contoh] Catatan Hujan di Beranda
INSERT INTO chapters (book_id, title, content, sort_order)
SELECT b.id, 'Bab 1: Sore Pertama',
'Hujan turun pelan di atas genteng tanah liat sejak pukul tiga sore. Di beranda depan, secangkir teh hangat mulai kehilangan uapnya sementara halaman pertama buku catatan dibuka.

Ini adalah teks bab contoh untuk menguji tampilan pembaca buku AryaBook, pengaturan tema terang/sepia/gelap, ukuran huruf, serta penyimpanan progres membaca ke database MySQL.', 1
FROM books b
WHERE b.slug = 'contoh-catatan-hujan-di-beranda'
  AND NOT EXISTS (SELECT 1 FROM chapters c WHERE c.book_id = b.id AND c.sort_order = 1);

INSERT INTO chapters (book_id, title, content, sort_order)
SELECT b.id, 'Bab 2: Setelah Reda',
'Menjelang senja, awan tipis bergerak ke timur dan udara terasa lebih sejuk. Lampu beranda menyala dengan warna kuning lembut yang memantul di lantai batu.

Ini adalah bab kedua dari data contoh untuk memastikan navigasi antar bab, daftar isi, dan perhitungan persentase progres seluruh buku bekerja dengan baik.', 2
FROM books b
WHERE b.slug = 'contoh-catatan-hujan-di-beranda'
  AND NOT EXISTS (SELECT 1 FROM chapters c WHERE c.book_id = b.id AND c.sort_order = 2);

-- Bab untuk [Contoh] Lampu Jalanan Tua
INSERT INTO chapters (book_id, title, content, sort_order)
SELECT b.id, 'Bab 1: Sudut Gang Selatan',
'Di ujung gang yang tenang, satu lampu jalanan tua menyala lebih dulu daripada yang lain. Warna cahayanya hangat dan cukup untuk menerangi bangku kayu di bawah pohon rindang.

Paragraf ini merupakan data contoh fiktif untuk pengujian daftar katalog, modal detail buku, dan reader AryaBook.', 1
FROM books b
WHERE b.slug = 'contoh-lampu-jalanan-tua'
  AND NOT EXISTS (SELECT 1 FROM chapters c WHERE c.book_id = b.id AND c.sort_order = 1);

-- Bab untuk [Contoh] Kompas di Atas Kabut (khusus anggota)
INSERT INTO chapters (book_id, title, content, sort_order)
SELECT b.id, 'Bab 1: Peta yang Retak',
'Di dalam kotak kayu kecil, tersimpan sebuah kompas kuningan dan lembaran peta yang mulai menguning di bagian lipatannya. Garis-garis tintanya masih jelas menunjuk ke arah utara.

Bab ini adalah data contoh khusus anggota untuk menguji pembatasan akses pada halaman reader.', 1
FROM books b
WHERE b.slug = 'contoh-kompas-di-atas-kabut'
  AND NOT EXISTS (SELECT 1 FROM chapters c WHERE c.book_id = b.id AND c.sort_order = 1);

INSERT INTO chapters (book_id, title, content, sort_order)
SELECT b.id, 'Bab 2: Lembah Sunyi',
'Kabut pagi turun perlahan di antara deretan cemara. Langkah kaki terdengar samar di atas daun kering yang masih menyimpan embun semalam.

Akhir dari bab contoh untuk memastikan navigasi bab kedua buku anggota berfungsi dengan baik.', 2
FROM books b
WHERE b.slug = 'contoh-kompas-di-atas-kabut'
  AND NOT EXISTS (SELECT 1 FROM chapters c WHERE c.book_id = b.id AND c.sort_order = 2);
