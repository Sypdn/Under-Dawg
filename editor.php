<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/pricing.php';

$pageTitle = 'Studio Desain Kaos Interaktif | ' . APP_NAME;
$activeNav = 'editor';
$extraScripts = ['assets/js/studio-canvas.js'];

$products = db()->query('SELECT * FROM products WHERE is_active = 1 ORDER BY id ASC')->fetchAll();
$requestedId = (int)($_GET['product'] ?? 0);
$selectedProduct = $products[0] ?? [
    'id' => 1,
    'name' => 'Underdawg Core Combed 24s',
    'fabric_spec' => '100% Cotton Combed 24s, Jahit Rantai',
    'gsm' => 185,
    'base_price' => 68000,
    'colors_json' => '[{"name":"Hitam Pekat","hex":"#181715"},{"name":"Putih Kapas","hex":"#FAF8F4"}]',
    'sizes_json' => '["S","M","L","XL","XXL"]',
];

foreach ($products as $p) {
    if ((int)$p['id'] === $requestedId) {
        $selectedProduct = $p;
        break;
    }
}

$pricingMap = get_pricing_map();
$productsMeta = array_map(static fn(array $p): array => [
    'id' => (int)$p['id'],
    'name' => (string)$p['name'],
    'fabric_spec' => (string)($p['fabric_spec'] ?? ''),
    'gsm' => (int)($p['gsm'] ?? 185),
    'base_price' => (int)$p['base_price'],
], $products);

$studioConfig = [
    'defaultProductId' => (int)$selectedProduct['id'],
    'defaultBasePrice' => (int)$selectedProduct['base_price'],
    'defaultColor' => '#181715',
    'products' => $productsMeta,
    'pricing' => $pricingMap,
    'saveEndpoint' => base_url('api/save_design.php'),
    'cartUrl' => base_url('keranjang.php'),
];

