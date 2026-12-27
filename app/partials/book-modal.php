<?php
declare(strict_types=1);

$collectionLabel = $collectionLabel ?? 'Ke Koleksi';
$collectionPressed = $collectionPressed ?? 'false';
?>
<dialog id="bookModal" class="book-modal" aria-labelledby="bookModalTitle">
  <div class="modal-content">
    <button class="modal-close" type="button" aria-label="Tutup detail buku">&#215;</button>
    <div class="modal-cover"><i aria-hidden="true"></i></div>
    <div class="modal-details">
      <h2 id="bookModalTitle" class="modal-title"></h2>
      <div class="modal-author"></div>
      <div class="modal-meta">
        <span class="modal-year"></span>
        <span class="modal-rating"></span>
        <span class="modal-pages"></span>
      </div>
      <div class="modal-genre"></div>
      <div class="modal-actions">
        <button class="btn-read" type="button" disabled><i class="fas fa-book-reader" aria-hidden="true"></i> Isi bab belum tersedia</button>
        <button class="btn-collection" type="button" aria-pressed="<?= e($collectionPressed) ?>"><i class="far fa-bookmark" aria-hidden="true"></i> <?= e($collectionLabel) ?></button>
        <a class="btn-detail" href="buku.php"><i class="fas fa-arrow-right" aria-hidden="true"></i> Lihat detail</a>
      </div>
      <div class="modal-synopsis"></div>
      <div class="modal-quote">
        <small class="modal-quote-type"></small>
        <span class="modal-quote-text"></span>
      </div>
      <p class="collection-feedback" role="status" aria-live="polite"></p>
    </div>
  </div>
</dialog>
