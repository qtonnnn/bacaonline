# AryaBook (Branch `dinamis`)

Situs baca buku online berbahasa Indonesia dengan tampilan bernuansa kertas dan tipografi serif.

## Stack

- **Backend:** PHP native (`include`/`require`, sesi PHP, `password_hash()`/`password_verify()`, token CSRF, *prepared statement* PDO)
- **Database:** MySQL / MariaDB (`InnoDB`, `utf8mb4`)
- **Frontend:** HTML5, CSS, dan JavaScript vanilla (tanpa framework, bundler, atau package manager)
- **Hosting target:** InfinityFree

## Status fitur

- **Autentikasi & otorisasi:** `masuk.php`, `daftar.php`, `keluar.php`, `admin/masuk.php`, `admin/keluar.php`, serta guard `require_admin()` di seluruh halaman `admin/`.
- **Panel admin & upload sampul:** `admin/index.php` (ringkasan), `admin/buku.php` (pencarian/filter/hapus), `admin/buku-form.php` (tambah/ubah buku, genre, bab, tema/gambar sampul). Berkas sampul disimpan di `uploads/covers/` dengan validasi MIME & ukuran ≤ 2 MB.
- **Katalog publik:** `index.php`, `jelajah.php`, dan `buku.php` membaca buku berstatus `terbit` langsung dari MySQL.
- **Reader, koleksi & progres:** `reader.php` memuat isi bab asli dari tabel `chapters` dengan pengecekan akses `anggota` di server; `koleksi.php`, `api/koleksi.php`, dan `api/reader-state.php` menyimpan koleksi, status baca, posisi scroll, tema, huruf, ukuran huruf, dan bookmark ke MySQL.
- **Keanggotaan:** `bisnis.php` menyediakan 2 paket (*Gratis* dan *Anggota Bulanan*). Pembayaran daring belum terintegrasi; tombol aktivasi saat ini bersifat simulasi/uji coba.
- **Ditunda:** verifikasi email dan reset kata sandi (*"Lupa kata sandi?"* masih placeholder).

## Menjalankan secara lokal (LAMPP)

1. Nyalakan Apache dan MySQL di LAMPP.
2. Buat database `aryabook`, lalu impor:
   - `database/schema.sql` (7 tabel inti)
   - `database/seed.sql` (8 genre awal + akun admin default `admin@aryabook.local` / `admin123`)
   - *(Opsional, lokal saja)* `database/seed-sample-books.sql` (3 buku fiktif bertanda `[Contoh]` + 5 bab)
3. Pastikan konfigurasi database lokal ada di `app/config/local.php` (berkas ini di-ignore oleh Git) atau lewat variabel lingkungan `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`.
4. Buka di browser:
   - Situs publik: `http://localhost/bacaonline/`
   - Panel admin: `http://localhost/bacaonline/admin/masuk.php`
5. Segera ganti kata sandi admin default setelah login pertama.

## Struktur ringkas

- Halaman publik (`.php`) dan `404.php` berada di root.
- `app/`: `bootstrap.php`, `config/` (`app.php`, `local.php` opsional), `core/` (`auth.php`, `books.php`, `database.php`, `helpers.php`, `reader.php`, `security.php`, `upload.php`, `view.php`, `schema.log`), dan `partials/`.
- `api/`: endpoint JSON `POST` + CSRF (`koleksi.php`, `reader-state.php`).
- `admin/`: panel pengelolaan buku yang dilindungi `require_admin()`.
- `database/`: `schema.sql`, `seed.sql`, dan `seed-sample-books.sql`.
- `uploads/covers/`: lokasi unggahan sampul buku (eksekusi PHP dimatikan lewat `.htaccess`).
- `tests/`: uji regresi berbasis Node.js (`book-availability.test.js`, `reader-progress.test.js`, `reader-preferences.test.js`).

## Catatan deploy InfinityFree

- Ganti domain placeholder `https://aryabook.example` pada `sitemap.xml` dan `robots.txt`.
- `.htaccess` sudah mengatur `ErrorDocument 404 /404.php` dan memblokir akses HTTP langsung ke `app/`, `database/`, serta `tests/`.
- Isi kredensial database produksi lewat variabel lingkungan atau `app/config/local.php` di server.
- Jangan mengunggah `AGENTS.md`, `README.md`, `database/seed-sample-books.sql`, atau folder `tests/` ke hosting publik.

## Panduan kerja

Baca [AGENTS.md](./AGENTS.md) untuk konvensi desain, aturan keamanan, dan panduan pengembangan proyek.
