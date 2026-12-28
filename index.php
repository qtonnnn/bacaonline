<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

$homeGenres = [];
$recommendedBooks = [];
try {
    $homeGenres = array_slice(fetch_all_genres(), 0, 6);
    $recommendedBooks = fetch_published_books(6);
} catch (Throwable $error) {
    // Tetap tampilkan beranda tanpa fatal error jika database belum dikonfigurasi.
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php render_partial('head', array (
  'title' => 'AryaBook · Baca Online Elegan',
  'description' => 'AryaBook · Baca buku online berbahasa Indonesia dengan tampilan tenang dan elegan.',
)); ?>
    <style>
        /* === HERO / SAMBUTAN === */
        .hero-welcome {
            margin-bottom: 3.5rem;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: flex-end;
        }

        .greeting h1 {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 500;
            font-size: 3.5rem;
            color: #1f1e1c;
            line-height: 1.2;
            margin-bottom: 0.5rem;
        }

        .greeting .accent-line {
            width: 70px;
            height: 2px;
            background: #b7a089;
            margin: 0.8rem 0 1.2rem 0;
        }

        .greeting p {
            font-size: 1.2rem;
            font-weight: 300;
            color: #5b554b;
            max-width: 500px;
        }

        .search-compact {
            display: flex;
            align-items: center;
            background: white;
            border-radius: 40px;
            padding: 0.2rem 0.2rem 0.2rem 1.8rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
            border: 1px solid #e4dfd7;
        }

        .search-compact i {
            color: #9b8e7e;
            font-size: 1.1rem;
        }

        .search-compact-label {
            color: #5e4739;
            font-size: 0.9rem;
            font-weight: 500;
            white-space: nowrap;
        }

        .search-compact input {
            border: none;
            padding: 0.9rem 1rem;
            font-size: 1rem;
            min-width: 240px;
            background: transparent;
            font-family: 'Inter', sans-serif;
            outline: none;
        }

        .search-compact input:focus {
            outline: 2px solid #7a5d4a;
            outline-offset: 2px;
        }

        .search-compact button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            background: #7a5d4a;
            border: none;
            color: white;
            padding: 0.7rem 1.6rem;
            border-radius: 40px;
            font-weight: 400;
            font-size: 0.95rem;
            cursor: pointer;
            transition: background 0.25s;
            font-family: 'Inter', sans-serif;
            letter-spacing: 0.3px;
        }

        .search-compact button:hover {
            background: #5e4739;
        }

        /* === KATEGORI PILIHAN === */
        .section-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 3rem 0 1.8rem 0;
        }

        .section-label h2 {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 500;
            font-size: 2.2rem;
            color: #2b2a28;
        }

        .section-label a {
            text-decoration: none;
            color: #7a5d4a;
            font-weight: 400;
            font-size: 1rem;
            border-bottom: 1px dotted #b7a089;
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.2rem;
        }

        .category-card {
            display: block;
            background: white;
            padding: 1.5rem 0.8rem;
            text-align: center;
            border-radius: 20px;
            border: 1px solid #ede9e2;
            transition: all 0.25s;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.01);
            color: inherit;
            text-decoration: none;
            cursor: pointer;
        }

        .category-card:hover {
            border-color: #cbbeb0;
            box-shadow: 0 12px 24px -12px rgba(90, 70, 55, 0.08);
            transform: translateY(-3px);
        }

        .category-card:active {
            border-color: #7a5d4a;
            transform: translateY(0);
        }

        .category-card:focus-visible {
            outline: 2px solid #7a5d4a;
            outline-offset: 3px;
        }

        .category-icon {
            font-size: 2.4rem;
            color: #7a5d4a;
            margin-bottom: 1rem;
        }

        .category-card h3 {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 600;
            font-size: 1.6rem;
            margin-bottom: 0.4rem;
            color: #2c2a27;
        }

        .category-card p {
            color: #6e665c;
            font-size: 0.9rem;
            font-weight: 300;
        }

        /* === BUKU PILIHAN (GRID UTAMA) === */
        .book-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem 1.5rem;
        }

        .book-item {
            background: transparent;
            transition: transform 0.2s;
        }

        .book-item:hover {
            transform: translateY(-6px);
        }

        .book-cover {
            aspect-ratio: 2/3;
            background: #e8e2d9;
            border-radius: 12px;
            box-shadow: 0 12px 22px -10px rgba(40, 30, 20, 0.08);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.8rem;
            color: #7a5d4a;
            border: 1px solid #e3dbd1;
            transition: box-shadow 0.3s;
            background-size: cover;
            background-position: center;
            position: relative;
            overflow: hidden;
        }

        /* sentuhan elegan: overlay halus */
        .book-cover::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(145deg, rgba(255,255,255,0.1) 0%, rgba(200,180,160,0.05) 100%);
        }

        .book-info h4 {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 600;
            font-size: 1.5rem;
            margin-bottom: 0.2rem;
            color: #1f1e1c;
        }

        .book-author {
            font-size: 0.9rem;
            color: #756e64;
            margin-bottom: 0.3rem;
            font-weight: 300;
        }

        .book-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem 1.2rem;
            font-size: 0.8rem;
            color: #6b635a;
            margin-top: 0.3rem;
        }

        .book-meta i {
            margin-right: 4px;
            color: #7a5d4a;
            font-size: 0.75rem;
        }

        .rating {
            color: #7a5d4a;
            letter-spacing: 2px;
        }

        /* === FITUR LANJUTAN BACA === */
        .featured-spot {
            margin: 4rem 0 2.5rem;
            display: flex;
            flex-wrap: wrap;
            background: #ffffffec;
            border-radius: 32px;
            border: 1px solid #e7e0d8;
            padding: 2rem 2.5rem;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 8px 18px -6px rgba(70, 50, 35, 0.04);
        }

        .featured-text h3 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.2rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .featured-text p {
            color: #5f564b;
            max-width: 500px;
            font-weight: 300;
        }

        .featured-cta {
            display: flex;
            gap: 1rem;
        }

        .btn-outline {
            background: transparent;
            border: 1px solid #b7a089;
            color: #5e4739;
            padding: 0.8rem 2rem;
            border-radius: 40px;
            font-size: 1rem;
            font-weight: 400;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-outline:hover {
            background: #7a5d4a;
            color: white;
            border-color: #7a5d4a;
        }

        .btn-primary {
            background: #7a5d4a;
            border: 1px solid #7a5d4a;
            color: white;
            padding: 0.8rem 2.2rem;
            border-radius: 40px;
            font-size: 1rem;
            font-weight: 400;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-primary:hover {
            background: #5e4739;
        }

        /* responsif */
        @media (max-width: 900px) {
            .category-grid, .book-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .hero-welcome {
                flex-direction: column;
                align-items: flex-start;
                gap: 2rem;
            }
            .main-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
        }

        @media (max-width: 600px) {
            .category-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .book-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 1.75rem 1rem;
            }
            .greeting h1 {
                font-size: 2.4rem;
            }
            .search-compact {
                width: 100%;
                max-width: 100%;
                padding-left: 1rem;
            }
            .search-compact input {
                min-width: 0;
                flex: 1;
                width: 100%;
                padding: 0.8rem 0.6rem;
            }
            .featured-spot {
                flex-direction: column;
                align-items: flex-start;
                gap: 1.5rem;
                padding: 1.5rem 1.25rem;
            }
            .featured-text {
                min-width: 0;
                max-width: 100%;
                overflow-wrap: anywhere;
            }
            .featured-cta {
                width: 100%;
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>
<div class="wrapper">
    <?php render_partial('header', array (
  'activeNav' => 'index',
  'logoSub' => 'BACA',
  'searchHref' => '#pencarian',
  'searchLabel' => 'Pencarian',
)); ?>

    <!-- hero / selamat datang -->
    <section class="hero-welcome">
        <div class="greeting">
            <h1>Temukan dunia <br>dalam setiap halaman.</h1>
            <div class="accent-line"></div>
            <p>Jelajahi katalog bacaan AryaBook.</p>
        </div>
        <form class="search-compact" action="jelajah.php" method="get" role="search">
            <i class="fas fa-search" aria-hidden="true"></i>
            <label class="search-compact-label" for="pencarian">Cari buku</label>
            <input id="pencarian" name="q" type="search" placeholder="Judul, penulis, atau genre">
            <button type="submit"><i class="fas fa-arrow-right" style="margin-left: 6px;" aria-hidden="true"></i> Cari</button>
        </form>
    </section>

    <!-- kategori pilihan -->
    <div class="section-label">
        <h2>Kategori pilihan</h2>
        <a href="jelajah.php">Lihat semua</a>
    </div>
    <?php if ($homeGenres !== []): ?>
    <div class="category-grid">
        <?php foreach ($homeGenres as $genre): ?>
        <a class="category-card" href="jelajah.php?genre=<?= e(rawurlencode((string) $genre['name'])) ?>" style="text-decoration:none;color:inherit;">
            <i class="fas fa-book-open" aria-hidden="true"></i>
            <span><?= e((string) $genre['name']) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- buku terbaru / rekomendasi -->
    <div class="section-label" style="margin-top: 4rem;">
        <h2>Rekomendasi untukmu</h2>
        <a href="jelajah.php">Jelajahi lainnya <i class="fas fa-arrow-right"></i></a>
    </div>
    <?php if ($recommendedBooks !== []): ?>
    <div class="book-grid">
        <?php foreach ($recommendedBooks as $book):
            $coverClass = in_array((string) ($book['cover_class'] ?? ''), BOOK_COVER_CLASSES, true) ? (string) $book['cover_class'] : 'cover-1';
            $coverIcon = in_array((string) ($book['cover_icon'] ?? ''), BOOK_COVER_ICONS, true) ? (string) $book['cover_icon'] : 'fas fa-feather';
            $coverMode = (string) ($book['cover_mode'] ?? 'tema');
            $coverPath = (string) ($book['cover_image_path'] ?? '');
            $ratingText = number_format((float) ($book['rating'] ?? 0), 1, '.', '');
        ?>
        <article class="book-card">
            <div class="book-cover <?= e($coverClass) ?>"
                 role="button"
                 tabindex="0"
                 aria-label="Lihat detail <?= e((string) $book['title']) ?>"
                 data-id="<?= e((string) $book['slug']) ?>"
                 data-db-id="<?= (int) $book['id'] ?>"
                 data-has-chapters="<?= ((int) ($book['chapter_count'] ?? 0)) > 0 ? 'true' : 'false' ?>"
                 data-title="<?= e((string) $book['title']) ?>"
                 data-author="<?= e((string) $book['author']) ?>"
                 data-year="<?= e((string) ($book['year'] ?? '')) ?>"
                 data-rating="<?= e($ratingText) ?>"
                 data-synopsis="<?= e((string) $book['synopsis']) ?>"
                 data-genre="<?= e((string) ($book['genre_name'] ?? '')) ?>"
                 data-pages="<?= e((string) ($book['pages'] ?? '')) ?>"
                 data-quote="<?= e((string) ($book['quote'] ?? '')) ?>"
                 data-quote-type="<?= e((string) ($book['quote_type'] ?? '')) ?>"
                 data-akses="<?= e((string) ($book['akses'] ?? 'gratis')) ?>">
                <?php if ($coverMode === 'gambar' && $coverPath !== ''): ?>
                    <img src="<?= e($coverPath) ?>" alt="Sampul <?= e((string) $book['title']) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:inherit;">
                <?php else: ?>
                    <i class="<?= e($coverIcon) ?>" aria-hidden="true"></i>
                <?php endif; ?>
            </div>
            <div class="book-info">
                <h4><?= e((string) $book['title']) ?></h4>
                <p><?= e((string) $book['author']) ?></p>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <p style="color:#6f675d;font-size:0.95rem;">Belum ada buku terbit di katalog.</p>
    <?php endif; ?>

    <?php render_partial('footer'); ?>
</div>
<!-- dekorasi halus — tidak perlu js, murni elegan -->
<?php render_partial('book-modal', array (
  'collectionLabel' => 'Ke Koleksi',
  'collectionPressed' => 'false',
)); ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const modal = document.getElementById('bookModal');
  const covers = document.querySelectorAll('.book-cover');
  const detailLink = document.querySelector('.btn-detail');
  const collectionButton = document.querySelector('.btn-collection');
  const collectionFeedback = document.querySelector('.collection-feedback');
  const readButton = document.querySelector('.btn-read');
  const searchInput = document.getElementById('pencarian');
  const {
    isLoggedIn,
    canAccessBook,
    renderLoginPrompt,
    createBookSlug,
    isBookSaved,
    toggleCollection,
    createBookFromCover,
    syncCollectionButton
  } = window.PustakaPurnama;
  const displayValue = value => String(value || '').trim() || 'Belum tersedia';
  let currentBook = null;
  let lastFocusedElement = null;

  collectionButton.addEventListener('click', function() {
    if (!currentBook) return;
    if (!isLoggedIn()) {
      renderLoginPrompt(collectionFeedback, 'Masuk untuk menyimpan buku ke koleksimu.');
      return;
    }
    const isSaved = toggleCollection(currentBook);
    if (isSaved === null) {
      collectionFeedback.textContent = 'Koleksi tidak dapat diperbarui di browser ini.';
      return;
    }
    syncCollectionButton(collectionButton, isSaved);
    collectionFeedback.textContent = isSaved ? 'Buku ditambahkan ke koleksi.' : 'Buku dihapus dari koleksi.';
  });

  function focusSearchFromHash() {
    if (window.location.hash === '#pencarian') searchInput.focus();
  }

  window.addEventListener('hashchange', focusSearchFromHash);
  focusSearchFromHash();

  covers.forEach(cover => {
    cover.style.cursor = 'pointer';
    cover.addEventListener('click', function() {
      const title = this.dataset.title;
      const author = this.dataset.author;
      const year = this.dataset.year;
      const rating = this.dataset.rating;
      const synopsis = this.dataset.synopsis;
      const genre = this.dataset.genre;
      const pages = this.dataset.pages;
      const quote = this.dataset.quote;
      const quoteType = this.dataset.quoteType;
      const iconClass = this.querySelector('i').className;
      currentBook = createBookFromCover(this);
      window.PustakaPurnama.syncReadButton(readButton, currentBook.id, 'Mulai Baca', currentBook);
      const savedState = isBookSaved(currentBook.id);
      
      document.querySelector('.modal-title').textContent = title;
      document.querySelector('.modal-author').textContent = displayValue(author);
      document.querySelector('.modal-year').innerHTML = `<i class="far fa-calendar-alt"></i> ${displayValue(year)}`;
      document.querySelector('.modal-rating').innerHTML = `<span class="rating"><i class="fas fa-star"></i> ${displayValue(rating)}</span>`;
      document.querySelector('.modal-pages').innerHTML = `<i class="fas fa-file-alt"></i> ${pages && pages !== 'Belum tersedia' ? displayValue(pages) + ' halaman' : 'Belum tersedia'}`;
      document.querySelector('.modal-genre').textContent = displayValue(genre);
      document.querySelector('.modal-synopsis').textContent = displayValue(synopsis);
      document.querySelector('.modal-quote-type').textContent = displayValue(quoteType || 'Kutipan');
      document.querySelector('.modal-quote-text').textContent = displayValue(quote);
      document.querySelector('.modal-cover i').className = iconClass;
      syncCollectionButton(collectionButton, savedState === null ? false : savedState);
      collectionFeedback.textContent = savedState === null ? 'Koleksi tidak dapat dibaca di browser ini.' : '';
      if (detailLink) {
        const slug = createBookSlug(title);
        detailLink.href = slug ? 'buku.php?id=' + encodeURIComponent(slug) : 'buku.php';
      }
      
      lastFocusedElement = document.activeElement;
      modal.showModal();
    });
  });
  
  readButton.addEventListener('click', () => {
    if (!currentBook) return;
    if (!canAccessBook(currentBook)) {
      window.PustakaPurnama.openMembershipModal(currentBook);
      return;
    }
    if (!window.PustakaPurnama.hasReadableChapters(currentBook.id)) return;
    window.location.href = 'reader.php?id=' + encodeURIComponent(currentBook.id);
  });

  // Close modal
  const closeBtn = document.querySelector('.modal-close');
  closeBtn.addEventListener('click', () => modal.close());
  modal.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    event.preventDefault();
    modal.close();
  });

  modal.addEventListener('click', (e) => {
    if (e.target === modal) modal.close();
  });

  modal.addEventListener('close', () => {
    if (lastFocusedElement && lastFocusedElement.isConnected) {
      lastFocusedElement.focus();
    }
  });
});
</script>

</body>
</html>
