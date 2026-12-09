<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';

require_admin();

$rawFrom = trim((string)($_GET['dari'] ?? ''));
$rawTo = trim((string)($_GET['sampai'] ?? ''));
$fromDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawFrom) ? $rawFrom : date('Y-m-01');
$toDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawTo) ? $rawTo : date('Y-m-d');

$stmt = db()->prepare(
    "SELECT order_code, customer_name, customer_email, status, subtotal, shipping_cost, total_amount, created_at
     FROM orders
     WHERE DATE(created_at) BETWEEN ? AND ?
     ORDER BY created_at DESC"
);
$stmt->execute([$fromDate, $toDate]);
$rows = $stmt->fetchAll();

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-underdawg-' . $fromDate . '-sd-' . $toDate . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Kode Order', 'Pelanggan', 'Email', 'Status', 'Subtotal', 'Ongkir', 'Total', 'Tanggal']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['order_code'],
            $r['customer_name'],
            $r['customer_email'],
            status_label($r['status']),
            $r['subtotal'],
            $r['shipping_cost'],
            $r['total_amount'],
            $r['created_at'],
        ]);
    }
    fclose($out);
    exit;
}

$totalGross = 0;
foreach ($rows as $r) {
    if ($r['status'] !== 'dibatalkan') {
        $totalGross += (int)$r['total_amount'];
    }
}

$activeNav = 'admin';
$pageTitle = 'Laporan Penjualan & Produksi | ' . APP_NAME;
require __DIR__ . '/../includes/header.php';
?>

<div class="container">
  <div class="section-header">
    <div>
      <p class="mono-meta">REKAPITULASI TRANSAKSI STUDIO</p>
      <h1>Laporan Produksi &amp; Penjualan</h1>
    </div>
    <nav aria-label="Menu Admin" class="admin-nav">
      <a href="<?= e(base_url('admin/index.php')) ?>" class="btn btn-outline btn-sm">Ringkasan</a>
      <a href="<?= e(base_url('admin/pesanan.php')) ?>" class="btn btn-outline btn-sm">Antrean Pesanan</a>
      <a href="<?= e(base_url('admin/produk.php')) ?>" class="btn btn-outline btn-sm">Katalog Bahan</a>
      <a href="<?= e(base_url('admin/harga.php')) ?>" class="btn btn-outline btn-sm">Tarif Sablon</a>
      <a href="<?= e(base_url('admin/laporan.php')) ?>" class="btn btn-ink btn-sm">Laporan</a>
    </nav>
  </div>

  <form method="get" action="<?= e(base_url('admin/laporan.php')) ?>" class="card report-filter">
    <div class="form-row-2">
      <div class="field">
        <label for="repFrom">Dari Tanggal</label>
        <input type="date" id="repFrom" name="dari" value="<?= e($fromDate) ?>">
      </div>
      <div class="field">
        <label for="repTo">Sampai Tanggal</label>
        <div class="report-filter-actions">
          <input type="date" id="repTo" name="sampai" value="<?= e($toDate) ?>" class="report-end-date">
          <button type="submit" class="btn btn-ink">Tampilkan</button>
          <a href="<?= e(base_url('admin/laporan.php?dari=' . urlencode($fromDate) . '&sampai=' . urlencode($toDate) . '&export=csv')) ?>" class="btn btn-outline">Unduh CSV</a>
        </div>
      </div>
    </div>
  </form>

  <div class="card report-total-card">
    <span class="mono-meta">TOTAL PENDAPATAN PERIODE TERPILIH (NON-BATAL)</span>
    <p class="price-tag report-total-value"><?= e(format_rupiah($totalGross)) ?></p>
  </div>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <p>Tidak ada transaksi pada rentang tanggal tersebut.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kode Order</th>
            <th>Pelanggan</th>
            <th>Status</th>
            <th>Total</th>
            <th>Waktu Masuk</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="mono-meta"><strong><?= e($r['order_code']) ?></strong></td>
              <td><?= e($r['customer_name']) ?></td>
              <td><span class="status-chip status-<?= e($r['status']) ?>"><?= e(status_label($r['status'])) ?></span></td>
              <td><?= e(format_rupiah((int)$r['total_amount'])) ?></td>
              <td class="mono-meta"><?= e($r['created_at']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
