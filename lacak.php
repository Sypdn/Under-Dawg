<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security.php';

$pageTitle = 'Lacak Status Produksi | ' . APP_NAME;
$activeNav = 'lacak';

$orderCode = strtoupper(trim((string)($_GET['kode'] ?? '')));
$emailInput = trim((string)($_GET['email'] ?? ''));
$currentUser = current_user();

$order = null;
$items = [];
$logs = [];
$lookupError = '';

if ($orderCode !== '' && !check_rate_limit('track', 30, 300)) {
    $orderCode = '';
    $lookupError = 'Terlalu banyak pencarian. Coba lagi beberapa menit lagi.';
}

if ($orderCode !== '') {
    $stmt = db()->prepare('SELECT * FROM orders WHERE order_code = ? LIMIT 1');
    $stmt->execute([$orderCode]);
    $found = $stmt->fetch();

    if (!$found) {
        $lookupError = 'Kode pesanan ' . $orderCode . ' tidak ditemukan.';
    } else {
        $isOwner = $currentUser && (
            ($currentUser['role'] ?? '') === 'admin'
            || ((int)($found['user_id'] ?? 0) === (int)$currentUser['id'])
            || strcasecmp((string)$found['customer_email'], (string)$currentUser['email']) === 0
        );
        $emailMatches = $emailInput !== '' && strcasecmp((string)$found['customer_email'], $emailInput) === 0;

        if ($isOwner || $emailMatches) {
            $order = $found;
            $stmtItems = db()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
            $stmtItems->execute([(int)$order['id']]);
            $items = $stmtItems->fetchAll();

            $stmtLogs = db()->prepare('SELECT * FROM order_logs WHERE order_id = ? ORDER BY created_at DESC, id DESC');
            $stmtLogs->execute([(int)$order['id']]);
            $logs = $stmtLogs->fetchAll();
        } else {
            $lookupError = 'Masukkan alamat email pemesan yang sesuai untuk membuka rincian pesanan.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="section-header">
    <div>
      <p class="mono-meta">PEMANTAUAN MEJA PRODUKSI</p>
      <h1>Lacak Status Pesanan</h1>
    </div>
  </div>

  <form method="get" action="<?= e(base_url('lacak.php')) ?>" class="card tracking-search">
    <div class="form-row-2">
      <div class="field">
        <label for="trackKode">Kode Pesanan</label>
        <input type="text" id="trackKode" name="kode" value="<?= e($orderCode) ?>" placeholder="Contoh: UDW-2026-0001" required>
      </div>
      <div class="field">
        <label for="trackEmail">Email Pemesan</label>
        <div class="tracking-search-actions">
          <input type="email" id="trackEmail" name="email" value="<?= e($emailInput ?: ($currentUser['email'] ?? '')) ?>" placeholder="email@contoh.id">
          <button type="submit" class="btn btn-accent">Lacak</button>
        </div>
      </div>
    </div>
    <p class="field-hint tracking-search-hint">Kode pesanan dikirim setelah checkout. Email wajib sama dengan email pemesan.</p>
  </form>

  <?php if ($lookupError !== ''): ?>
    <div class="alert alert-error" role="alert">
      <span><?= e($lookupError) ?></span>
    </div>
  <?php elseif ($order): ?>
    <div class="grid-2 tracking-layout">
      <section class="card card-elevated">
        <div class="tracking-order-heading">
          <div>
            <span class="mono-meta">KODE PESANAN</span>
            <h2 class="tracking-order-code"><?= e($order['order_code']) ?></h2>
          </div>
          <span class="status-chip status-<?= e($order['status']) ?>"><?= e(status_label($order['status'])) ?></span>
        </div>

        <ul class="spec-sheet-list">
          <li>
            <span>Pemesan</span>
            <strong><?= e($order['customer_name']) ?></strong>
          </li>
          <li>
            <span>Alamat Pengiriman</span>
            <strong><?= e($order['shipping_address']) ?></strong>
          </li>
          <li>
            <span>Ekspedisi &amp; Resi</span>
            <strong>
              <?= $order['courier'] !== '' ? e($order['courier']) : 'Menunggu jadwal kirim' ?>
              <?= $order['tracking_number'] !== '' ? ' (' . e($order['tracking_number']) . ')' : '' ?>
            </strong>
          </li>
          <li>
            <span>Total Tagihan</span>
            <strong><?= e(format_rupiah((int)$order['total_amount'])) ?></strong>
          </li>
        </ul>

        <?php if (!empty($order['proof_path'])): ?>
          <div class="tracking-proof">
            <a href="<?= e(base_url('download_design.php?type=proof&order=' . urlencode($order['order_code']) . '&email=' . urlencode($order['customer_email']))) ?>" class="btn btn-ink btn-sm">
              Unduh Foto Proof Hasil Sablon
            </a>
          </div>
        <?php endif; ?>

        <h3 class="tracking-items-heading">Rincian Item</h3>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Produk</th>
                <th>Spec</th>
                <th>Qty</th>
                <th>Subtotal</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $it): ?>
                <tr>
                  <td><?= e($it['item_title']) ?></td>
                  <td class="mono-meta"><?= e($it['shirt_size']) ?> / <?= e($it['print_method']) ?> / <?= e($it['print_size']) ?></td>
                  <td><?= (int)$it['quantity'] ?></td>
                  <td><?= e(format_rupiah((int)$it['line_total'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section class="card">
        <h2>Riwayat Tahapan Produksi</h2>
        <?php if (empty($logs)): ?>
          <p class="mono-meta">Belum ada catatan tahapan produksi.</p>
        <?php else: ?>
          <ul class="timeline-list">
            <?php foreach ($logs as $lg): ?>
              <li>
                <strong><?= e(status_label($lg['status'])) ?></strong>
                <div class="mono-meta"><?= e($lg['created_at']) ?></div>
                <p class="tracking-log-note"><?= e($lg['note']) ?></p>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