$swatches = [
    ['name' => 'Hitam Pekat', 'hex' => '#181715'],
    ['name' => 'Putih Kapas', 'hex' => '#FAF8F4'],
    ['name' => 'Krem Gading', 'hex' => '#E5DCCB'],
    ['name' => 'Hijau Botol', 'hex' => '#244235'],
    ['name' => 'Navy Tua', 'hex' => '#1D2939'],
    ['name' => 'Merah Bata', 'hex' => '#8F321E'],
];

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="section-header">
    <div>
      <p class="mono-meta">CANVAS MOCKUP &amp; KALKULATOR CETAK</p>
      <h1>Studio Desain Kaos</h1>
    </div>
    <p class="mono-meta">Geser teks atau gambar langsung di bidang cetak kaos</p>
  </div>

  <div id="studioFeedback" role="status" aria-live="polite"></div>

  <div class="studio-layout">
    <!-- Panel Kiri: Spesifikasi Pakaian & Sablon -->
    <section class="studio-panel" aria-label="Pengaturan Bahan dan Sablon">
      <h2 class="studio-panel-title">1. Spesifikasi Pakaian</h2>

      <div class="field">
        <label for="studioProduct">Model &amp; Jenis Kain</label>
        <select id="studioProduct">
          <?php foreach ($products as $prod): ?>
            <option
              value="<?= (int)$prod['id'] ?>"
              data-price="<?= (int)$prod['base_price'] ?>"
              <?= (int)$prod['id'] === (int)$selectedProduct['id'] ? 'selected' : '' ?>>
              <?= e($prod['name']) ?> (<?= e(format_rupiah((int)$prod['base_price'])) ?>)
            </option>
          <?php endforeach; ?>
        </select>
        <span class="mono-meta" id="studioFabricMeta"><?= e((string)($selectedProduct['fabric_spec'] ?? '')) ?> (<?= (int)($selectedProduct['gsm'] ?? 185) ?> GSM)</span>
      </div>

      <div class="field">
        <label>Warna Kain</label>
        <div class="color-picker-row">
          <?php foreach ($swatches as $idx => $sw): ?>
            <button
              type="button"
              class="color-btn <?= $idx === 0 ? 'is-selected' : '' ?>"
              data-shirt-color="<?= e($sw['hex']) ?>"
              aria-label="Pilih warna <?= e($sw['name']) ?>"
              title="<?= e($sw['name']) ?>"></button>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="form-row-2">
        <div class="field">
          <label for="studioShirtSize">Ukuran Baju</label>
          <select id="studioShirtSize">
            <option value="S">S</option>
            <option value="M">M</option>
            <option value="L" selected>L</option>
            <option value="XL">XL</option>
            <option value="XXL">XXL (+Rp 10rb)</option>
          </select>
        </div>

        <div class="field">
          <label for="studioQty">Jumlah (Pcs)</label>
          <input type="number" id="studioQty" min="1" max="500" value="1">
        </div>
      </div>

      <div class="field">
        <label for="studioPrintMethod">Teknik Sablon</label>
        <select id="studioPrintMethod">
          <option value="DTF" selected>DTF Film Transfer (Full Color)</option>
          <option value="PLASTISOL">Plastisol Screenprint (Manual)</option>
          <option value="POLYFLEX">Polyflex PU Cutting</option>
          <option value="POLOS">Tanpa Sablon (Kaos Polos)</option>
        </select>
      </div>

      <div class="field">
        <label for="studioPrintSize">Ukuran Bidang Cetak</label>
        <select id="studioPrintSize">
          <option value="DADA">Logo Dada (10 x 10 cm)</option>
          <option value="A4" selected>Standar A4 (21 x 29 cm)</option>
          <option value="A3">Besar A3 (29 x 42 cm)</option>
          <option value="DUO">Depan + Belakang</option>
        </select>
      </div>
    </section>

    <!-- Area Tengah: Kanvas Interaktif dengan 3D Garment Turn & Inspection -->
    <section class="studio-stage" aria-label="Area Pratinjau Desain">
      <div class="studio-toolbar-top">
        <div class="segmented-group" role="group" aria-label="Sisi Kaos">
          <button type="button" class="seg-btn is-active" data-side="front">Sisi Depan</button>
          <button type="button" class="seg-btn" data-side="back">Sisi Belakang</button>
        </div>
        <div class="studio-toolbar-actions">
          <button type="button" id="btnToggle3dInspect" class="btn btn-outline btn-sm">Putar 3D</button>
          <button type="button" id="btnDownloadMockup" class="btn btn-outline btn-sm">Unduh Mockup PNG</button>
        </div>
      </div>

      <div class="canvas-frame" id="canvasFrame">
        <div class="canvas-3d-inner" id="canvas3dInner">
          <canvas id="tshirtCanvas" width="500" height="560" aria-label="Kanvas pratinjau desain kaos"></canvas>
        </div>
      </div>

      <p class="mono-meta">Garis putus-putus merah menandakan batas area sablon aktif.</p>
    </section>

    <!-- Panel Kanan: Elemen Desain & Ringkasan Harga -->
    <section class="studio-panel" aria-label="Kontrol Lapisan dan Harga">
      <h2 class="studio-panel-title">2. Tambah Elemen Desain</h2>

      <div class="field">
        <label for="studioImageUpload">Unggah Gambar / Logo (PNG, JPG, SVG)</label>
        <input type="file" id="studioImageUpload" accept="image/png,image/jpeg,image/webp,image/svg+xml">
      </div>

      <div class="field">
        <label for="layerTextInput">Teks pada Kaos</label>
        <input type="text" id="layerTextInput" value="UNDERDAWG" maxlength="40">
      </div>

      <div class="form-row-2">
        <div class="field">
          <label for="layerTextFont">Gaya Huruf</label>
          <select id="layerTextFont">
            <option value="sans-serif">Sans Tegas</option>
            <option value="serif">Serif Editorial</option>
            <option value="monospace">Monospace Teknis</option>
          </select>
        </div>

        <div class="field">
          <label for="layerTextColor">Warna Teks</label>
          <input type="color" id="layerTextColor" value="#FAF8F4" class="studio-text-color">
        </div>
      </div>

      <button type="button" id="btnAddTextLayer" class="btn btn-outline btn-sm">+ Tambah Lapisan Teks</button>

      <div class="form-row-2">
        <div class="field">
          <label for="layerScaleRange">Skala Ukuran</label>
          <input type="range" id="layerScaleRange" min="0.4" max="2.2" step="0.05" value="1">
        </div>
        <div class="field">
          <label for="layerRotateRange">Rotasi Sudut</label>
          <input type="range" id="layerRotateRange" min="-180" max="180" step="5" value="0">
        </div>
      </div>

      <div class="studio-layer-actions">
        <button type="button" id="btnCenterLayer" class="btn btn-outline btn-sm studio-layer-center">Rata Tengah</button>
        <button type="button" id="btnDeleteLayer" class="btn btn-danger btn-sm">Hapus Elemen</button>
      </div>

      <div>
        <p class="mono-meta studio-layer-heading">Daftar Lapisan Aktif:</p>
        <ul id="studioLayerList" class="layer-list"></ul>
      </div>

      <div class="studio-price-summary">
        <div class="studio-price-row">
          <span>Harga Satuan:</span>
          <strong id="studioUnitPrice">Rp 103.000</strong>
        </div>
        <div class="studio-price-row studio-price-row-total">
          <span>Estimasi Total:</span>
          <strong id="studioTotalPrice" class="studio-price-total">Rp 103.000</strong>
        </div>
        <p id="studioDiscountNote" class="mono-meta studio-discount-note">Pesan minimal 12 pcs untuk diskon lusinan 8%</p>

        <button type="button" id="btnSaveToCart" class="btn btn-accent btn-block">Simpan &amp; Masukkan Keranjang</button>
      </div>
    </section>
  </div>
</div>

<script type="application/json" id="studioConfig"><?= json_encode($studioConfig, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
