<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

$catalogBooks = [];
try {
    $catalogBooks = fetch_published_books();
} catch (Throwable $error) {
    // Tetap tampilkan halaman Jelajah bila database belum dikonfigurasi.
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php render_partial('head', array (
  'title' => 'Jelajah · AryaBook',
  'description' => 'Jelajahi katalog buku AryaBook.',
)); ?>
    <style>
        /* === BREADCRUMB / JUDUL HALAMAN === */
        .page-title-section {
            margin-bottom: 2rem;
        }

        .page-title-section h1 {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 500;
            font-size: 3.2rem;
            color: #1f1e1c;
            margin-bottom: 0.3rem;
        }

        .page-desc {
            font-size: 1.1rem;
            color: #5f584f;
            font-weight: 300;
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .catalog-search {
            max-width: 34rem;
            margin-bottom: 1.5rem;
        }

        .catalog-search label {
            display: block;
            margin-bottom: 0.4rem;
            color: #5f584f;
            font-size: 0.9rem;
        }

        .catalog-search-field {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-height: 48px;
            padding: 0 0.9rem;
            border: 1px solid #e4dfd7;
            border-radius: 12px;
            background: #fffefa;
        }

        .catalog-search-field:focus-within {
            border-color: #7a5d4a;
        }

        .catalog-search-field i {
            color: #7a5d4a;
        }

        .catalog-search-field input {
            width: 100%;
            min-width: 0;
            padding: 0.75rem 0;
            border: 0;
            background: transparent;
            color: #2c2c2c;
            font: inherit;
        }

        .catalog-search-field input:focus-visible {
            outline: 2px solid #7a5d4a;
            outline-offset: 3px;
        }

        /* === FILTER BAR — elegan & simple === */
        .filter-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            margin: 2rem 0 2.5rem;
            background: #ffffffd6;
            padding: 0.8rem 1.8rem;
            border-radius: 48px;
            border: 1px solid #e4dfd7;
            box-shadow: 0 4px 10px rgba(0,0,0,0.02);
        }

        .filter-tabs {
            display: flex;
            gap: 1.8rem;
        }

        .filter-tab {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            background: transparent;
            border: none;
            font-family: 'Inter', sans-serif;
            font-size: 1rem;
            font-weight: 400;
            color: #5a5248;
            padding: 0.4rem 0;
            cursor: pointer;
            border-bottom: 2px solid transparent;
            transition: all 0.15s;
        }

        .filter-tab.active {
            color: #7a5d4a;
            border-bottom: 2px solid #7a5d4a;
            font-weight: 500;
        }

        .filter-tab i {
            margin-right: 6px;
            font-size: 0.9rem;
        }

        .sort-area {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #4f4940;
        }

        .filter-options {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .genre-filter-area {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            color: #4f4940;
        }

        .genre-filter-area label {
            font-size: 0.9rem;
            font-weight: 500;
            white-space: nowrap;
        }

        .sort-select {
            min-height: 44px;
            border: none;
            background: transparent;
            font-family: 'Inter', sans-serif;
            padding: 0.4rem 1.8rem 0.4rem 1rem;
            font-size: 0.95rem;
            color: #2c2a27;
            border-radius: 30px;
            border: 1px solid #ddd6cd;
            cursor: pointer;
            outline: none;
        }

        .sort-select:focus {
            outline: 2px solid #7a5d4a;
            outline-offset: 2px;
        }

        /* === GRID JELAJAH (lebih besar, 3 kolom untuk fokus) === */
        .explore-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2.5rem 1.8rem;
            margin-bottom: 3rem;
        }

        .book-card {
            transition: transform 0.25s;
        }

        .book-card:hover {
            transform: translateY(-6px);
        }

        .cover-wrapper {
            aspect-ratio: 3/4;
            border-radius: 16px;
            margin-bottom: 1.2rem;
            box-shadow: 0 18px 28px -14px rgba(50, 40, 30, 0.08);
            border: 1px solid #e2dbd2;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: #7a5d4a;
            position: relative;
            overflow: hidden;
            transition: box-shadow 0.3s;
        }

        .cover-wrapper i {
            opacity: 0.4;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.05));
        }

        .badge-genre {
            position: absolute;
            top: 16px;
            left: 16px;
            background: rgba(255, 250, 240, 0.8);
            backdrop-filter: blur(4px);
            padding: 4px 14px;
            border-radius: 40px;
            font-size: 0.75rem;
            font-weight: 500;
            letter-spacing: 0.4px;
            color: #4f3f33;
            border: 1px solid #e2d7cc;
            box-shadow: 0 2px 6px rgba(0,0,0,0.02);
        }

        .book-title {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 600;
            font-size: 1.8rem;
            margin-bottom: 0.25rem;
            color: #1f1e1c;
            line-height: 1.2;
        }

        .book-author {
            color: #6b6258;
            font-weight: 300;
            margin-bottom: 0.5rem;
        }

        .explore-meta {
            display: flex;
            gap: 1.5rem;
            font-size: 0.85rem;
            color: #7a7166;
            margin: 0.5rem 0 0.8rem;
        }

        .rating-stars {
            color: #7a5d4a;
            letter-spacing: 2px;
        }

        .btn-save {
            background: transparent;
            border: 1px solid #cfc6bb;
            color: #5e4e40;
            padding: 0.5rem 1.5rem;
            border-radius: 30px;
            font-size: 0.9rem;
            font-weight: 400;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-save i {
            font-size: 0.9rem;
        }

        .btn-save:hover {
            background: #7a5d4a;
            border-color: #7a5d4a;
            color: white;
        }

        .card-save-feedback {
            display: block;
            margin-top: 0.35rem;
            color: #5e4739;
            font-size: 0.8rem;
        }

        .card-save-feedback[hidden] {
            display: none;
        }

        /* === BAGIAN "REKOMENDASI EDITOR" (KONSISTEN DENGAN BERANDA) === */
        .section-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 3.5rem 0 1.8rem;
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
            border-bottom: 1px dotted #b7a089;
        }

        .rec-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.8rem;
            margin-bottom: 2.5rem;
        }

        .rec-item {
            background: transparent;
        }

        .rec-cover {
            aspect-ratio: 2/3;
            background: #e0d8ce;
            border-radius: 12px;
            margin-bottom: 0.8rem;
            border: 1px solid #e3dbd1;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #7a5d4a;
            font-size: 2.2rem;
        }

        .rec-title {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 600;
            font-size: 1.3rem;
        }

        .rec-author {
            font-size: 0.8rem;
            color: #736b61;
        }

        /* === LOAD MORE (ELEGAN) === */
        .load-more-wrap {
            text-align: center;
            margin: 1.5rem 0 3rem;
        }

        .btn-load {
            background: transparent;
            border: 1px solid #b7a089;
            color: #5e4739;
            padding: 0.9rem 3rem;
            border-radius: 60px;
            font-size: 1rem;
            font-weight: 400;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-load:hover {
            background: #7a5d4a;
            color: white;
            border-color: #7a5d4a;
        }

        /* responsif */
        @media (max-width: 900px) {
            .explore-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .rec-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .main-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
        }

        @media (max-width: 600px) {
            .explore-grid, .rec-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .catalog-search {
                max-width: 100%;
            }
            .filter-bar {
                flex-direction: column;
                align-items: stretch;
                gap: 1rem;
                padding: 1rem;
                border-radius: 20px;
            }
            .filter-tabs {
                width: 100%;
                min-width: 0;
                flex-wrap: wrap;
                gap: 0.6rem 1.2rem;
            }
            .filter-options {
                width: 100%;
                flex-direction: column;
                align-items: stretch;
                gap: 0.6rem;
            }
            .genre-filter-area,
            .sort-area {
                width: 100%;
            }
            .genre-filter-area .sort-select {
                flex: 1;
                min-width: 0;
            }
            .sort-area .sort-select {
                flex: 1;
                min-width: 0;
            }
        }
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const modal = document.getElementById('bookModal');
  const covers = document.querySelectorAll('.cover-wrapper');
  const detailLink = document.querySelector('.btn-detail');
  const collectionButton = document.querySelector('.btn-collection');
  const collectionFeedback = document.querySelector('.collection-feedback');
  const readButton = document.querySelector('.btn-read');
  const exploreGrid = document.querySelector('.explore-grid');
  const bookCards = Array.from(exploreGrid.querySelectorAll('.book-card'));
  const filterTabs = document.querySelectorAll('.filter-tab');
  const sortSelect = document.getElementById('catalogSortSelect');
  const genreFilter = document.getElementById('genreFilterSelect');
  const searchInput = document.getElementById('catalogSearchInput');
  const activeFilterLabel = document.getElementById('activeFilterLabel');
  const emptyState = document.getElementById('catalogEmptyState');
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

  const catalogGenres = Array.from(new Set(bookCards.map(card => {
    return card.querySelector('.cover-wrapper').dataset.genre.trim();
  })))
    .sort((firstGenre, secondGenre) => firstGenre.localeCompare(secondGenre, 'id', { sensitivity: 'base' }));
  const genreOptions = document.createElement('optgroup');
  genreOptions.label = 'Genre buku';
  catalogGenres.forEach(genre => {
    const option = document.createElement('option');
    option.value = genre.toLocaleLowerCase('id');
    option.textContent = genre;
    genreOptions.appendChild(option);
  });
    genreFilter.append(genreOptions);

  const searchParams = new URLSearchParams(window.location.search);
  const requestedGenre = searchParams.get('genre');
  if (requestedGenre) {
    const normalizedGenre = requestedGenre.trim().toLocaleLowerCase('id');
    if (Array.from(genreFilter.options).some(option => option.value === normalizedGenre)) {
      genreFilter.value = normalizedGenre;
    }
  }
  const requestedQuery = searchParams.get('q');
  if (requestedQuery !== null) searchInput.value = requestedQuery.trim();

  const cardCollectionControls = Array.from(document.querySelectorAll('.btn-save')).map(button => {
    const cover = button.closest('.book-card').querySelector('.cover-wrapper');
    const book = createBookFromCover(cover);
    const savedState = isBookSaved(book.id);
    const feedback = document.createElement('span');
    feedback.className = 'card-save-feedback';
    feedback.setAttribute('role', 'status');
    feedback.setAttribute('aria-live', 'polite');
    feedback.hidden = true;
    button.insertAdjacentElement('afterend', feedback);
    syncCollectionButton(button, savedState === true, ' Simpan ke koleksi', ' Hapus dari koleksi');

    button.addEventListener('click', function() {
      if (!isLoggedIn()) {
        renderLoginPrompt(feedback, 'Masuk untuk menyimpan.');
        return;
      }
      const isSaved = toggleCollection(book);
      if (isSaved === null) {
        feedback.textContent = 'Koleksi tidak dapat diperbarui di browser ini.';
        feedback.hidden = false;
        return;
      }

      syncCollectionControls(book.id, isSaved);
      feedback.textContent = isSaved
        ? 'Buku ditambahkan ke koleksi.'
        : 'Buku dihapus dari koleksi.';
      feedback.hidden = false;
    });

    return { button: button, book: book };
  });

  function syncCollectionControls(bookId, isSaved) {
    if (currentBook && currentBook.id === bookId) syncCollectionButton(collectionButton, isSaved);
    cardCollectionControls.forEach(control => {
      if (control.book.id === bookId) {
        syncCollectionButton(control.button, isSaved, ' Simpan ke koleksi', ' Hapus dari koleksi');
      }
    });
  }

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
    syncCollectionControls(currentBook.id, isSaved);
    collectionFeedback.textContent = isSaved ? 'Buku ditambahkan ke koleksi.' : 'Buku dihapus dari koleksi.';
  });

  function updateCatalog() {
    const activeTab = document.querySelector('.filter-tab.active');
    const activeFilter = activeTab.dataset.filter;
    const selectedGenre = genreFilter.value;
    const searchTerm = searchInput.value.trim().toLocaleLowerCase('id');
    let visibleCount = 0;

    bookCards.forEach(card => {
      const cover = card.querySelector('.cover-wrapper');
      const labels = (cover.dataset.label || '').split(/\s+/);
      const genre = cover.dataset.genre.toLocaleLowerCase('id');
      const badgeGenre = cover.querySelector('.badge-genre').textContent.trim().toLocaleLowerCase('id');
      const searchableText = [cover.dataset.title, cover.dataset.author, cover.dataset.genre]
        .join(' ')
        .toLocaleLowerCase('id');
      const matchesFilter = activeFilter === 'semua' || labels.includes(activeFilter) || genre.includes(activeFilter);
      const matchesGenre = !selectedGenre || genre.includes(selectedGenre) || badgeGenre.includes(selectedGenre);
      const matches = matchesFilter && matchesGenre && searchableText.includes(searchTerm);

      card.hidden = !matches;
      if (matches) visibleCount += 1;
    });

    bookCards.sort((firstCard, secondCard) => {
      const firstCover = firstCard.querySelector('.cover-wrapper');
      const secondCover = secondCard.querySelector('.cover-wrapper');

      if (sortSelect.value === 'judul') {
        return firstCover.dataset.title.localeCompare(secondCover.dataset.title, 'id', { sensitivity: 'base' });
      }

      const sortKey = {
        populer: 'views',
        terbaru: 'year',
        rating: 'rating'
      }[sortSelect.value];
      const order = Number(secondCover.dataset[sortKey]) - Number(firstCover.dataset[sortKey]);

      return order || firstCover.dataset.title.localeCompare(secondCover.dataset.title, 'id', { sensitivity: 'base' });
    });
    bookCards.forEach(card => exploreGrid.appendChild(card));

    const genreLabel = selectedGenre ? genreFilter.selectedOptions[0].textContent : '';
    activeFilterLabel.textContent = [activeTab.textContent.trim(), genreLabel].filter(Boolean).join(' · ');
    emptyState.textContent = bookCards.length === 0
      ? 'Belum ada buku dalam katalog.'
      : selectedGenre
        ? 'Tidak ada buku yang cocok dengan genre ' + genreLabel + '.'
        : 'Tidak ada buku yang cocok dengan pencarian atau filter ini.';
    emptyState.hidden = visibleCount > 0;
  }

  filterTabs.forEach(tab => {
    tab.addEventListener('click', function() {
      filterTabs.forEach(filterTab => {
        const isActive = filterTab === tab;
        filterTab.classList.toggle('active', isActive);
        filterTab.setAttribute('aria-pressed', String(isActive));
      });
      updateCatalog();
    });
  });

  const lihatSemuaEditor = document.getElementById('lihatSemuaEditor');
  const editorTab = document.querySelector('.filter-tab[data-filter="editor"]');
  if (lihatSemuaEditor && editorTab) {
    lihatSemuaEditor.addEventListener('click', function() {
      editorTab.click();
    });
  }
  searchInput.addEventListener('input', updateCatalog);
  sortSelect.addEventListener('change', updateCatalog);
  genreFilter.addEventListener('change', updateCatalog);
  updateCatalog();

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
      
      document.querySelector('.modal-title').textContent = displayValue(title);
      document.querySelector('.modal-author').textContent = displayValue(author);
      document.querySelector('.modal-year').innerHTML = `<i class="far fa-calendar-alt"></i> ${displayValue(year)}`;
      document.querySelector('.modal-rating').innerHTML = `<span class="rating"><i class="fas fa-star"></i> ${displayValue(rating)}</span>`;
      document.querySelector('.modal-pages').innerHTML = `<i class="fas fa-file-alt"></i> ${pages && pages !== 'Belum tersedia' ? displayValue(pages) + ' halaman' : 'Belum tersedia'}`;
      document.querySelector('.modal-genre').textContent = displayValue(genre);
      document.querySelector('.modal-synopsis').textContent = displayValue(synopsis);
      document.querySelector('.modal-quote-type').textContent = displayValue(quoteType || 'Kutipan');
      document.querySelector('.modal-quote-text').textContent = displayValue(quote);
      document.querySelector('.modal-cover i').className = iconClass;
      syncCollectionControls(currentBook.id, savedState === true);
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
</head>
<body>
<div class="wrapper">
    <?php render_partial('header', array (
  'activeNav' => 'jelajah',
  'logoSub' => 'JELAJAH',
  'searchHref' => '#catalogSearchInput',
  'searchLabel' => 'Pencarian katalog',
)); ?>

    <!-- Judul Halaman Jelajah -->
    <div class="page-title-section">
        <h1>Jelajah semesta cerita</h1>
        <div class="page-desc">
            <span>Jelajahi buku yang tersedia di katalog.</span>
            <span style="font-size: 0.9rem;"><i class="fas fa-sliders-h" style="margin-right: 6px;"></i>Filter aktif: <span id="activeFilterLabel">Semua</span></span>
        </div>
    </div>

    <div class="catalog-search" role="search">
        <label for="catalogSearchInput">Cari di katalog</label>
        <div class="catalog-search-field">
            <i class="fas fa-search" aria-hidden="true"></i>
            <input id="catalogSearchInput" type="search" placeholder="Cari judul, penulis, atau genre" autocomplete="off">
        </div>
    </div>

    <!-- Filter bar sederhana & elegan -->
    <div id="filterBar" class="filter-bar">
        <div class="filter-tabs">
            <button type="button" class="filter-tab active" data-filter="semua" aria-pressed="true"><i class="fas fa-border-all" aria-hidden="true"></i> Semua</button>
            <button type="button" class="filter-tab" data-filter="populer" aria-pressed="false"><i class="fas fa-fire" aria-hidden="true"></i> Populer</button>
            <button type="button" class="filter-tab" data-filter="terbaru" aria-pressed="false"><i class="fas fa-clock" aria-hidden="true"></i> Terbaru</button>
            <button type="button" class="filter-tab" data-filter="editor" aria-pressed="false"><i class="fas fa-star" aria-hidden="true"></i> Pilihan Editor</button>
        </div>
        <div class="filter-options">
            <div class="genre-filter-area">
                <label for="genreFilterSelect">Genre</label>
                <select id="genreFilterSelect" class="sort-select">
                    <option value="">Semua genre</option>
                </select>
            </div>
            <div class="sort-area">
                <i class="fas fa-arrow-up-wide-short" aria-hidden="true"></i>
                <select id="catalogSortSelect" class="sort-select" aria-label="Urutkan">
                    <option value="populer">Terpopuler</option>
                    <option value="terbaru">Terbaru</option>
                    <option value="rating">Rating tertinggi</option>
                    <option value="judul">A-Z</option>
                </select>
            </div>
        </div>
    </div>

    <div class="explore-grid">
        <?php foreach ($catalogBooks as $index => $book):
            $coverClass = in_array((string) ($book['cover_class'] ?? ''), BOOK_COVER_CLASSES, true) ? (string) $book['cover_class'] : 'cover-1';
            $coverIcon = in_array((string) ($book['cover_icon'] ?? ''), BOOK_COVER_ICONS, true) ? (string) $book['cover_icon'] : 'fas fa-feather';
            $coverMode = (string) ($book['cover_mode'] ?? 'tema');
            $coverPath = (string) ($book['cover_image_path'] ?? '');
            $ratingText = number_format((float) ($book['rating'] ?? 0), 1, '.', '');
        ?>
        <article class="book-card">
            <div class="cover-wrapper <?= e($coverClass) ?>"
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
                <h3><?= e((string) $book['title']) ?></h3>
                <p class="author"><?= e((string) $book['author']) ?></p>
                <div class="book-meta">
                    <span class="genre-badge"><?= e((string) ($book['genre_name'] ?? 'Umum')) ?></span>
                    <span class="rating"><i class="fas fa-star" aria-hidden="true"></i> <?= e($ratingText) ?></span>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>

    <p id="catalogEmptyState" role="status" aria-live="polite" hidden>Tidak ada buku yang cocok dengan pencarian atau filter ini.</p>

    <?php render_partial('footer'); ?>
</div>
<?php render_partial('book-modal', array (
  'collectionLabel' => 'Ke Koleksi',
  'collectionPressed' => 'false',
)); ?>
</body>
</html>
