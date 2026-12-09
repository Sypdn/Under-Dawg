<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';

$admin = require_admin();
$activeNav = 'admin';
$pageTitle = 'Meja Operator Admin | ' . APP_NAME;

$totalOrders = (int)db()->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$activeQueue = (int)db()->query("SELECT COUNT(*) FROM orders WHERE status IN ('menunggu_pembayaran','verifikasi_desain','proses_cetak','quality_control')")->fetchColumn();
$completedRevenue = (int)db()->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status NOT IN ('dibatalkan')")->fetchColumn();
$activeProducts = (int)db()->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn();

$recentOrders = db()->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 8')->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="container">
  <div class="section-header">
    <div>
      <p class="mono-meta">PANEL PENGELOLA WORKSHOP</p>
      <h1>Ringkasan Operasional Studio</h1>
    </div>
    <nav aria-label="Menu Admin" class="admin-nav">
      <a href="<?= e(base_url('admin/index.php')) ?>" class="btn btn-ink btn-sm">Ringkasan</a>
      <a href="<?= e(base_url('admin/pesanan.php')) ?>" class="btn btn-outline btn-sm">Antrean Pesanan</a>
      <a href="<?= e(base_url('admin/produk.php')) ?>" class="btn btn-outline btn-sm">Katalog Bahan</a>
      <a href="<?= e(base_url('admin/harga.php')) ?>" class="btn btn-outline btn-sm">Tarif Sablon</a>
      <a href="<?= e(base_url('admin/laporan.php')) ?>" class="btn btn-outline btn-sm">Laporan</a>
      <a href="<?= e(base_url('keluar.php')) ?>" class="btn btn-danger btn-sm">Keluar</a>
    </nav>
  </div>

  <div class="grid-4 admin-metrics">
    <div class="card">
      <span class="mono-meta">ANTREAN AKTIF</span>
      <p class="price-tag admin-metric-value admin-metric-highlight"><?= $activeQueue ?></p>
    </div>
    <div class="card">
      <span class="mono-meta">TOTAL PESANAN</span>
      <p class="price-tag admin-metric-value"><?= $totalOrders ?></p>
    </div>
    <div class="card">
      <span class="mono-meta">NILAI TRANSAKSI AKTIF</span>
      <p class="price-tag admin-metric-value admin-metric-revenue"><?= e(format_rupiah($completedRevenue)) ?></p>
    </div>
    <div class="card">
      <span class="mono-meta">MODEL KAOS AKTIF</span>
      <p class="price-tag admin-metric-value"><?= $activeProducts ?></p>
    </div>
  </div>

  <div class="section-header">
    <h2>Pesanan Masuk Terbaru</h2>
    <a href="<?= e(base_url('admin/pesanan.php')) ?>" class="btn btn-outline btn-sm">Kelola Semua Pesanan</a>
  </div>

  <?php if (empty($recentOrders)): ?>
    <div class="empty-state">
      <p>Belum ada pesanan tercatat dalam database.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kode Order</th>
            <th>Pelanggan</th>
            <th>Total</th>
            <th>Status</th>
            <th>Tanggal</th>
            <th>Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentOrders as $ord): ?>
            <tr>
              <td class="mono-meta"><strong><?= e($ord['order_code']) ?></strong></td>
              <td>
                <?= e($ord['customer_name']) ?>
                <div class="mono-meta"><?= e($ord['customer_phone']) ?></div>
              </td>
              <td><?= e(format_rupiah((int)$ord['total_amount'])) ?></td>
              <td><span class="status-chip status-<?= e($ord['status']) ?>"><?= e(status_label($ord['status'])) ?></span></td>
              <td class="mono-meta"><?= e($ord['created_at']) ?></td>
              <td><a href="<?= e(base_url('admin/pesanan.php?kode=' . urlencode($ord['order_code']))) ?>" class="btn btn-outline btn-sm">Perbarui</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
