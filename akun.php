<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security.php';

$user = require_login();
$pageTitle = 'Akun Pelanggan | ' . APP_NAME;
$activeNav = 'akun';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['update_profile'] ?? '') === '1') {
    require_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));

    if ($name !== '') {
        $stmt = db()->prepare('UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?');
        $stmt->execute([$name, $phone, $address, (int)$user['id']]);
        set_flash('success', 'Profil dan alamat pengiriman diperbarui.');
        redirect('akun.php');
    }
}

$stmtOrders = db()->prepare('SELECT * FROM orders WHERE user_id = ? OR customer_email = ? ORDER BY created_at DESC');
$stmtOrders->execute([(int)$user['id'], $user['email']]);
$orders = $stmtOrders->fetchAll();

$stmtDesigns = db()->prepare('SELECT * FROM designs WHERE user_id = ? ORDER BY created_at DESC LIMIT 12');
$stmtDesigns->execute([(int)$user['id']]);
$designs = $stmtDesigns->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="section-header">
    <div>
      <p class="mono-meta">DASBOR PELANGGAN</p>
      <h1>Halo, <?= e($user['name']) ?></h1>
    </div>
    <a href="<?= e(base_url('keluar.php')) ?>" class="btn btn-outline btn-sm">Keluar Akun</a>
  </div>

  <div class="grid-2 account-layout">
    <section class="card">
      <h2>Profil &amp; Alamat Pengiriman</h2>
      <form method="post" action="<?= e(base_url('akun.php')) ?>" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="update_profile" value="1">

        <div class="field">
          <label for="profName">Nama Lengkap</label>
          <input type="text" id="profName" name="name" value="<?= e($user['name']) ?>" required>
        </div>

        <div class="field">
          <label for="profEmail">Email (Tidak Dapat Diubah)</label>
          <input type="email" id="profEmail" value="<?= e($user['email']) ?>" disabled>
        </div>

        <div class="field">
          <label for="profPhone">Nomor Telepon / WhatsApp</label>
          <input type="tel" id="profPhone" name="phone" value="<?= e($user['phone']) ?>">
        </div>

        <div class="field">
          <label for="profAddress">Alamat Utama</label>
          <textarea id="profAddress" name="address"><?= e((string)$user['address']) ?></textarea>
        </div>

        <button type="submit" class="btn btn-ink">Simpan Perubahan Profil</button>
      </form>
    </section>

    <section class="card">
      <h2>Riwayat Pesanan</h2>
      <?php if (empty($orders)): ?>
        <p class="mono-meta">Belum ada riwayat pesanan pada akun ini.</p>
        <a href="<?= e(base_url('editor.php')) ?>" class="btn btn-accent btn-sm">Mulai Desain Pertama</a>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Kode</th>
                <th>Status</th>
                <th>Total</th>
                <th>Rincian</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orders as $ord): ?>
                <tr>
                  <td class="mono-meta"><strong><?= e($ord['order_code']) ?></strong></td>
                  <td><span class="status-chip status-<?= e($ord['status']) ?>"><?= e(status_label($ord['status'])) ?></span></td>
                  <td><?= e(format_rupiah((int)$ord['total_amount'])) ?></td>
                  <td><a href="<?= e(base_url('lacak.php?kode=' . urlencode($ord['order_code']))) ?>">Lacak</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <section class="section-block">
    <div class="section-header">
      <h2>Desain Tersimpan di Studio</h2>
    </div>
    <?php if (empty($designs)): ?>
      <div class="empty-state">
        <p>Desain yang Anda buat di Studio Desain saat masuk akun akan tersimpan di sini.</p>
      </div>
    <?php else: ?>
      <div class="grid-4">
        <?php foreach ($designs as $ds): ?>
          <article class="product-card">
            <img
              src="<?= e(base_url('preview_file.php?type=design&code=' . urlencode($ds['design_code']))) ?>"
              alt="Pratinjau desain <?= e($ds['design_code']) ?>"
              width="250"
              height="280"
              class="account-design-preview">
            <div>
              <strong class="mono-meta"><?= e($ds['design_code']) ?></strong>
              <p class="mono-meta"><?= e($ds['print_method']) ?> &bull; <?= e($ds['print_size']) ?></p>
              <a href="<?= e(base_url('download_design.php?type=design&code=' . urlencode($ds['design_code']))) ?>" class="btn btn-outline btn-sm btn-block">Unduh Pratinjau</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
