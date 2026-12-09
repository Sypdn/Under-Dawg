<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security.php';

$pageTitle = 'Katalog Bahan Kaos | ' . APP_NAME;
$activeNav = 'katalog';

$categoryFilter = trim((string)($_GET['kategori'] ?? ''));
$searchQuery = trim((string)($_GET['q'] ?? ''));

$sql = 'SELECT * FROM products WHERE is_active = 1';
$params = [];

if ($categoryFilter !== '') {
    $sql .= ' AND category = ?';
    $params[] = $categoryFilter;
}
if ($searchQuery !== '') {
    $sql .= ' AND (name LIKE ? OR fabric_spec LIKE ? OR description LIKE ?)';
    $like = '%' . $searchQuery . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$sql .= ' ORDER BY id ASC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = db()->query('SELECT DISTINCT category FROM products WHERE is_active = 1 ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="section-header">
    <div>
      <p class="mono-meta">KATALOG PRODUK &amp; SPESIFIKASI KAIN</p>
      <h1>Pilih Bahan Dasar Kaos</h1>
    </div>
  </div>

  <form method="get" action="<?= e(base_url('katalog.php')) ?>" class="card catalog-filter">
    <div class="form-row-2">
      <div class="field">
        <label for="filterKategori">Kategori Potongan</label>
        <select id="filterKategori" name="kategori">
          <option value="">Semua Kategori</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= e($cat) ?>" <?= $categoryFilter === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="filterCari">Cari Gramasi atau Jenis Kain</label>
        <div class="catalog-search-actions">
          <input type="text" id="filterCari" name="q" value="<?= e($searchQuery) ?>" placeholder="Contoh: Combed 24s, Heavyweight">
          <button type="submit" class="btn btn-ink">Saring</button>
        </div>
      </div>
    </div>
  </form>

  <?php if (empty($products)): ?>
    <div class="empty-state">
      <h2>Tidak ada produk yang cocok</h2>
      <p>Coba ubah kata kunci pencarian atau pilih kategori lain.</p>
      <a href="<?= e(base_url('katalog.php')) ?>" class="btn btn-outline">Tampilkan Semua Bahan</a>
    </div>
  <?php else: ?>
    <div class="grid-2">
      <?php foreach ($products as $prod): ?>
        <?php
          $colors = json_decode((string)$prod['colors_json'], true) ?: [];
          $sizes = json_decode((string)$prod['sizes_json'], true) ?: [];
        ?>
        <article class="product-card" id="prod-<?= (int)$prod['id'] ?>">
          <div>
            <div class="product-meta-row">
              <span><?= e($prod['category']) ?></span>
              <span class="gsm-pill-3d">GRAMASI <?= (int)$prod['gsm'] ?> GSM</span>
            </div>
            <h2 class="catalog-product-title"><?= e($prod['name']) ?></h2>
            <p class="mono-meta"><?= e($prod['fabric_spec']) ?></p>
            <p><?= e($prod['description']) ?></p>

            <div class="swatch-list" aria-label="Klik warna untuk pratinjau cepat">
              <?php foreach ($colors as $c): ?>
                <button
                  type="button"
                  class="swatch-dot"
                  data-swatch-hex="<?= e($c['hex'] ?? '#181715') ?>"
                  data-swatch-name="<?= e($c['name'] ?? '') ?>"
                  aria-label="Pilih warna <?= e($c['name'] ?? '') ?>"
                  title="Klik untuk pilih <?= e($c['name'] ?? '') ?>"></button>
              <?php endforeach; ?>
            </div>
          </div>

          <form method="post" action="<?= e(base_url('api/cart_action.php')) ?>" class="form-grid catalog-product-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_blank">
            <input type="hidden" name="product_id" value="<?= (int)$prod['id'] ?>">

            <div class="form-row-2">
              <div class="field">
                <label for="color-<?= (int)$prod['id'] ?>">Warna Kain</label>
                <select id="color-<?= (int)$prod['id'] ?>" name="shirt_color">
                  <?php foreach ($colors as $c): ?>
                    <option value="<?= e($c['hex'] ?? '#181715') ?>"><?= e($c['name'] ?? 'Hitam') ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="field">
                <label for="size-<?= (int)$prod['id'] ?>">Ukuran</label>
                <select id="size-<?= (int)$prod['id'] ?>" name="shirt_size">
                  <?php foreach ($sizes as $sz): ?>
                    <option value="<?= e($sz) ?>" <?= $sz === 'L' ? 'selected' : '' ?>><?= e($sz) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="catalog-product-summary">
              <div>
                <span class="mono-meta">Harga Satuan Polos</span>
                <div class="price-tag"><?= e(format_rupiah((int)$prod['base_price'])) ?></div>
              </div>
              <div class="catalog-product-actions">
                <button type="submit" class="btn btn-outline btn-sm">Tambah Polos</button>
                <a href="<?= e(base_url('editor.php?product=' . (int)$prod['id'])) ?>" class="btn btn-accent btn-sm">Buka di Studio</a>
              </div>
            </div>
          </form>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
