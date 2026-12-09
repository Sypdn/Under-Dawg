<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/pricing.php';

$pageTitle = 'Underdawg Kaos Studio | Sablon & Produksi Kaos Kustom';
$activeNav = 'home';

$products = db()->query('SELECT * FROM products WHERE is_active = 1 ORDER BY id ASC LIMIT 4')->fetchAll();
$prices = get_pricing_map();

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <section class="hero-workshop" aria-labelledby="heroHeading">
    <div class="hero-copy">
      <p class="hero-kicker">
        <span class="reg-crosshair" aria-hidden="true">+</span>
        <span>STUDIO PRODUKSI KAOS &amp; SABLON</span>
      </p>
      <h1 id="heroHeading">Cetak desainmu di atas katun pilihan dengan ukuran presisi.</h1>
      <p class="hero-lead">
        Atur posisi ilustrasi dan tipografi langsung pada pola kaos di browser, atau kirim berkas siap cetak 300 DPI untuk dikerjakan tim workshop kami secara satuan maupun lusinan.
      </p>
      <div class="hero-cta-row">
        <a href="<?= e(base_url('editor.php')) ?>" class="btn btn-accent">Buka Studio Desain</a>
        <a href="<?= e(base_url('kirim-gambar.php')) ?>" class="btn btn-outline">Unggah File Siap Cetak</a>
      </div>
    </div>

    <aside class="platen-workbench" id="platenWorkbench" aria-label="Simulasi Meja Cetak Sablon 3D">
      <div class="platen-topbar">
        <span>MEJA PLATEN 3D</span>
        <span id="platenTelemetry">SUDUT: +16&deg; / -14&deg; &bull; RAKET SIAP</span>
      </div>

      <div class="platen-viewport" id="platenViewport" role="img" aria-label="Simulasi 3D lapisan kaos, tinta, dan screen">
        <div class="platen-assembly" id="platenAssembly">
          <!-- Layer Z0: Papan Platen Kayu -->
          <div class="platen-layer platen-layer-board"></div>

          <!-- Layer Z1: Kaos Katun -->
          <div class="platen-layer platen-layer-garment">
            <svg class="platen-shirt-svg" viewBox="0 0 260 290" aria-hidden="true">
              <path class="platen-shirt-path" d="M88,18 Q130,38 172,18 L215,34 L252,92 L222,118 L198,94 L198,274 L62,274 L62,94 L38,118 L8,92 L45,34 Z" />
            </svg>
          </div>

          <!-- Layer Z2: Lapisan Tinta Plastisol -->
          <div class="platen-layer platen-layer-ink">
            <div class="platen-ink-badge" id="platenInkBadge">
              <img src="<?= e(base_url('assets/images/underdawg-logo.png')) ?>" alt="Cetakan Emblem Underdawg" width="96" height="96" fetchpriority="high">
            </div>
            <span class="platen-ink-caption">PLASTISOL 300 DPI</span>
          </div>

          <!-- Layer Z3: Bingkai Screen Mesh & Rakel -->
          <div class="platen-layer platen-layer-screen">
            <div class="platen-squeegee"></div>
          </div>
        </div>
      </div>

      <div class="platen-controls">
        <div class="platen-swatches" role="group" aria-label="Pilih warna kain pada simulasi 3D">
          <button type="button" class="platen-swatch-btn is-active" data-platen-color="#181715" aria-label="Kain Hitam Pekat" title="Hitam Pekat"></button>
          <button type="button" class="platen-swatch-btn" data-platen-color="#FAF8F4" aria-label="Kain Putih Kapas" title="Putih Kapas"></button>
          <button type="button" class="platen-swatch-btn" data-platen-color="#244235" aria-label="Kain Hijau Botol" title="Hijau Botol"></button>
          <button type="button" class="platen-swatch-btn" data-platen-color="#8F321E" aria-label="Kain Merah Bata" title="Merah Bata"></button>
        </div>

        <div class="platen-action-btns">
          <button type="button" class="btn btn-accent btn-sm" id="btnPlatenSqueegee">Tarik Rakel 3D</button>
          <button type="button" class="btn btn-outline btn-sm" id="btnPlatenExplode">Bedah Layer 3D</button>
        </div>
      </div>
    </aside>
  </section>

  <section class="spec-plate" aria-label="Spesifikasi Standar Workshop">
    <div class="spec-plate-top">
      <span>LEMBAR SPESIFIKASI TEKNIS WORKSHOP</span>
      <span>REG: 300 DPI &bull; <a href="<?= e(base_url('bantuan.php')) ?>">Panduan Persiapan File</a></span>
    </div>
    <ul class="spec-sheet-grid">
      <li>
        <span>Pilihan Kain</span>
        <strong>Combed 30s / 24s / Heavy 16s</strong>
      </li>
      <li>
        <span>Metode Sablon</span>
        <strong>DTF, Plastisol, Polyflex PU</strong>
      </li>
      <li>
        <span>Bidang Cetak</span>
        <strong>Logo Dada, A4, hingga A3</strong>
      </li>
      <li>
        <span>Format Berkas</span>
        <strong>PNG, SVG, PDF, JPG (Maks 15 MB)</strong>
      </li>
      <li>
        <span>Diskon Kuantitas</span>
        <strong>12 pcs (8%) s.d. 50 pcs (22%)</strong>
      </li>
    </ul>
  </section>

  <section class="section-block" aria-labelledby="katalogPilihanHeading">
    <div class="section-header">
      <div>
        <p class="mono-meta">BAHAN BAKU TERUKUR</p>
        <h2 id="katalogPilihanHeading">Pilihan Kain &amp; Potongan Dasar</h2>
      </div>
      <a href="<?= e(base_url('katalog.php')) ?>" class="btn btn-outline btn-sm">Lihat Semua Bahan</a>
    </div>

    <?php if (empty($products)): ?>
      <div class="empty-state">
        <h3>Katalog bahan belum tersedia</h3>
        <p>Silakan hubungi pengelola studio untuk pembaruan stok kain.</p>
      </div>
    <?php else: ?>
      <div class="grid-2">
        <?php foreach ($products as $prod): ?>
          <?php
            $colors = json_decode((string)$prod['colors_json'], true) ?: [];
            $sizes = json_decode((string)$prod['sizes_json'], true) ?: [];
          ?>
          <article class="product-card">
            <div>
              <div class="product-meta-row">
                <span><?= e($prod['category']) ?></span>
                <span class="gsm-pill-3d"><?= (int)$prod['gsm'] ?> GSM</span>
              </div>
              <h3 class="home-product-title"><?= e($prod['name']) ?></h3>
              <p class="mono-meta"><?= e($prod['fabric_spec']) ?></p>
              <p><?= e($prod['description']) ?></p>

              <div class="swatch-list" aria-label="Pilihan warna tersedia">
                <?php foreach ($colors as $c): ?>
                  <button
                    type="button"
                    class="swatch-dot"
                    data-swatch-hex="<?= e($c['hex'] ?? '#181715') ?>"
                    data-swatch-name="<?= e($c['name'] ?? '') ?>"
                    aria-label="Pilih warna <?= e($c['name'] ?? '') ?>"
                    title="<?= e($c['name'] ?? '') ?>"></button>
                <?php endforeach; ?>
                <span class="mono-meta">Ukuran: <?= e(implode(', ', $sizes)) ?></span>
              </div>
            </div>

            <div>
              <p class="price-tag"><?= e(format_rupiah((int)$prod['base_price'])) ?> <span class="mono-meta">/ kaos polos</span></p>
              <div class="card-actions">
                <a href="<?= e(base_url('editor.php?product=' . (int)$prod['id'])) ?>" class="btn btn-accent btn-sm">Desain di Studio</a>
                <a href="<?= e(base_url('katalog.php#prod-' . (int)$prod['id'])) ?>" class="btn btn-outline btn-sm">Pesan Polos</a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="section-block" aria-labelledby="metodeHeading">
    <div class="section-header">
      <div>
        <p class="mono-meta">PERBANDINGAN TEKNIK CETAK</p>
        <h2 id="metodeHeading">Pilih Jenis Tinta Sesuai Kebutuhan Desain</h2>
      </div>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Teknik Cetak</th>
            <th>Karakteristik Hasil</th>
            <th>Rekomendasi Desain</th>
            <th>Biaya Dasar Sablon</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><strong>DTF Film Transfer</strong></td>
            <td>Detail halus penuh warna, lapisan lentur mengikuti serat kain</td>
            <td>Ilustrasi gradasi, foto, atau desain banyak warna satuan</td>
            <td class="mono-meta"><?= e(format_rupiah($prices['method_dtf'] ?? 25000)) ?></td>
          </tr>
          <tr>
            <td><strong>Plastisol Screenprint</strong></td>
            <td>Tinta berbasis minyak pekat, tekstur doff solid, tahan cuci lama</td>
            <td>Merchandise brand, tipografi tegas, produksi komunitas 12+ pcs</td>
            <td class="mono-meta"><?= e(format_rupiah($prices['method_plastisol'] ?? 35000)) ?></td>
          </tr>
          <tr>
            <td><strong>Polyflex PU Cutting</strong></td>
            <td>Potongan lembaran vinyl tipis dengan tepi tajam tanpa serabut</td>
            <td>Nama, nomor punggung jersey, atau logo satu warna solid</td>
            <td class="mono-meta"><?= e(format_rupiah($prices['method_polyflex'] ?? 22000)) ?></td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
