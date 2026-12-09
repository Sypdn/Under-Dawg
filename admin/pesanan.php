<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/upload_security.php';

require_admin();
$activeNav = 'admin';
$pageTitle = 'Kelola Pesanan Produksi | ' . APP_NAME;

$allowedStatuses = [
    'menunggu_pembayaran',
    'verifikasi_desain',
    'proses_cetak',
    'quality_control',
    'dikirim',
    'selesai',
    'dibatalkan',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['update_order'] ?? '') === '1') {
    require_csrf();
    $orderId = (int)($_POST['order_id'] ?? 0);
    $newStatus = (string)($_POST['status'] ?? '');
    $courier = trim((string)($_POST['courier'] ?? ''));
    $tracking = trim((string)($_POST['tracking_number'] ?? ''));
    $logNote = trim((string)($_POST['log_note'] ?? ''));

    if ($orderId > 0 && in_array($newStatus, $allowedStatuses, true)) {
        $proofFilename = null;
        if (!empty($_FILES['proof_file']['name'])) {
            $up = process_secure_artwork_upload($_FILES['proof_file'], 'proofs');
            if ($up['ok']) {
                $proofFilename = $up['stored_filename'];
            } else {
                set_flash('error', (string)$up['error']);
                redirect('admin/pesanan.php');
            }
        }

        if ($proofFilename !== null) {
            $stmt = db()->prepare('UPDATE orders SET status = ?, courier = ?, tracking_number = ?, proof_path = ? WHERE id = ?');
            $stmt->execute([$newStatus, $courier, $tracking, $proofFilename, $orderId]);
        } else {
            $stmt = db()->prepare('UPDATE orders SET status = ?, courier = ?, tracking_number = ? WHERE id = ?');
            $stmt->execute([$newStatus, $courier, $tracking, $orderId]);
        }

        $noteToSave = $logNote !== '' ? $logNote : ('Status diperbarui menjadi ' . status_label($newStatus) . '.');
        $stmtLog = db()->prepare('INSERT INTO order_logs (order_id, status, note) VALUES (?, ?, ?)');
        $stmtLog->execute([$orderId, $newStatus, $noteToSave]);

        set_flash('success', 'Status pesanan berhasil diperbarui.');
        redirect('admin/pesanan.php');
    }
}

$statusFilter = trim((string)($_GET['status'] ?? ''));
$codeFilter = trim((string)($_GET['kode'] ?? ''));

