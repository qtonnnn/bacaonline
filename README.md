# AryaBook (Branch `dinamis`)

Situs baca buku online berbahasa Indonesia dengan tampilan bernuansa kertas dan tipografi serif.

## Status branch `dinamis`

Branch ini digunakan untuk mengubah **AryaBook** dari prototipe front-end statis (di branch `main`) menjadi **situs web dinamis** dengan **PHP native** dan **MySQL**, sesuai arahan pada [AGENTS.md](./AGENTS.md). Target deploy adalah **InfinityFree**.

Saat ini kode masih berawal dari prototipe statis (HTML, CSS, dan JavaScript vanilla dengan simulasi `localStorage`) dan akan dimigrasikan secara bertahap tanpa menambah framework, bundler, atau package manager.

## Stack target

- **Backend:** PHP native (`include`/`require`, sesi PHP, `password_hash()`, token CSRF, *prepared statement*)
- **Database:** MySQL
- **Frontend:** HTML5, CSS, dan JavaScript vanilla
- **Hosting target:** InfinityFree

## Tahap migrasi

Sesuai bagian *Arah pengembangan* di [AGENTS.md](./AGENTS.md):

1. **Gabungkan duplikasi** — pindahkan header, nav, footer, CSS, dan JS bersama ke berkas terpisah lalu muat dengan `include`/`require` PHP; ubah halaman `.html` menjadi `.php`.
2. **Data ke server** — pindahkan array `BOOKS`, atribut `data-*`, dan salinan buku admin (`pp_admin_books`) ke database MySQL; render di server (`buku.php?id=...`) menggunakan `htmlspecialchars()` dan *prepared statement*.
3. **Akun sungguhan** — ganti seluruh simulasi `localStorage` (`pp_session`, `pp_admin`) dengan sesi PHP dan tabel pengguna (`password_hash()`/`password_verify()`), pemeriksaan peran admin di server, token CSRF pada setiap formulir, serta validasi ulang berkas unggahan sampul.
4. **Koleksi & preferensi** — pindahkan `pustakaPurnamaKoleksi`, `pustakaPurnamaReaderProgress`, `pustakaPurnamaReaderPreferences`, dan `pustakaPurnamaReaderBookmark` ke tabel per pengguna.

## Menjalankan secara lokal

Selama halaman masih berupa prototipe statis, jalankan dari folder proyek:

```sh
python3 -m http.server 8000
```

Atau gunakan server bawaan PHP saat berkas `.php` mulai tersedia:

```sh
php -S localhost:8000
```

Lalu buka `http://localhost:8000`.

## Struktur ringkas

- Halaman publik dan `404.html` berada di root.
- `style.css` dan `app.js` dipakai bersama oleh halaman publik.
- `reader.html` memuat `app.js` dengan gaya inline; `admin/` berisi halaman admin dengan CSS dan JavaScript inline.
- `tests/` berisi uji regresi berbasis Node.js (`reader-progress.test.js` dan `reader-preferences.test.js`).

## Catatan deploy InfinityFree

- Ganti domain placeholder pada `sitemap.xml` dan `robots.txt`.
- Atur `ErrorDocument 404 /404.html` melalui `.htaccess`.
- Jangan unggah `AGENTS.md`, `README.md`, atau folder `tests/` ke hosting publik.

## Panduan kerja

Baca [AGENTS.md](./AGENTS.md) sebelum mengubah proyek. Dokumen tersebut memuat struktur lengkap, konvensi desain, aturan keamanan, dan rincian migrasi ke PHP native.
