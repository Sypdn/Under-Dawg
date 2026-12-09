<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';

require_admin();
$activeNav = 'admin';
$pageTitle = 'Pengaturan Tarif Sablon | ' . APP_NAME;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['save_pricing'] ?? '') === '1') {
    require_csrf();
    $amounts = $_POST['amounts'] ?? [];
    if (is_array($amounts)) {
        $stmt = db()->prepare('UPDATE pricing_rules SET amount = ? WHERE id = ?');
        foreach ($amounts as $id => $val) {
            $stmt->execute([max(0, (int)$val), (int)$id]);
        }
        set_flash('success', 'Tarif sablon dan biaya tambahan berhasil diperbarui.');
    }
    redirect('admin/harga.php');
}

$rules = db()->query('SELECT * FROM pricing_rules ORDER BY id ASC')->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="container">
  <div class="section-header">
    <div>
      <p class="mono-meta">KALKULATOR HARGA STUDIO</p>
      <h1>Tarif Teknik &amp; Area Sablon</h1>
    </div>
    <nav aria-label="Menu Admin" class="admin-nav">
      <a href="<?= e(base_url('admin/index.php')) ?>" class="btn btn-outline btn-sm">Ringkasan</a>
      <a href="<?= e(base_url('admin/pesanan.php')) ?>" class="btn btn-outline btn-sm">Antrean Pesanan</a>
      <a href="<?= e(base_url('admin/produk.php')) ?>" class="btn btn-outline btn-sm">Katalog Bahan</a>
      <a href="<?= e(base_url('admin/harga.php')) ?>" class="btn btn-ink btn-sm">Tarif Sablon</a>
      <a href="<?= e(base_url('admin/laporan.php')) ?>" class="btn btn-outline btn-sm">Laporan</a>
    </nav>
  </div>

  <form method="post" action="<?= e(base_url('admin/harga.php')) ?>" class="card card-elevated">
    <?= csrf_field() ?>
    <input type="hidden" name="save_pricing" value="1">

    <div class="table-wrap pricing-table">
      <table>
        <thead>
          <tr>
            <th>Komponen Biaya</th>
            <th>Keterangan</th>
            <th>Nominal (Rp)</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rules as $r): ?>
            <tr>
              <td>
                <strong><?= e($r['rule_label']) ?></strong>
                <div class="mono-meta"><?= e($r['rule_key']) ?></div>
              </td>
              <td><?= e($r['description']) ?></td>
              <td>
                <label for="rule-<?= (int)$r['id'] ?>" class="skip-link"><?= e($r['rule_label']) ?></label>
                <input
                  type="number"
                  id="rule-<?= (int)$r['id'] ?>"
                  name="amounts[<?= (int)$r['id'] ?>]"
                  value="<?= (int)$r['amount'] ?>"
                  min="0"
                  step="500"
                  class="pricing-input">
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <button type="submit" class="btn btn-accent">Simpan Seluruh Tarif</button>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
