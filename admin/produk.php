<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';

require_admin();
$activeNav = 'admin';
$pageTitle = 'Kelola Katalog Bahan | ' . APP_NAME;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'create') {
        $name = trim((string)($_POST['name'] ?? ''));
        $category = trim((string)($_POST['category'] ?? 'Kaos Reguler'));
        $fabricSpec = trim((string)($_POST['fabric_spec'] ?? ''));
        $gsm = max(100, min(500, (int)($_POST['gsm'] ?? 185)));
        $basePrice = max(10000, (int)($_POST['base_price'] ?? 65000));
        $description = trim((string)($_POST['description'] ?? ''));

        if ($name !== '' && $fabricSpec !== '') {
            $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-')) . '-' . bin2hex(random_bytes(3));
            $defaultColors = '[{"name":"Hitam Pekat","hex":"#181715"},{"name":"Putih Kapas","hex":"#FAF8F4"}]';
            $defaultSizes = '["S","M","L","XL","XXL"]';

            $stmt = db()->prepare(
                'INSERT INTO products (slug, name, category, fabric_spec, gsm, base_price, colors_json, sizes_json, description, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
            );
            $stmt->execute([$slug, $name, $category, $fabricSpec, $gsm, $basePrice, $defaultColors, $defaultSizes, $description]);
            set_flash('success', 'Model bahan kaos baru ditambahkan.');
        }
        redirect('admin/produk.php');
    }

    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = db()->prepare('UPDATE products SET is_active = 1 - is_active WHERE id = ?');
        $stmt->execute([$id]);
        set_flash('success', 'Status ketersediaan produk diperbarui.');
        redirect('admin/produk.php');
    }

    if ($action === 'update_price') {
        $id = (int)($_POST['id'] ?? 0);
        $basePrice = max(10000, (int)($_POST['base_price'] ?? 65000));
        $stmt = db()->prepare('UPDATE products SET base_price = ? WHERE id = ?');
        $stmt->execute([$basePrice, $id]);
        set_flash('success', 'Harga dasar bahan berhasil diubah.');
        redirect('admin/produk.php');
    }
}

$products = db()->query('SELECT * FROM products ORDER BY id ASC')->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="container">
  <div class="section-header">
    <div>
      <p class="mono-meta">MANAJEMEN STOK &amp; MODEL KAIN</p>
      <h1>Katalog Bahan Kaos</h1>
    </div>
    <nav aria-label="Menu Admin" class="admin-nav">
      <a href="<?= e(base_url('admin/index.php')) ?>" class="btn btn-outline btn-sm">Ringkasan</a>
      <a href="<?= e(base_url('admin/pesanan.php')) ?>" class="btn btn-outline btn-sm">Antrean Pesanan</a>
      <a href="<?= e(base_url('admin/produk.php')) ?>" class="btn btn-ink btn-sm">Katalog Bahan</a>
      <a href="<?= e(base_url('admin/harga.php')) ?>" class="btn btn-outline btn-sm">Tarif Sablon</a>
      <a href="<?= e(base_url('admin/laporan.php')) ?>" class="btn btn-outline btn-sm">Laporan</a>
    </nav>
  </div>

  <div class="layout-admin-products">
    <form method="post" action="<?= e(base_url('admin/produk.php')) ?>" class="card card-elevated form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <h2 class="admin-product-form-title">Tambah Model Bahan Baru</h2>

      <div class="field">
        <label for="pName">Nama Model Pakaian</label>
        <input type="text" id="pName" name="name" required placeholder="Contoh: Underdawg Heavy 20s">
      </div>

      <div class="form-row-2">
        <div class="field">
          <label for="pCat">Kategori</label>
          <select id="pCat" name="category">
            <option value="Kaos Reguler">Kaos Reguler</option>
            <option value="Kaos Oversize">Kaos Oversize</option>
            <option value="Outerwear">Outerwear</option>
          </select>
        </div>
        <div class="field">
          <label for="pGsm">Gramasi (GSM)</label>
          <input type="number" id="pGsm" name="gsm" value="200" min="100" max="500" required>
        </div>
      </div>

      <div class="field">
        <label for="pSpec">Spesifikasi Kain &amp; Jahitan</label>
        <input type="text" id="pSpec" name="fabric_spec" required placeholder="100% Cotton Combed 20s, Jahit Rantai">
      </div>

      <div class="field">
        <label for="pPrice">Harga Dasar Kaos Polos (Rp)</label>
        <input type="number" id="pPrice" name="base_price" value="75000" min="10000" step="1000" required>
      </div>

      <div class="field">
        <label for="pDesc">Deskripsi Singkat</label>
        <textarea id="pDesc" name="description" required></textarea>
      </div>

      <button type="submit" class="btn btn-accent btn-block">Simpan Model Baru</button>
    </form>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Model &amp; Spec</th>
            <th>Harga Dasar</th>
            <th>Status</th>
            <th>Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
            <tr>
              <td>
                <strong><?= e($p['name']) ?></strong>
                <div class="mono-meta"><?= e($p['category']) ?> &bull; <?= (int)$p['gsm'] ?> GSM</div>
              </td>
              <td>
                <form method="post" action="<?= e(base_url('admin/produk.php')) ?>" class="admin-product-price-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_price">
                  <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                  <label for="bp-<?= (int)$p['id'] ?>" class="skip-link">Harga</label>
                  <input type="number" id="bp-<?= (int)$p['id'] ?>" name="base_price" value="<?= (int)$p['base_price'] ?>" step="1000" class="admin-product-price-input">
                  <button type="submit" class="btn btn-outline btn-sm">Simpan</button>
                </form>
              </td>
              <td>
                <span class="status-chip <?= (int)$p['is_active'] === 1 ? 'status-selesai' : 'status-dibatalkan' ?>">
                  <?= (int)$p['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                </span>
              </td>
              <td>
                <form method="post" action="<?= e(base_url('admin/produk.php')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                  <button type="submit" class="btn btn-outline btn-sm"><?= (int)$p['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
