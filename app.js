// Skrip bersama AryaBook (halaman publik)
(function () {
    const COLLECTION_STORAGE_KEY = 'pustakaPurnamaKoleksi';
    const VALID_COLLECTION_STATUSES = ['sedang', 'selesai', 'ingin'];

    function readSession() {
        if (window.ARYABOOK_SESSION && typeof window.ARYABOOK_SESSION === 'object' && typeof window.ARYABOOK_SESSION.name === 'string') {
            return window.ARYABOOK_SESSION;
        }
        return null;
    }

    function isLoggedIn() {
        return readSession() !== null;
    }

    function canAccessBook(book) {
        if (!book || book.akses !== 'anggota') return true;
        const session = readSession();
        if (!session) return false;
        if (session.role === 'admin') return true;
        if (session.membership !== 'anggota') return false;
        if (session.membershipExpiresAt) {
            const expiryTs = Date.parse(session.membershipExpiresAt.replace(' ', 'T'));
            if (Number.isFinite(expiryTs) && expiryTs < Date.now()) return false;
        }
        return true;
    }

    function getLoginUrl(nextPath) {
        let target = nextPath;
        if (!target) {
            const fileName = (window.location.pathname.split('/').pop() || 'index.php');
            target = fileName + (window.location.search || '');
        }
        return 'masuk.php?next=' + encodeURIComponent(target);
    }

    function renderLoginPrompt(container, message) {
        if (!container) return;
        const link = document.createElement('a');
        link.href = getLoginUrl();
        link.textContent = 'Masuk';
        link.style.color = '#7a5d4a';
        link.style.fontWeight = '500';
        container.replaceChildren(
            document.createTextNode((message || 'Masuk untuk menyimpan buku ke koleksimu.') + ' '),
            link
        );
        container.hidden = false;
    }

    function createBookSlug(title) {
        return String(title || '')
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    function hasReadableChapters(bookId, book) {
        if (book && typeof book.hasChapters === 'boolean') {
            return book.hasChapters;
        }
        if (bookId && typeof document !== 'undefined' && typeof document.querySelector === 'function') {
            const safeId = String(bookId).replace(/"/g, '\\"');
            const cover = document.querySelector('[data-id="' + safeId + '"]');
            if (cover && typeof cover.dataset.hasChapters === 'string') {
                return cover.dataset.hasChapters === 'true';
            }
        }
        return false;
    }

    function syncReadButton(button, bookId, actionLabel, book) {
        if (!button) return false;

        const isMemberBlocked = Boolean(book && !canAccessBook(book));
        const isReadable = !isMemberBlocked && hasReadableChapters(bookId, book);
        // Biarkan tombol buku anggota tetap bisa diklik agar membuka modal Arya Plus.
        button.disabled = !isMemberBlocked && !isReadable;
        button.classList.toggle('is-member-locked', isMemberBlocked);
        if (isMemberBlocked) {
            button.dataset.memberBlocked = 'true';
        } else {
            delete button.dataset.memberBlocked;
        }

        const icon = document.createElement('i');
        icon.className = isMemberBlocked ? 'fas fa-lock' : 'fas fa-book-reader';
        icon.setAttribute('aria-hidden', 'true');
        const label = isMemberBlocked
            ? 'Khusus anggota'
            : (isReadable ? actionLabel : 'Isi bab belum tersedia');
        button.replaceChildren(
            icon,
            document.createTextNode(' ' + label)
        );
        return isReadable;
    }

    let membershipDialog = null;
    let membershipOpener = null;

    function ensureMembershipModal() {
        if (membershipDialog) return membershipDialog;

        const dialog = document.createElement('dialog');
        dialog.id = 'membershipModal';
        dialog.className = 'membership-modal';
        dialog.setAttribute('aria-labelledby', 'membershipModalTitle');
        dialog.setAttribute('aria-describedby', 'membershipModalDesc');

        const inner = document.createElement('div');
        inner.className = 'membership-modal-inner';

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'membership-modal-close';
        closeBtn.setAttribute('aria-label', 'Tutup penawaran keanggotaan');
        closeBtn.textContent = '\u00d7';

        const iconWrap = document.createElement('div');
        iconWrap.className = 'membership-modal-icon';
        const lockIcon = document.createElement('i');
        lockIcon.className = 'fas fa-lock';
        lockIcon.setAttribute('aria-hidden', 'true');
        iconWrap.appendChild(lockIcon);

        const heading = document.createElement('h2');
        heading.id = 'membershipModalTitle';
        heading.textContent = 'Khusus Anggota';

        const desc = document.createElement('p');
        desc.id = 'membershipModalDesc';
        desc.className = 'membership-modal-desc';

        const actions = document.createElement('div');
        actions.className = 'membership-modal-actions';

        const planLink = document.createElement('a');
        planLink.href = 'bisnis.php';
        planLink.className = 'membership-modal-primary';
        planLink.textContent = 'Lihat Arya Plus';

        const dismissBtn = document.createElement('button');
        dismissBtn.type = 'button';
        dismissBtn.className = 'membership-modal-secondary';

        actions.append(planLink, dismissBtn);

        const note = document.createElement('p');
        note.className = 'membership-modal-note';
        note.textContent = 'Kamu tetap bisa menjelajahi katalog dan membaca buku berlabel gratis tanpa berlangganan.';

        inner.append(closeBtn, iconWrap, heading, desc, actions, note);
        dialog.appendChild(inner);
        document.body.appendChild(dialog);

        closeBtn.addEventListener('click', function () { dialog.close(); });
        dismissBtn.addEventListener('click', function () { dialog.close(); });
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) dialog.close();
        });
        dialog.addEventListener('close', function () {
            if (membershipOpener && membershipOpener.isConnected) {
                membershipOpener.focus();
            }
            membershipOpener = null;
        });

        membershipDialog = dialog;
        return dialog;
    }

    function openMembershipModal(book) {
        const dialog = ensureMembershipModal();
        const desc = dialog.querySelector('#membershipModalDesc');
        const dismissBtn = dialog.querySelector('.membership-modal-secondary');
        const title = book && typeof book.title === 'string' && book.title.trim()
            ? book.title.trim()
            : 'Buku ini';

        desc.textContent = title === 'Buku ini'
            ? 'Buku ini tersedia untuk anggota Arya Plus.'
            : 'Buku "' + title + '" tersedia untuk anggota Arya Plus.';
        dismissBtn.textContent = isLoggedIn() ? 'Tutup' : 'Lanjut sebagai Guest';

        membershipOpener = document.activeElement;
        dialog.showModal();
        dialog.querySelector('.membership-modal-primary').focus();
    }

    function getBookId(item) {
        return typeof item === 'string' ? item : item && item.id;
    }

    function readStoredCollection() {
        if (isLoggedIn() && Array.isArray(window.ARYABOOK_COLLECTION)) {
            return { books: window.ARYABOOK_COLLECTION, error: null };
        }
        try {
            const raw = localStorage.getItem(COLLECTION_STORAGE_KEY);
            const books = raw ? JSON.parse(raw) : [];
            if (!Array.isArray(books)) throw new Error('Format koleksi tidak valid');
            return { books: books, error: null };
        } catch (error) {
            return { books: [], error: error };
        }
    }

    function isBookSaved(bookId) {
        const result = readStoredCollection();
        if (result.error) return null;
        return result.books.some(function (item) {
            return getBookId(item) === bookId;
        });
    }

    function toggleCollection(book) {
        const result = readStoredCollection();
        if (result.error) return null;

        const isSaved = result.books.some(function (item) {
            return getBookId(item) === book.id;
        });
        const status = VALID_COLLECTION_STATUSES.includes(book.collectionStatus)
            ? book.collectionStatus
            : 'ingin';
        const updated = isSaved
            ? result.books.filter(function (item) { return getBookId(item) !== book.id; })
            : result.books.concat(Object.assign({}, book, { collectionStatus: status }));

        // Sinkronkan ke MySQL bila pengguna masuk dengan sesi PHP.
        if (isLoggedIn() && window.ARYABOOK_CSRF) {
            const body = new URLSearchParams();
            body.set('_csrf', window.ARYABOOK_CSRF);
            body.set('action', isSaved ? 'remove' : 'add');
            if (book.dbId) {
                body.set('book_id', String(book.dbId));
            } else {
                body.set('book_slug', String(book.id || ''));
            }
            if (!isSaved) body.set('status', status);
            fetch('api/koleksi.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            }).catch(function () {});
        }

        if (isLoggedIn()) {
            window.ARYABOOK_COLLECTION = updated;
            return !isSaved;
        }

        try {
            localStorage.setItem(COLLECTION_STORAGE_KEY, JSON.stringify(updated));
            return !isSaved;
        } catch (error) {
            return null;
        }
    }

    function mergeCollectionProgress(book, currentProgress) {
        const previousProgress = Number(typeof book === 'string' ? 0 : book.progress);
        const savedProgress = Number.isFinite(previousProgress)
            ? Math.min(100, Math.max(0, previousProgress))
            : 0;
        const progress = Math.max(savedProgress, currentProgress);
        let collectionStatus = typeof book === 'string' || !VALID_COLLECTION_STATUSES.includes(book.collectionStatus)
            ? 'ingin'
            : book.collectionStatus;
        if (progress >= 100) {
            collectionStatus = 'selesai';
        } else if (progress > 0) {
            collectionStatus = 'sedang';
        }
        return { progress: progress, collectionStatus: collectionStatus };
    }

    function setCollectionStatus(books, bookId, nextStatus) {
        if (!Array.isArray(books) || !VALID_COLLECTION_STATUSES.includes(nextStatus)) {
            return null;
        }
        let changed = false;
        const updated = books.map(function (item) {
            if (getBookId(item) !== bookId) return item;
            changed = true;
            const currentProgress = Number(typeof item === 'string' ? 0 : item.progress);
            const safeProgress = Number.isFinite(currentProgress)
                ? Math.min(100, Math.max(0, Math.round(currentProgress)))
                : 0;
            const nextProgress = nextStatus === 'selesai'
                ? 100
                : (nextStatus === 'ingin' ? 0 : safeProgress);
            if (typeof item === 'string') {
                return { id: item, collectionStatus: nextStatus, progress: nextProgress };
            }
            return Object.assign({}, item, { collectionStatus: nextStatus, progress: nextProgress });
        });
        return changed ? updated : null;
    }

    function readerFontSizeFromPreferences(saved) {
        if (saved && Number.isInteger(saved.sizePx) && saved.sizePx >= 16 && saved.sizePx <= 28) {
            return saved.sizePx;
        }
        if (saved && Number.isInteger(saved.sizeIndex) && saved.sizeIndex >= 0 && saved.sizeIndex <= 4) {
            return 18 + saved.sizeIndex;
        }
        return 20;
    }

    function adjustReaderFontSize(sizePx, direction) {
        const step = direction < 0 ? -2 : direction > 0 ? 2 : 0;
        const currentSize = Number.isInteger(sizePx) ? sizePx : 20;
        return Math.max(16, Math.min(28, currentSize + step));
    }

    function createBookFromCover(cover) {
        const coverClass = Array.from(cover.classList).find(function (name) {
            return /^cover-\d+$/.test(name);
        }) || 'cover-1';
        const book = {
            id: cover.dataset.id || createBookSlug(cover.dataset.title),
            title: cover.dataset.title,
            author: cover.dataset.author,
            year: cover.dataset.year,
            rating: cover.dataset.rating,
            synopsis: cover.dataset.synopsis,
            genre: cover.dataset.genre,
            pages: cover.dataset.pages,
            quote: cover.dataset.quote,
            quoteType: cover.dataset.quoteType || '',
            coverClass: coverClass,
            icon: cover.querySelector('i') ? cover.querySelector('i').className : 'fas fa-book'
        };
        if (cover.dataset.dbId) {
            book.dbId = Number(cover.dataset.dbId) || 0;
        }
        if (typeof cover.dataset.hasChapters === 'string') {
            book.hasChapters = cover.dataset.hasChapters === 'true';
        }
        if (cover.dataset.collectionStatus) {
            book.collectionStatus = cover.dataset.collectionStatus;
        }
        if (cover.dataset.akses) {
            book.akses = cover.dataset.akses;
        }
        return book;
    }

    function syncCollectionButton(button, isSaved, addLabel, removeLabel) {
        if (!button) return;
        button.replaceChildren();
        button.classList.toggle('in-collection', isSaved);
        const icon = document.createElement('i');
        icon.className = isSaved ? 'fas fa-check' : 'far fa-bookmark';
        icon.setAttribute('aria-hidden', 'true');
        const label = isSaved
            ? (removeLabel || ' Hapus dari Koleksi')
            : (addLabel || ' Ke Koleksi');
        button.append(icon, document.createTextNode(label));
        button.setAttribute('aria-pressed', String(isSaved));
    }

    window.PustakaPurnama = {
        readSession: readSession,
        isLoggedIn: isLoggedIn,
        canAccessBook: canAccessBook,
        getLoginUrl: getLoginUrl,
        renderLoginPrompt: renderLoginPrompt,
        createBookSlug: createBookSlug,
        hasReadableChapters: hasReadableChapters,
        syncReadButton: syncReadButton,
        openMembershipModal: openMembershipModal,
        readStoredCollection: readStoredCollection,
        isBookSaved: isBookSaved,
        toggleCollection: toggleCollection,
        mergeCollectionProgress: mergeCollectionProgress,
        setCollectionStatus: setCollectionStatus,
        readerFontSizeFromPreferences: readerFontSizeFromPreferences,
        adjustReaderFontSize: adjustReaderFontSize,
        createBookFromCover: createBookFromCover,
        syncCollectionButton: syncCollectionButton
    };

    function initActiveNav() {
        if (!window.matchMedia('(max-width: 768px)').matches) return;

        var nav = document.querySelector('.nav-links');
        var activeLink = nav && nav.querySelector('a.active');
        if (!activeLink) return;

        var navRect = nav.getBoundingClientRect();
        var activeRect = activeLink.getBoundingClientRect();
        var centeredOffset = nav.scrollLeft + activeRect.left - navRect.left -
            (nav.clientWidth - activeRect.width) / 2;
        nav.scrollLeft = Math.max(0, Math.min(centeredOffset, nav.scrollWidth - nav.clientWidth));
    }

    function init() {
        initActiveNav();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