$sql = 'SELECT * FROM orders WHERE 1=1';
$params = [];
if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $sql .= ' AND status = ?';
    $params[] = $statusFilter;
}
if ($codeFilter !== '') {
    $sql .= ' AND (order_code LIKE ? OR customer_name LIKE ?)';
    $params[] = '%' . $codeFilter . '%';
    $params[] = '%' . $codeFilter . '%';
}
$sql .= ' ORDER BY created_at DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="container">
  <div class="section-header">
    <div>
      <p class="mono-meta">MEJA PRODUKSI &amp; VERIFIKASI FILE</p>
      <h1>Antrean Pesanan</h1>
    </div>
    <nav aria-label="Menu Admin" class="admin-nav">
      <a href="<?= e(base_url('admin/index.php')) ?>" class="btn btn-outline btn-sm">Ringkasan</a>
      <a href="<?= e(base_url('admin/pesanan.php')) ?>" class="btn btn-ink btn-sm">Antrean Pesanan</a>
      <a href="<?= e(base_url('admin/produk.php')) ?>" class="btn btn-outline btn-sm">Katalog Bahan</a>
      <a href="<?= e(base_url('admin/harga.php')) ?>" class="btn btn-outline btn-sm">Tarif Sablon</a>
      <a href="<?= e(base_url('admin/laporan.php')) ?>" class="btn btn-outline btn-sm">Laporan</a>
    </nav>
  </div>

  <form method="get" action="<?= e(base_url('admin/pesanan.php')) ?>" class="card order-filter">
    <div class="form-row-2">
      <div class="field">
        <label for="filterStatus">Saring Status Produksi</label>
        <select id="filterStatus" name="status">
          <option value="">Semua Status</option>
          <?php foreach ($allowedStatuses as $st): ?>
            <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e(status_label($st)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="filterKode">Cari Kode Order / Nama Pemesan</label>
        <div class="order-filter-actions">
          <input type="text" id="filterKode" name="kode" value="<?= e($codeFilter) ?>" placeholder="UDW-2026-...">
          <button type="submit" class="btn btn-ink">Saring</button>
        </div>
      </div>
    </div>
  </form>

  <?php if (empty($orders)): ?>
    <div class="empty-state">
      <p>Tidak ada pesanan pada filter saat ini.</p>
    </div>
  <?php else: ?>
    <div class="form-grid">
      <?php foreach ($orders as $ord): ?>
        <?php
          $stmtItems = db()->prepare(
              'SELECT oi.*, d.design_code, u.upload_code, u.original_filename
               FROM order_items oi
               LEFT JOIN designs d ON oi.design_id = d.id
               LEFT JOIN custom_uploads u ON oi.upload_id = u.id
               WHERE oi.order_id = ?'
          );
          $stmtItems->execute([(int)$ord['id']]);
          $items = $stmtItems->fetchAll();
        ?>
        <article class="card">
          <div class="admin-order-heading">
            <div>
              <strong class="mono-meta admin-order-code"><?= e($ord['order_code']) ?></strong>
              <span class="mono-meta"> &bull; <?= e($ord['customer_name']) ?> (<?= e($ord['customer_phone']) ?>)</span>
            </div>
            <span class="status-chip status-<?= e($ord['status']) ?>"><?= e(status_label($ord['status'])) ?></span>
          </div>

          <p class="mono-meta">Alamat: <?= e($ord['shipping_address']) ?> | Total: <strong><?= e(format_rupiah((int)$ord['total_amount'])) ?></strong></p>

          <ul class="admin-order-items">
            <?php foreach ($items as $it): ?>
              <li class="admin-order-item">
                <strong><?= e($it['item_title']) ?></strong> &bull; Ukuran <?= e($it['shirt_size']) ?> &bull; <?= e($it['print_method']) ?> (<?= e($it['print_size']) ?>) &times; <?= (int)$it['quantity'] ?> pcs
                <?php if (!empty($it['design_code'])): ?>
                  <a href="<?= e(base_url('download_design.php?type=design&code=' . urlencode($it['design_code']))) ?>">[Unduh Mockup <?= e($it['design_code']) ?>]</a>
                <?php endif; ?>
                <?php if (!empty($it['upload_code'])): ?>
                  <a href="<?= e(base_url('download_design.php?type=upload&code=' . urlencode($it['upload_code']))) ?>">[Unduh Master <?= e($it['original_filename']) ?>]</a>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>

          <form method="post" action="<?= e(base_url('admin/pesanan.php')) ?>" enctype="multipart/form-data" class="form-grid admin-order-update">
            <?= csrf_field() ?>
            <input type="hidden" name="update_order" value="1">
            <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">

            <div class="grid-3">
              <div class="field">
                <label for="st-<?= (int)$ord['id'] ?>">Tahap Produksi</label>
                <select id="st-<?= (int)$ord['id'] ?>" name="status">
                  <?php foreach ($allowedStatuses as $st): ?>
                    <option value="<?= e($st) ?>" <?= $ord['status'] === $st ? 'selected' : '' ?>><?= e(status_label($st)) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="field">
                <label for="cr-<?= (int)$ord['id'] ?>">Ekspedisi</label>
                <input type="text" id="cr-<?= (int)$ord['id'] ?>" name="courier" value="<?= e($ord['courier']) ?>" placeholder="JNE / J&T / Cargo">
              </div>
              <div class="field">
                <label for="tr-<?= (int)$ord['id'] ?>">Nomor Resi</label>
                <input type="text" id="tr-<?= (int)$ord['id'] ?>" name="tracking_number" value="<?= e($ord['tracking_number']) ?>">
              </div>
            </div>

            <div class="form-row-2">
              <div class="field">
                <label for="nt-<?= (int)$ord['id'] ?>">Catatan Log Produksi</label>
                <input type="text" id="nt-<?= (int)$ord['id'] ?>" name="log_note" placeholder="Contoh: Film sablon selesai dipres, lanjut QC lipat.">
              </div>
              <div class="field">
                <label for="pf-<?= (int)$ord['id'] ?>">
                  Unggah Foto Proof Hasil Cetak (Opsional)
                  <?php if (!empty($ord['proof_path'])): ?>
                    <a href="<?= e(base_url('download_design.php?type=proof&order=' . urlencode($ord['order_code']))) ?>">[Lihat Proof Terunggah]</a>
                  <?php endif; ?>
                </label>
                <input type="file" id="pf-<?= (int)$ord['id'] ?>" name="proof_file" accept=".png,.jpg,.jpeg,.webp">
              </div>
            </div>

            <div>
              <button type="submit" class="btn btn-accent btn-sm">Simpan Pembaruan Pesanan</button>
            </div>
          </form>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
