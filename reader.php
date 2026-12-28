<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

$currentUser = current_user();
$requestedSlug = trim((string) ($_GET['id'] ?? ''));
$serverBook = null;
$serverChapters = [];
$serverCanAccess = true;
$serverProgress = null;
$serverPreferences = null;

try {
    if ($requestedSlug !== '') {
        $found = find_published_book_by_slug($requestedSlug);
        if ($found !== null) {
            $serverCanAccess = user_can_read_book($found, $currentUser);
            $serverBook = [
                'id' => (string) $found['slug'],
                'dbId' => (int) $found['id'],
                'title' => (string) $found['title'],
                'author' => (string) $found['author'],
                'akses' => (string) $found['akses'],
                'canAccess' => $serverCanAccess,
                'hasDetailPage' => true,
            ];

            if ($serverCanAccess) {
                $rawChapters = fetch_chapters_for_book((int) $found['id']);
                foreach ($rawChapters as $index => $ch) {
                    $paragraphs = preg_split('/\R{2,}/', trim((string) $ch['content'])) ?: [];
                    $serverChapters[] = [
                        'id' => (int) $ch['id'],
                        'number' => $index + 1,
                        'title' => (string) $ch['title'],
                        'kicker' => 'Bab ' . ($index + 1),
                        'available' => true,
                        'paragraphs' => array_values(array_filter(array_map('trim', $paragraphs), static fn($p) => $p !== '')),
                    ];
                }

                if ($currentUser !== null) {
                    $serverProgress = fetch_reading_progress((int) $currentUser['id'], (int) $found['id']);
                    $serverPreferences = fetch_reader_preferences((int) $currentUser['id']);
                }
            }
        }
    }
} catch (Throwable $error) {
    // Biarkan fallback state ditampilkan bila database belum dikonfigurasi.
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <?php render_partial('head', array (
  'title' => 'Pembaca · AryaBook',
  'description' => 'Mode baca AryaBook yang tenang dan nyaman.',
  'fontsUrl' => 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=Inter:wght@400;500&display=swap',
  'includeStyleCss' => false,
  'includeAppJs' => true,
)); ?>
    <style>
        :root {
            color-scheme: light;
            --page-bg: #faf9f6;
            --surface: #fffefa;
            --text: #2c2c2c;
            --muted: #625c55;
            --accent: #7a5d4a;
            --accent-hover: #5e4739;
            --soft-accent: #b7a089;
            --line: #e0dcd3;
            --reader-size: 20px;
            --reader-font: 'Cormorant Garamond', Georgia, serif;
        }

        :root[data-theme="sepia"] {
            color-scheme: light;
            --page-bg: #f2e8d7;
            --surface: #f8f0e2;
            --text: #382d22;
            --muted: #5f4b39;
            --accent: #76543b;
            --accent-hover: #593e2c;
            --soft-accent: #9c7959;
            --line: #cbb89f;
        }

        :root[data-theme="dark"] {
            color-scheme: dark;
            --page-bg: #24211f;
            --surface: #302b28;
            --text: #f4eee7;
            --muted: #d1c5b8;
            --accent: #d1a783;
            --accent-hover: #e5bd9d;
            --soft-accent: #b7a089;
            --line: #514840;
        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
            background: var(--page-bg);
        }

        body {
            min-height: 100vh;
            margin: 0;
            background: var(--page-bg);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
        }

        button,
        a {
            color: inherit;
            font: inherit;
        }

        button {
            cursor: pointer;
        }

        button:disabled {
            cursor: not-allowed;
        }

        a {
            cursor: pointer;
        }

        button,
        a {
            -webkit-tap-highlight-color: transparent;
        }

        :focus-visible {
            outline: 3px solid var(--soft-accent);
            outline-offset: 3px;
        }

        .progress-track {
            position: fixed;
            z-index: 20;
            inset: 0 0 auto;
            height: 4px;
            background: var(--line);
        }

        .progress-track progress {
            display: block;
            width: 100%;
            height: 4px;
            border: 0;
            appearance: none;
            background: transparent;
        }

        .progress-track progress::-webkit-progress-bar {
            background: var(--line);
        }

        .progress-track progress::-webkit-progress-value {
            background: var(--accent);
        }

        .progress-track progress::-moz-progress-bar {
            background: var(--accent);
        }

        .reader-toolbar {
            position: sticky;
            z-index: 10;
            top: 4px;
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto;
            align-items: center;
            gap: 8px;
            min-height: 68px;
            padding: 8px 14px;
            border-bottom: 1px solid var(--line);
            background: var(--page-bg);
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 44px;
            padding: 0 4px;
            color: var(--accent);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
        }

        .back-link:hover {
            color: var(--accent-hover);
        }

        .back-link:active {
            color: var(--accent-hover);
        }

        .book-context {
            min-width: 0;
            text-align: center;
        }

        .book-name,
        .chapter-name {
            overflow: hidden;
            margin: 0;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .book-name {
            color: var(--muted);
            font-size: 11px;
        }

        .chapter-name {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 18px;
            font-weight: 600;
            line-height: 1.2;
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 2px;
        }

        .icon-button,
        .text-button,
        .chapter-choice,
        .theme-choice,
        .font-choice {
            border: 0;
            background: transparent;
            color: var(--text);
        }

        .icon-button {
            display: inline-grid;
            width: 44px;
            height: 44px;
            place-items: center;
            border-radius: 3px;
            color: var(--accent);
        }

        .icon-button:hover,
        .text-button:hover,
        .chapter-choice:hover,
        .theme-choice:hover,
        .font-choice:hover {
            background: color-mix(in srgb, var(--soft-accent) 18%, transparent);
        }

        .icon-button:active,
        .text-button:active,
        .chapter-choice:active,
        .theme-choice:active,
        .font-choice:active {
            background: color-mix(in srgb, var(--soft-accent) 30%, transparent);
        }

        .icon-button[aria-pressed="true"] {
            color: var(--accent-hover);
        }

        .progress-label {
            padding: 0 14px;
            color: var(--muted);
            font-size: 11px;
            text-align: right;
        }

        main {
            width: min(100% - 32px, 44rem);
            min-height: calc(100vh - 120px);
            margin: 0 auto;
            padding: 52px 0 72px;
        }

        /* Serif dan kolom baca yang lapang menjaga nuansa buku sekaligus keterbacaan. */
        .reading-article {
            font-family: var(--reader-font);
            font-size: var(--reader-size);
            line-height: 1.85;
        }

        .chapter-kicker {
            margin: 0 0 8px;
            color: var(--accent);
            font-family: 'Inter', sans-serif;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.04em;
        }

        .reading-article h1 {
            margin: 0 0 8px;
            font-family: var(--reader-font);
            font-size: clamp(36px, 8vw, 52px);
            font-weight: 600;
            line-height: 1.05;
            overflow-wrap: anywhere;
        }

        .chapter-byline {
            margin: 0;
            color: var(--muted);
            font-family: 'Inter', sans-serif;
            font-size: 13px;
            line-height: 1.6;
        }

        .sample-mark {
            display: inline-block;
            margin: 18px 0 30px;
            padding: 4px 8px;
            border: 1px solid var(--soft-accent);
            color: var(--muted);
            font-family: 'Inter', sans-serif;
            font-size: 11px;
            line-height: 1.4;
        }

        .chapter-copy p {
            margin: 0 0 1.2em;
        }

        .chapter-copy p:first-child::first-letter {
            float: left;
            margin: 0.05em 0.1em 0 0;
            color: var(--accent);
            font-size: 3.2em;
            line-height: 0.78;
        }

        .chapter-ending {
            margin-top: 54px;
            padding: 20px 0;
            border-top: 1px solid var(--line);
            border-bottom: 1px solid var(--line);
            text-align: center;
        }

        .chapter-ending p {
            margin: 0 0 14px;
            color: var(--muted);
            font-family: 'Inter', sans-serif;
            font-size: 13px;
        }

        .text-button {
            min-height: 44px;
            padding: 0 14px;
            border: 1px solid var(--soft-accent);
            color: var(--accent);
            font-size: 13px;
            font-weight: 500;
        }

        a.text-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
        }

        .text-button[hidden] {
            display: none;
        }

        .toolbar-actions[hidden],
        .chapter-navigation[hidden] {
            display: none;
        }

        .text-button:disabled {
            border-color: var(--line);
            color: var(--muted);
            opacity: 0.65;
        }

        .chapter-navigation {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 28px;
        }

        .chapter-navigation .text-button {
            max-width: 48%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .unavailable-state {
            padding: 60px 12px;
            text-align: center;
        }

        .unavailable-state[hidden],
        .reading-article[hidden] {
            display: none;
        }

        .unavailable-icon {
            display: block;
            margin-bottom: 18px;
            color: var(--soft-accent);
            font-size: 30px;
        }

        .unavailable-state h1 {
            margin: 0 0 10px;
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 38px;
            font-weight: 600;
            line-height: 1.1;
        }

        .unavailable-state p {
            margin: 0 auto 22px;
            color: var(--muted);
            font-size: 14px;
        }

        .reader-footer {
            padding: 18px 16px 28px;
            border-top: 1px solid var(--line);
            color: var(--muted);
            font-size: 11px;
            text-align: center;
        }

        dialog {
            max-width: calc(100vw - 28px);
            padding: 0;
            border: 1px solid var(--line);
            background: var(--surface);
            color: var(--text);
        }

        dialog::backdrop {
            background: rgb(25 21 18 / 48%);
        }

        .panel {
            width: min(390px, calc(100vw - 28px));
            padding: 22px;
        }

        .panel-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 22px;
        }

        .panel-heading h2 {
            margin: 0;
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 27px;
            font-weight: 600;
            line-height: 1.15;
        }

        .panel-close {
            flex: 0 0 auto;
            margin: -8px -8px 0 0;
        }

        .setting-group {
            margin: 0 0 22px;
            padding: 0;
            border: 0;
        }

        .setting-group:last-child {
            margin-bottom: 0;
        }

        .setting-group legend {
            margin-bottom: 10px;
            color: var(--muted);
            font-size: 12px;
            font-weight: 600;
        }

        .font-size-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .font-choice {
            min-width: 48px;
            min-height: 44px;
            border: 1px solid var(--line);
            font-size: 16px;
        }

        .font-choice:disabled {
            color: var(--muted);
            opacity: 0.55;
        }

        .font-size-value {
            min-width: 62px;
            color: var(--muted);
            font-size: 12px;
            text-align: center;
        }

        .choice-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .theme-choice {
            min-height: 42px;
            padding: 0 12px;
            border: 1px solid var(--line);
            font-size: 12px;
        }

        .theme-choice[aria-pressed="true"],
        .font-choice[aria-pressed="true"] {
            border-color: var(--accent);
            box-shadow: inset 0 -2px var(--accent);
        }

        .chapter-list {
            display: grid;
            gap: 4px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .chapter-choice {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: center;
            gap: 2px 12px;
            width: 100%;
            min-height: 56px;
            padding: 8px 10px;
            border-bottom: 1px solid var(--line);
            text-align: left;
        }

        .chapter-choice[aria-current="page"] {
            background: color-mix(in srgb, var(--soft-accent) 18%, transparent);
        }

        .chapter-choice-title {
            overflow: hidden;
            font-size: 13px;
            font-weight: 500;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .chapter-choice-number {
            grid-column: 1;
            color: var(--muted);
            font-size: 11px;
        }

        .chapter-choice-status {
            grid-column: 2;
            grid-row: 1 / span 2;
            color: var(--muted);
            font-size: 11px;
        }

        @media (min-width: 900px) {
            .reader-toolbar {
                grid-template-columns: minmax(160px, 1fr) minmax(240px, 2fr) minmax(160px, 1fr);
                padding-right: 28px;
                padding-left: 28px;
            }

            .toolbar-actions {
                justify-content: flex-end;
                gap: 6px;
            }

            main {
                padding-top: 72px;
                padding-bottom: 88px;
            }
        }

        @media (max-width: 380px) {
            .reader-toolbar {
                gap: 4px;
                padding-right: 8px;
                padding-left: 8px;
            }

            .back-link {
                gap: 5px;
                font-size: 12px;
            }

            .toolbar-actions {
                gap: 0;
            }

            .icon-button {
                width: 44px;
                height: 44px;
            }

            .book-name {
                font-size: 10px;
            }

            .chapter-name {
                font-size: 16px;
            }

            main {
                width: min(100% - 28px, 44rem);
                padding-top: 38px;
            }
        }

        @media (max-width: 600px) {
            #chapterDialog {
                width: 100vw;
                max-width: none;
                height: 100vh;
                height: 100dvh;
                max-height: none;
                margin: 0;
                border: 0;
            }

            #chapterDialog .panel {
                width: 100%;
                min-height: 100%;
                padding: 22px 20px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }
        }

        @media print {
            .progress-track,
            .reader-toolbar,
            dialog,
            .chapter-navigation,
            .reader-footer {
                display: none !important;
            }

            html,
            body {
                background: #fff;
                color: #000;
            }

            main {
                width: auto;
                min-height: 0;
                padding: 0;
            }

            .reading-article {
                font-size: 12pt;
            }
        }
    </style>
</head>
<body>
    <div class="progress-track">
        <progress id="readingProgress" max="100" value="0" aria-label="Progres bab"></progress>
    </div>
    <header class="reader-toolbar">
        <nav aria-label="Navigasi pembaca">
            <a class="back-link" id="backLink" href="jelajah.php">
                <i class="fas fa-arrow-left" aria-hidden="true"></i>
                <span>Kembali</span>
            </a>
        </nav>
        <div class="book-context" aria-live="polite">
            <p class="book-name" id="bookName">AryaBook</p>
            <p class="chapter-name" id="toolbarChapter">Isi bab belum tersedia</p>
        </div>
        <div class="toolbar-actions">
            <button class="icon-button" id="openChapters" type="button" aria-label="Buka daftar bab" aria-haspopup="dialog" aria-controls="chapterDialog">
                <i class="fas fa-list-ol" aria-hidden="true"></i>
            </button>
            <button class="icon-button" id="openSettings" type="button" aria-label="Buka pengaturan tampilan" aria-haspopup="dialog" aria-controls="settingsDialog">
                <i class="fas fa-sliders-h" aria-hidden="true"></i>
            </button>
            <button class="icon-button" id="bookmarkToggle" type="button" aria-label="Simpan penanda" aria-pressed="false">
                <i class="far fa-bookmark" aria-hidden="true"></i>
            </button>
        </div>
    </header>
    <p class="progress-label" id="progressLabel" aria-live="off">Progres bab: 0%</p>

    <main>
        <article class="reading-article" id="readingArticle" hidden>
            <div class="chapter-copy"><p>Isi bab belum tersedia.</p></div>
        </article>

        <section class="unavailable-state" id="unavailableState" aria-labelledby="unavailableHeading" hidden>
            <i class="fas fa-book-open unavailable-icon" aria-hidden="true"></i>
            <h1 id="unavailableHeading">Bab ini belum tersedia</h1>
            <p id="unavailableMessage">Isi bab untuk buku ini belum tersedia.</p>
            <button class="text-button" id="returnToFirst" type="button">Kembali ke Bab 1</button>
            <a class="text-button" id="unavailableBackLink" href="jelajah.php" hidden>Kembali ke detail buku</a>
        </section>

        <nav class="chapter-navigation" id="chapterNavigation" aria-label="Navigasi bab">
            <button class="text-button" id="previousChapter" type="button" disabled>Bab sebelumnya</button>
            <button class="text-button" id="nextChapter" type="button">Bab berikutnya</button>
        </nav>
    </main>

    <footer class="reader-footer">AryaBook</footer>

    <dialog class="panel" id="settingsDialog" aria-labelledby="settingsHeading">
        <div class="panel-heading">
            <h2 id="settingsHeading">Pengaturan tampilan</h2>
            <button class="icon-button panel-close" type="button" data-close-dialog="settingsDialog" aria-label="Tutup pengaturan tampilan">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
        </div>
        <fieldset class="setting-group">
            <legend>Ukuran huruf</legend>
            <div class="font-size-controls">
                <button class="font-choice" id="fontDecrease" type="button" aria-label="Perkecil ukuran huruf">A−</button>
                <span class="font-size-value" id="fontSizeValue">20 piksel</span>
                <button class="font-choice" id="fontIncrease" type="button" aria-label="Perbesar ukuran huruf">A+</button>
            </div>
        </fieldset>
        <fieldset class="setting-group">
            <legend>Tema halaman</legend>
            <div class="choice-row">
                <button class="theme-choice" type="button" data-theme-choice="light" aria-pressed="true">Terang</button>
                <button class="theme-choice" type="button" data-theme-choice="sepia" aria-pressed="false">Sepia</button>
                <button class="theme-choice" type="button" data-theme-choice="dark" aria-pressed="false">Gelap</button>
            </div>
        </fieldset>
        <fieldset class="setting-group">
            <legend>Jenis huruf</legend>
            <div class="choice-row">
                <button class="theme-choice font-choice-type" type="button" data-font-choice="serif" aria-pressed="true">Serif</button>
                <button class="theme-choice font-choice-type" type="button" data-font-choice="sans" aria-pressed="false">Sans</button>
            </div>
        </fieldset>
    </dialog>

    <dialog class="panel" id="chapterDialog" aria-labelledby="chapterDialogHeading">
        <div class="panel-heading">
            <h2 id="chapterDialogHeading">Daftar bab</h2>
            <button class="icon-button panel-close" type="button" data-close-dialog="chapterDialog" aria-label="Tutup daftar bab">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
        </div>
        <ol class="chapter-list" id="chapterList"></ol>
    </dialog>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if ('scrollRestoration' in history) history.scrollRestoration = 'manual';

            const SERVER_BOOK = <?= json_encode($serverBook, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            const SERVER_CHAPTERS = <?= json_encode($serverChapters, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            const SERVER_PROGRESS = <?= json_encode($serverProgress, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            const SERVER_PREFERENCES = <?= json_encode($serverPreferences, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            const SERVER_CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;
            const IS_SERVER_LOGGED_IN = <?= $currentUser !== null ? 'true' : 'false' ?>;

            const BOOK_CATALOG = SERVER_BOOK
                ? { [SERVER_BOOK.id]: SERVER_BOOK }
                : {};
            const preferenceKey = 'pustakaPurnamaReaderPreferences';
            const bookmarkKey = 'pustakaPurnamaReaderBookmark';
            const collectionKey = 'pustakaPurnamaKoleksi';
            const readingPositionKey = 'pustakaPurnamaReaderProgress';
            const urlParams = new URLSearchParams(window.location.search);
            const readingBookId = (urlParams.get('id') || '').trim();
            const hasRequestedChapter = urlParams.has('bab');
            const requestedChapterParam = hasRequestedChapter
                ? Number.parseInt(urlParams.get('bab'), 10)
                : null;

            function findStoredBook(bookId) {
                try {
                    const raw = localStorage.getItem(collectionKey);
                    const books = raw ? JSON.parse(raw) : [];
                    if (!Array.isArray(books)) return null;
                    return books.find(function (item) {
                        return item && typeof item === 'object' && item.id === bookId;
                    }) || null;
                } catch (error) {
                    return null;
                }
            }

            function resolveBookContext(bookId) {
                if (!bookId) return null;
                if (Object.prototype.hasOwnProperty.call(BOOK_CATALOG, bookId)) {
                    const catalogBook = BOOK_CATALOG[bookId];
                    return {
                        id: bookId,
                        title: catalogBook.title,
                        author: catalogBook.author,
                        akses: catalogBook.akses,
                        hasDetailPage: true
                    };
                }
                const storedBook = findStoredBook(bookId);
                if (storedBook && storedBook.title) {
                    return {
                        id: bookId,
                        title: storedBook.title,
                        author: storedBook.author || 'Penulis belum tersedia',
                        akses: storedBook.akses === 'anggota' ? 'anggota' : 'gratis',
                        hasDetailPage: false
                    };
                }
                return null;
            }

            const currentBook = resolveBookContext(readingBookId);
            if (!currentBook) {
                document.title = 'Buku Tidak Ditemukan · AryaBook';
                document.getElementById('bookName').textContent = 'Buku tidak ditemukan';
                document.getElementById('toolbarChapter').hidden = true;
                document.querySelector('.toolbar-actions').hidden = true;
                document.getElementById('progressLabel').hidden = true;
                document.getElementById('readingArticle').hidden = true;
                document.getElementById('chapterNavigation').hidden = true;

                const unavailableState = document.getElementById('unavailableState');
                unavailableState.hidden = false;
                document.getElementById('unavailableHeading').textContent = 'Buku tidak ditemukan';
                document.getElementById('unavailableMessage').textContent = 'Buku yang kamu cari tidak ditemukan.';
                document.getElementById('returnToFirst').hidden = true;
                const unavailableBackLink = document.getElementById('unavailableBackLink');
                unavailableBackLink.href = 'jelajah.php';
                unavailableBackLink.textContent = 'Jelajahi buku';
                unavailableBackLink.hidden = false;
                document.getElementById('backLink').href = 'jelajah.php';
                return;
            }
            if (currentBook && (!SERVER_BOOK || !SERVER_BOOK.canAccess || SERVER_CHAPTERS.length === 0)) {
                const isMemberBlocked = SERVER_BOOK
                    ? !SERVER_BOOK.canAccess
                    : !window.PustakaPurnama.canAccessBook(currentBook);
                const detailHref = isMemberBlocked
                    ? 'bisnis.php'
                    : (currentBook.hasDetailPage
                        ? 'buku.php?id=' + encodeURIComponent(currentBook.id)
                        : 'jelajah.php');
                document.title = currentBook.title + ' · AryaBook';
                document.getElementById('bookName').textContent = currentBook.title + ' · ' + currentBook.author;
                document.getElementById('toolbarChapter').hidden = true;
                document.querySelector('.toolbar-actions').hidden = true;
                document.querySelector('.progress-track').hidden = true;
                document.getElementById('progressLabel').hidden = true;
                document.getElementById('readingArticle').hidden = true;
                document.getElementById('chapterNavigation').hidden = true;

                document.getElementById('unavailableState').hidden = false;
                document.getElementById('unavailableHeading').textContent = isMemberBlocked
                    ? 'Khusus anggota'
                    : 'Isi bab belum tersedia';
                document.getElementById('unavailableMessage').textContent = isMemberBlocked
                    ? 'Buku "' + currentBook.title + '" hanya dapat dibaca oleh anggota AryaBook.'
                    : 'Isi bab untuk "' + currentBook.title + '" belum tersedia. Kamu dapat kembali ke detail buku.';
                document.getElementById('returnToFirst').hidden = true;
                const unavailableBackLink = document.getElementById('unavailableBackLink');
                unavailableBackLink.href = detailHref;
                unavailableBackLink.textContent = isMemberBlocked
                    ? 'Lihat keanggotaan'
                    : (currentBook.hasDetailPage
                        ? 'Kembali ke detail buku'
                        : 'Jelajahi buku lain');
                unavailableBackLink.hidden = false;
                document.getElementById('backLink').href = detailHref;
                document.querySelector('.reader-footer').textContent = isMemberBlocked
                    ? 'AryaBook · Khusus anggota'
                    : 'AryaBook · Isi bab belum tersedia';
                return;
            }
            const chapters = SERVER_CHAPTERS.slice();
            const defaultPreferences = { theme: 'light', font: 'serif', sizePx: 20 };
            const validThemes = ['light', 'sepia', 'dark'];
            const validFonts = ['serif', 'sans'];
            const root = document.documentElement;
            const article = document.getElementById('readingArticle');
            const unavailableState = document.getElementById('unavailableState');
            const unavailableHeading = document.getElementById('unavailableHeading');
            const unavailableMessage = document.getElementById('unavailableMessage');
            const returnToFirst = document.getElementById('returnToFirst');
            const unavailableBackLink = document.getElementById('unavailableBackLink');
            const backLink = document.getElementById('backLink');
            const bookName = document.getElementById('bookName');
            const chapterByline = document.getElementById('chapterByline');
            const chapterHeading = document.getElementById('chapterHeading');
            const chapterKicker = document.getElementById('chapterKicker');
            const toolbarChapter = document.getElementById('toolbarChapter');
            const chapterList = document.getElementById('chapterList');
            const previousChapter = document.getElementById('previousChapter');
            const nextChapter = document.getElementById('nextChapter');
            const endingNext = document.getElementById('endingNext');
            const settingsDialog = document.getElementById('settingsDialog');
            const chapterDialog = document.getElementById('chapterDialog');
            const dialogOpeners = new WeakMap();
            let currentChapter = chapters[0];
            let preferences = readPreferences();
            let progressSaveTimer = null;

            function applyBookContext() {
                const label = currentBook.title + ' · ' + currentBook.author;
                bookName.textContent = label;
                chapterByline.textContent = label;
            }

            function postReaderState(payload) {
                if (!IS_SERVER_LOGGED_IN || !SERVER_CSRF_TOKEN) return;
                fetch('api/reader-state.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(Object.assign({ _csrf: SERVER_CSRF_TOKEN }, payload)),
                    keepalive: true
                }).catch(function () {});
            }

            function readPreferences() {
                if (SERVER_PREFERENCES && typeof SERVER_PREFERENCES === 'object') {
                    return {
                        theme: validThemes.includes(SERVER_PREFERENCES.theme) ? SERVER_PREFERENCES.theme : defaultPreferences.theme,
                        font: validFonts.includes(SERVER_PREFERENCES.font) ? SERVER_PREFERENCES.font : defaultPreferences.font,
                        sizePx: window.PustakaPurnama.readerFontSizeFromPreferences({
                            sizePx: Number(SERVER_PREFERENCES.size_px)
                        })
                    };
                }
                try {
                    const saved = JSON.parse(localStorage.getItem(preferenceKey) || '{}');
                    return {
                        theme: validThemes.includes(saved.theme) ? saved.theme : defaultPreferences.theme,
                        font: validFonts.includes(saved.font) ? saved.font : defaultPreferences.font,
                        sizePx: window.PustakaPurnama.readerFontSizeFromPreferences(saved)
                    };
                } catch (error) {
                    return { ...defaultPreferences };
                }
            }

            function savePreferences() {
                if (IS_SERVER_LOGGED_IN) {
                    const bookmarkBtn = document.getElementById('bookmarkButton');
                    const isBookmarked = Boolean(bookmarkBtn && bookmarkBtn.getAttribute('aria-pressed') === 'true');
                    postReaderState({
                        action: 'preferences',
                        theme: preferences.theme,
                        font: preferences.font,
                        size_px: preferences.sizePx,
                        bookmark: isBookmarked
                    });
                }
                try {
                    localStorage.setItem(preferenceKey, JSON.stringify(preferences));
                } catch (error) {
                    return;
                }
            }

            function applyPreferences() {
                root.dataset.theme = preferences.theme;
                root.style.setProperty('--reader-font', preferences.font === 'sans'
                    ? "'Inter', sans-serif"
                    : "'Cormorant Garamond', Georgia, serif");
                root.style.setProperty('--reader-size', preferences.sizePx + 'px');
                document.querySelectorAll('[data-theme-choice]').forEach(function (button) {
                    button.setAttribute('aria-pressed', String(button.dataset.themeChoice === preferences.theme));
                });
                document.querySelectorAll('[data-font-choice]').forEach(function (button) {
                    button.setAttribute('aria-pressed', String(button.dataset.fontChoice === preferences.font));
                });
                document.getElementById('fontSizeValue').textContent = preferences.sizePx + ' piksel';
                document.getElementById('fontDecrease').disabled = preferences.sizePx <= 16;
                document.getElementById('fontIncrease').disabled = preferences.sizePx >= 28;
            }

            function openDialog(dialog, opener, selector) {
                dialogOpeners.set(dialog, opener);
                dialog.showModal();
                const target = selector ? dialog.querySelector(selector) : dialog.querySelector('button');
                if (target) target.focus();
            }

            [settingsDialog, chapterDialog].forEach(function (dialog) {
                dialog.addEventListener('close', function () {
                    const opener = dialogOpeners.get(dialog);
                    if (opener && opener.isConnected) opener.focus();
                });
            });

            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape') return;
                const openDialog = document.querySelector('dialog[open]');
                if (openDialog) {
                    event.preventDefault();
                    openDialog.close();
                }
            });

            document.querySelectorAll('[data-close-dialog]').forEach(function (button) {
                button.addEventListener('click', function () {
                    document.getElementById(button.dataset.closeDialog).close();
                });
            });

            document.getElementById('openSettings').addEventListener('click', function () {
                openDialog(settingsDialog, this, '#fontDecrease');
            });

            document.getElementById('openChapters').addEventListener('click', function () {
                openDialog(chapterDialog, this, '[aria-current="page"]');
            });

            document.getElementById('fontDecrease').addEventListener('click', function () {
                preferences.sizePx = window.PustakaPurnama.adjustReaderFontSize(preferences.sizePx, -1);
                applyPreferences();
                savePreferences();
            });

            document.getElementById('fontIncrease').addEventListener('click', function () {
                preferences.sizePx = window.PustakaPurnama.adjustReaderFontSize(preferences.sizePx, 1);
                applyPreferences();
                savePreferences();
            });

            document.querySelectorAll('[data-theme-choice]').forEach(function (button) {
                button.addEventListener('click', function () {
                    preferences.theme = button.dataset.themeChoice;
                    applyPreferences();
                    savePreferences();
                });
            });

            document.querySelectorAll('[data-font-choice]').forEach(function (button) {
                button.addEventListener('click', function () {
                    preferences.font = button.dataset.fontChoice;
                    applyPreferences();
                    savePreferences();
                });
            });

            const bookmarkToggle = document.getElementById('bookmarkToggle');
            const bookmarkBookId = readingBookId;

            function readBookmarkMap() {
                try {
                    const raw = localStorage.getItem(bookmarkKey);
                    if (!raw || raw === 'false') return {};
                    if (raw === 'true') {
                        const migrated = {};
                        migrated[bookmarkBookId] = { '1': true };
                        return migrated;
                    }
                    const parsed = JSON.parse(raw);
                    return parsed && typeof parsed === 'object' && !Array.isArray(parsed)
                        ? parsed
                        : {};
                } catch (error) {
                    return {};
                }
            }

            let bookmarkMap = readBookmarkMap();

            function isCurrentChapterBookmarked() {
                const chapterKey = String(currentChapter.number);
                const entry = bookmarkMap[bookmarkBookId];
                return Boolean(entry && typeof entry === 'object' && entry[chapterKey] === true);
            }

            function applyBookmark() {
                const bookmarked = isCurrentChapterBookmarked();
                const icon = bookmarkToggle.querySelector('i');
                icon.className = bookmarked ? 'fas fa-bookmark' : 'far fa-bookmark';
                bookmarkToggle.setAttribute('aria-pressed', String(bookmarked));
                bookmarkToggle.setAttribute('aria-label', bookmarked ? 'Hapus penanda' : 'Simpan penanda');
            }

            bookmarkToggle.addEventListener('click', function () {
                const chapterKey = String(currentChapter.number);
                const nextState = !isCurrentChapterBookmarked();
                if (!bookmarkMap[bookmarkBookId] || typeof bookmarkMap[bookmarkBookId] !== 'object') {
                    bookmarkMap[bookmarkBookId] = {};
                }
                if (nextState) {
                    bookmarkMap[bookmarkBookId][chapterKey] = true;
                } else {
                    delete bookmarkMap[bookmarkBookId][chapterKey];
                    if (Object.keys(bookmarkMap[bookmarkBookId]).length === 0) {
                        delete bookmarkMap[bookmarkBookId];
                    }
                }
                applyBookmark();
                try {
                    localStorage.setItem(bookmarkKey, JSON.stringify(bookmarkMap));
                } catch (error) {
                    return;
                }
            });

            function renderChapterList() {
                chapterList.replaceChildren();
                chapters.forEach(function (chapter) {
                    const item = document.createElement('li');
                    const button = document.createElement('button');
                    const title = document.createElement('span');
                    const number = document.createElement('span');
                    const status = document.createElement('span');

                    button.type = 'button';
                    button.className = 'chapter-choice';
                    button.dataset.chapterNumber = String(chapter.number);
                    title.className = 'chapter-choice-title';
                    title.textContent = chapter.title;
                    number.className = 'chapter-choice-number';
                    number.textContent = 'Bab ' + chapter.number;
                    status.className = 'chapter-choice-status';
                    status.textContent = chapter.available ? 'Tersedia' : 'Belum tersedia';
                    button.append(title, number, status);
                    button.setAttribute('aria-current', chapter.number === currentChapter.number ? 'page' : 'false');
                    button.addEventListener('click', function () {
                        selectChapter(chapter.number);
                        chapterDialog.close();
                    });
                    item.append(button);
                    chapterList.append(item);
                });
            }

            function selectChapter(number) {
                currentChapter = chapters.find(function (chapter) {
                    return chapter.number === number;
                });
                if (!currentChapter) return;

                const headingText = 'Bab ' + currentChapter.number + ': ' + currentChapter.title;
                chapterHeading.textContent = currentChapter.title;
                chapterKicker.textContent = 'BAB ' + currentChapter.number;
                toolbarChapter.textContent = headingText;
                article.hidden = !currentChapter.available;
                unavailableState.hidden = currentChapter.available;
                previousChapter.disabled = currentChapter.number === 1;
                nextChapter.disabled = currentChapter.number === chapters.length;
                endingNext.disabled = currentChapter.number === chapters.length;
                renderChapterList();
                applyBookmark();
                updateProgress();
                window.scrollTo({ top: 0, behavior: 'auto' });
            }

            function moveChapter(offset) {
                const next = currentChapter.number + offset;
                if (next >= 1 && next <= chapters.length) selectChapter(next);
            }

            previousChapter.addEventListener('click', function () {
                moveChapter(-1);
            });
            nextChapter.addEventListener('click', function () {
                moveChapter(1);
            });
            endingNext.addEventListener('click', function () {
                moveChapter(1);
            });
            document.getElementById('returnToFirst').addEventListener('click', function () {
                selectChapter(1);
            });

            const readingProgress = document.getElementById('readingProgress');
            const progressLabel = document.getElementById('progressLabel');

            function updateProgress() {
                if (!currentChapter.available) {
                    progressLabel.textContent = 'Progres bab: ' + readingProgress.value + '%';
                    return;
                }
                const scrollable = document.documentElement.scrollHeight - window.innerHeight;
                const progress = scrollable <= 0
                    ? 100
                    : Math.min(100, Math.max(0, Math.round((window.scrollY / scrollable) * 100)));
                readingProgress.value = progress;
                progressLabel.textContent = 'Progres bab: ' + progress + '%';
            }

            function readSavedPosition(bookId) {
                if (SERVER_PROGRESS && typeof SERVER_PROGRESS === 'object') {
                    const targetChapterId = Number(SERVER_PROGRESS.chapter_id);
                    const matched = chapters.find(function (ch) { return ch.id === targetChapterId; });
                    const scrollY = Number(SERVER_PROGRESS.scroll_y);
                    if (matched && Number.isFinite(scrollY) && scrollY >= 0) {
                        return { chapter: matched.number, scrollY: scrollY };
                    }
                }
                if (!bookId) return null;

                try {
                    const raw = localStorage.getItem(readingPositionKey);
                    if (raw === null) return null;
                    const positions = JSON.parse(raw);
                    if (!positions || typeof positions !== 'object' || Array.isArray(positions)) {
                        throw new Error('Data posisi membaca bukan objek.');
                    }

                    const position = positions[bookId];
                    if (!position || typeof position !== 'object' || Array.isArray(position)) return null;
                    const chapter = Number(position.chapter);
                    const scrollY = Number(position.scrollY);
                    if (!Number.isInteger(chapter) || chapter < 1 || chapter > chapters.length
                        || !Number.isFinite(scrollY) || scrollY < 0) {
                        return null;
                    }

                    return { chapter: chapter, scrollY: scrollY };
                } catch (error) {
                    console.error('Gagal membaca posisi membaca.', error);
                    return null;
                }
            }

            function saveReadingPosition() {
                try {
                    const raw = localStorage.getItem(readingPositionKey);
                    const positions = raw === null ? {} : JSON.parse(raw);
                    if (!positions || typeof positions !== 'object' || Array.isArray(positions)) {
                        throw new Error('Data posisi membaca bukan objek.');
                    }

                    positions[readingBookId] = {
                        chapter: currentChapter.number,
                        scrollY: Math.round(window.scrollY)
                    };
                    localStorage.setItem(readingPositionKey, JSON.stringify(positions));
                } catch (error) {
                    progressLabel.textContent = 'Posisi membaca tidak dapat disimpan di browser ini.';
                    console.error('Gagal menyimpan posisi membaca.', error);
                }
            }

            function saveReadingProgress() {
                if (!readingBookId || !currentChapter || !currentChapter.available) return;

                updateProgress();
                saveReadingPosition();

                const chapterProgress = Number(readingProgress.value);
                const bookProgress = Math.round(
                    ((currentChapter.number - 1 + chapterProgress / 100) / chapters.length) * 100
                );

                if (IS_SERVER_LOGGED_IN && SERVER_BOOK && SERVER_BOOK.dbId) {
                    postReaderState({
                        action: 'progress',
                        book_id: SERVER_BOOK.dbId,
                        chapter_id: currentChapter.id || null,
                        scroll_y: Math.round(window.scrollY),
                        percent: bookProgress
                    });
                }

                try {
                    const raw = localStorage.getItem(collectionKey);
                    const books = raw === null ? [] : JSON.parse(raw);
                    if (!Array.isArray(books)) {
                        throw new Error('Data koleksi bukan array.');
                    }

                    const bookIndex = books.findIndex(function(item) {
                        return (typeof item === 'string' ? item : item && item.id) === readingBookId;
                    });
                    if (bookIndex === -1) return;
                    const book = books[bookIndex];
                    const { progress, collectionStatus } = window.PustakaPurnama.mergeCollectionProgress(book, bookProgress);
                    const updatedBook = typeof book === 'string'
                        ? {
                            id: book,
                            title: book.split('-').map(function(word) {
                                return word ? word[0].toUpperCase() + word.slice(1) : '';
                            }).join(' '),
                            collectionStatus: collectionStatus,
                            progress: progress
                        }
                        : { ...book, collectionStatus: collectionStatus, progress: progress };
                    books[bookIndex] = updatedBook;
                    localStorage.setItem(collectionKey, JSON.stringify(books));
                } catch (error) {
                    progressLabel.textContent = 'Progres membaca tidak dapat disimpan di browser ini.';
                    console.error('Gagal menyimpan progres membaca.', error);
                }
            }

            function scheduleReadingProgressSave() {
                window.clearTimeout(progressSaveTimer);
                progressSaveTimer = window.setTimeout(function () {
                    progressSaveTimer = null;
                    saveReadingProgress();
                }, 1500);
            }

            function saveBeforeLeaving() {
                window.clearTimeout(progressSaveTimer);
                progressSaveTimer = null;
                saveReadingProgress();
            }

            window.addEventListener('scroll', updateProgress, { passive: true });
            window.addEventListener('scroll', scheduleReadingProgressSave, { passive: true });
            window.addEventListener('resize', updateProgress);
            document.addEventListener('visibilitychange', function () {
                if (document.visibilityState === 'hidden') saveBeforeLeaving();
            });
            window.addEventListener('pagehide', saveBeforeLeaving);
            const savedPosition = hasRequestedChapter ? null : readSavedPosition(readingBookId);
            const initialChapter = hasRequestedChapter
                ? Number.isInteger(requestedChapterParam) && requestedChapterParam >= 1 && requestedChapterParam <= chapters.length
                    ? requestedChapterParam
                    : 1
                : savedPosition
                    ? savedPosition.chapter
                    : 1;
            applyBookContext();
            applyPreferences();
            applyBookmark();
            selectChapter(initialChapter);
            if (!hasRequestedChapter && savedPosition && currentChapter.available) {
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        const previousScrollBehavior = root.style.scrollBehavior;
                        root.style.scrollBehavior = 'auto';
                        window.scrollTo(0, savedPosition.scrollY);
                        root.style.scrollBehavior = previousScrollBehavior;
                        updateProgress();
                    });
                });
            }
        });
    </script>
</body>
</html>
