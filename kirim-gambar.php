<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security.php';

$pageTitle = 'Kirim File Siap Cetak | ' . APP_NAME;
$activeNav = 'kirim';

$products = db()->query('SELECT * FROM products WHERE is_active = 1 ORDER BY id ASC')->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="section-header">
    <div>
      <p class="mono-meta">ALUR PRODUKSI ARTWORK FINAL</p>
      <h1>Kirim File Siap Cetak</h1>
    </div>
  </div>

  <div class="grid-2 upload-layout">
    <form method="post" action="<?= e(base_url('api/upload_custom.php')) ?>" enctype="multipart/form-data" class="card card-elevated form-grid">
      <?= csrf_field() ?>

      <div class="field">
        <label for="artworkFile">Pilih Berkas Desain (PNG, JPG, WEBP, SVG, atau PDF)</label>
        <div class="dropzone" id="artworkDropzone">
          <p class="dropzone-instructions">Tarik berkas ke kotak ini atau pilih dari perangkat</p>
          <p class="mono-meta dropzone-recommendation">Maksimum 15 MB &bull; Disarankan 300 DPI dengan latar transparan</p>
          <input type="file" id="artworkFile" name="artwork_file" accept=".png,.jpg,.jpeg,.webp,.svg,.pdf" required>
          <p id="fileSelectionInfo" class="mono-meta file-selection-info"></p>
        </div>
      </div>

      <div class="field">
        <label for="uploadProductId">Bahan Kaos Tujuan</label>
        <select id="uploadProductId" name="product_id" required>
          <?php foreach ($products as $p): ?>
            <option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?> (<?= e(format_rupiah((int)$p['base_price'])) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-row-2">
        <div class="field">
          <label for="uploadShirtColor">Warna Kain</label>
          <select id="uploadShirtColor" name="shirt_color">
            <option value="#181715">Hitam Pekat</option>
            <option value="#FAF8F4">Putih Kapas</option>
            <option value="#E5DCCB">Krem Gading</option>
            <option value="#244235">Hijau Botol</option>
            <option value="#1D2939">Navy Tua</option>
          </select>
        </div>

        <div class="field">
          <label for="uploadShirtSize">Ukuran Kaos</label>
          <select id="uploadShirtSize" name="shirt_size">
            <option value="S">S</option>
            <option value="M">M</option>
            <option value="L" selected>L</option>
            <option value="XL">XL</option>
            <option value="XXL">XXL</option>
          </select>
        </div>
      </div>

      <div class="form-row-2">
        <div class="field">
          <label for="uploadPrintMethod">Teknik Sablon</label>
          <select id="uploadPrintMethod" name="print_method">
            <option value="DTF">DTF Film Transfer</option>
            <option value="PLASTISOL">Plastisol Screenprint</option>
            <option value="POLYFLEX">Polyflex PU Cutting</option>
          </select>
        </div>

        <div class="field">
          <label for="uploadPrintSize">Ukuran Area Sablon</label>
          <select id="uploadPrintSize" name="print_size">
            <option value="DADA">Logo Dada (10 x 10 cm)</option>
            <option value="A4" selected>Standar A4 (21 x 29 cm)</option>
            <option value="A3">Besar A3 (29 x 42 cm)</option>
            <option value="DUO">Depan + Belakang</option>
          </select>
        </div>
      </div>

      <div class="field">
        <label for="uploadQuantity">Jumlah Pesanan (Pcs)</label>
        <input type="number" id="uploadQuantity" name="quantity" min="1" max="500" value="1" required>
      </div>

      <div class="field">
        <label for="uploadNotes">Catatan Posisi Cetak untuk Operator</label>
        <textarea id="uploadNotes" name="notes" placeholder="Contoh: Posisi tengah dada, jarak 7 cm di bawah rib kerah, tanpa background kotak."></textarea>
      </div>

      <button type="submit" class="btn btn-accent btn-block">Unggah Berkas &amp; Masukkan Keranjang</button>
    </form>

    <aside class="card">
      <h2 class="upload-checklist-title">Daftar Periksa Sebelum Mengunggah</h2>
      <ul class="spec-sheet-list">
        <li>
          <span>Resolusi Gambar</span>
          <strong>Minimal 300 DPI pada skala cetak 1:1</strong>
        </li>
        <li>
          <span>Latar Belakang</span>
          <strong>PNG transparan (kecuali cetak blok kotak)</strong>
        </li>
        <li>
          <span>Garis Tipis / Font</span>
          <strong>Tebal garis minimal 1 mm agar tinta menempel kuat</strong>
        </li>
        <li>
          <span>Konversi Font Vektor</span>
          <strong>Create Outlines / Convert to Curves untuk SVG/PDF</strong>
        </li>
      </ul>
      <p class="mono-meta">
        Setiap berkas yang masuk akan diperiksa oleh tim pra-cetak sebelum proses sablon dimulai.
      </p>
    </aside>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
