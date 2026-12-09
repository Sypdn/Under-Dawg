<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/pricing.php';

$pageTitle = 'Keranjang & Checkout Produksi | ' . APP_NAME;
$activeNav = 'keranjang';

$cart = get_cart();
$pricing = get_pricing_map();
$shippingFlat = (int)($pricing['shipping_flat'] ?? 18000);
$currentUser = current_user();
$oldCheckout = $_SESSION['_old_checkout'] ?? [];
unset($_SESSION['_old_checkout']);

$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += (int)($item['line_total'] ?? 0);
}
$shippingCost = empty($cart) ? 0 : $shippingFlat;
$grandTotal = $subtotal + $shippingCost;

// Handle Checkout Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['checkout_submit'] ?? '') === '1') {
    require_csrf();

    if (empty($cart)) {
        set_flash('error', 'Keranjang Anda masih kosong.');
        redirect('keranjang.php');
    }

    $customerName = trim((string)($_POST['customer_name'] ?? ''));
    $customerEmail = trim((string)($_POST['customer_email'] ?? ''));
    $customerPhone = trim((string)($_POST['customer_phone'] ?? ''));
    $shippingAddress = trim((string)($_POST['shipping_address'] ?? ''));
    $notes = trim((string)($_POST['notes'] ?? ''));

    $_SESSION['_old_checkout'] = [
        'customer_name' => $customerName,
        'customer_email' => $customerEmail,
        'customer_phone' => $customerPhone,
        'shipping_address' => $shippingAddress,
        'notes' => $notes,
    ];

    if ($customerName === '' || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL) || $customerPhone === '' || $shippingAddress === '') {
        set_flash('error', 'Lengkapi nama, email valid, nomor telepon, dan alamat pengiriman.');
        redirect('keranjang.php');
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $orderCode = 'UDW-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $stmtOrder = $pdo->prepare(
            'INSERT INTO orders (order_code, user_id, customer_name, customer_email, customer_phone, shipping_address, notes, subtotal, shipping_cost, total_amount, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmtOrder->execute([
            $orderCode,
            $currentUser['id'] ?? null,
            $customerName,
            $customerEmail,
            $customerPhone,
            $shippingAddress,
            $notes,
            $subtotal,
            $shippingCost,
            $grandTotal,
            'menunggu_pembayaran',
        ]);

        $orderId = (int)$pdo->lastInsertId();

        $stmtItem = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, design_id, upload_id, item_title, shirt_color, shirt_size, print_method, print_size, quantity, unit_price, line_total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        foreach ($cart as $item) {
            $stmtItem->execute([
                $orderId,
                $item['product_id'] ?? null,
                $item['design_id'] ?? null,
                $item['upload_id'] ?? null,
                $item['title'] ?? 'Pesanan Kaos Kustom',
                $item['shirt_color'] ?? '#181715',
                $item['shirt_size'] ?? 'L',
                $item['print_method'] ?? 'DTF',
                $item['print_size'] ?? 'A4',
                (int)($item['quantity'] ?? 1),
                (int)($item['unit_price'] ?? 0),
                (int)($item['line_total'] ?? 0),
            ]);
        }

        $stmtLog = $pdo->prepare('INSERT INTO order_logs (order_id, status, note) VALUES (?, ?, ?)');
        $stmtLog->execute([$orderId, 'menunggu_pembayaran', 'Pesanan diterima dan menunggu konfirmasi pembayaran.']);

        $pdo->commit();
        $_SESSION['cart'] = [];
        unset($_SESSION['_old_checkout']);

        set_flash('success', 'Pesanan berhasil dibuat dengan kode ' . $orderCode . '.');
        redirect('lacak.php?kode=' . urlencode($orderCode) . '&email=' . urlencode($customerEmail));
    } catch (Throwable $e) {
        $pdo->rollBack();
        set_flash('error', 'Gagal memproses pesanan. Silakan coba kembali.');
        redirect('keranjang.php');
    }
}

$valName = $oldCheckout['customer_name'] ?? ($currentUser['name'] ?? '');
$valEmail = $oldCheckout['customer_email'] ?? ($currentUser['email'] ?? '');
$valPhone = $oldCheckout['customer_phone'] ?? ($currentUser['phone'] ?? '');
$valAddress = $oldCheckout['shipping_address'] ?? ($currentUser['address'] ?? '');
$valNotes = $oldCheckout['notes'] ?? '';

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="section-header" data-scroll-popup>
    <div>
      <p class="mono-meta">RINGKASAN ITEM &amp; PENGIRIMAN</p>
      <h1>Keranjang Produksi</h1>
    </div>
  </div>

  <?php if (empty($cart)): ?>
    <div class="empty-state" data-scroll-popup>
      <h2>Keranjang belanja masih kosong</h2>
      <p>Buat desain kustom di studio atau unggah berkas siap cetak untuk memulai pesanan.</p>
      <div class="cart-empty-actions">
        <a href="<?= e(base_url('editor.php')) ?>" class="btn btn-accent">Buka Studio Desain</a>
        <a href="<?= e(base_url('katalog.php')) ?>" class="btn btn-outline">Lihat Katalog Bahan</a>
      </div>
    </div>
  <?php else: ?>
    <div class="layout-cart">
      <div>
        <div class="table-wrap" data-scroll-popup>
          <table>
            <thead>
              <tr>
                <th>Item &amp; Spesifikasi</th>
                <th>Harga Satuan</th>
                <th>Jumlah</th>
                <th>Subtotal</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($cart as $key => $item): ?>
                <tr>
                  <td>
                    <div class="cart-item-details">
                      <?php if (!empty($item['design_code'])): ?>
                        <img
                          src="<?= e(base_url('preview_file.php?type=design&code=' . urlencode($item['design_code']))) ?>"
                          alt="Pratinjau <?= e($item['title']) ?>"
                          width="64"
                          height="72"
                          class="cart-design-preview">
                      <?php else: ?>
                        <span
                          aria-label="Warna kain <?= e($item['shirt_color'] ?? '#181715') ?>"
                          title="Warna kain: <?= e($item['shirt_color'] ?? '#181715') ?>"
                          class="cart-shirt-color"
                          data-shirt-color="<?= e(sanitize_hex_color($item['shirt_color'] ?? '#181715')) ?>"></span>
                      <?php endif; ?>
                      <div>
                        <strong><?= e($item['title']) ?></strong>
                        <div class="mono-meta">
                          Ukuran: <?= e($item['shirt_size']) ?> &bull;
                          Sablon: <?= e($item['print_method']) ?> (<?= e($item['print_size']) ?>)
                        </div>
                        <?php if (!empty($item['design_code'])): ?>
                          <div class="mono-meta">Kode Desain: <?= e($item['design_code']) ?></div>
                        <?php elseif (!empty($item['upload_code'])): ?>
                          <div class="mono-meta">Kode Berkas: <?= e($item['upload_code']) ?></div>
                        <?php endif; ?>
                      </div>
                    </div>
                  </td>
                  <td class="mono-meta"><?= e(format_rupiah((int)$item['unit_price'])) ?></td>
                  <td>
                    <form method="post" action="<?= e(base_url('api/cart_action.php')) ?>" class="cart-quantity-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="update_qty">
                      <input type="hidden" name="item_key" value="<?= e((string)$key) ?>">
                      <label for="qty-<?= e((string)$key) ?>" class="skip-link">Jumlah</label>
                      <input type="number" id="qty-<?= e((string)$key) ?>" name="quantity" min="1" max="500" value="<?= (int)$item['quantity'] ?>" class="cart-quantity-input">
                      <button type="submit" class="btn btn-outline btn-sm">Ubah</button>
                    </form>
                  </td>
                  <td><strong><?= e(format_rupiah((int)$item['line_total'])) ?></strong></td>
                  <td>
                    <form method="post" action="<?= e(base_url('api/cart_action.php')) ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="remove">
                      <input type="hidden" name="item_key" value="<?= e((string)$key) ?>">
                      <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <form method="post" action="<?= e(base_url('keranjang.php')) ?>" class="card card-elevated form-grid" data-scroll-popup data-scroll-delay="120">
        <?= csrf_field() ?>
        <input type="hidden" name="checkout_submit" value="1">

        <h2 class="checkout-heading">Data Pemesan &amp; Pengiriman</h2>

        <div class="field">
          <label for="custName">Nama Lengkap</label>
          <input type="text" id="custName" name="customer_name" value="<?= e($valName) ?>" required>
        </div>

        <div class="form-row-2">
          <div class="field">
            <label for="custEmail">Alamat Email</label>
            <input type="email" id="custEmail" name="customer_email" value="<?= e($valEmail) ?>" required>
          </div>
          <div class="field">
            <label for="custPhone">Nomor Telepon / WhatsApp</label>
            <input type="tel" id="custPhone" name="customer_phone" value="<?= e($valPhone) ?>" required>
          </div>
        </div>

        <div class="field">
          <label for="custAddress">Alamat Lengkap Pengiriman</label>
          <textarea id="custAddress" name="shipping_address" required><?= e($valAddress) ?></textarea>
        </div>

        <div class="field">
          <label for="orderNotes">Catatan Tambahan (Opsional)</label>
          <input type="text" id="orderNotes" name="notes" value="<?= e($valNotes) ?>" placeholder="Catatan warna benang atau jadwal acara">
        </div>

        <div class="checkout-totals">
          <div class="checkout-total-row">
            <span>Subtotal Produksi</span>
            <strong><?= e(format_rupiah($subtotal)) ?></strong>
          </div>
          <div class="checkout-total-row checkout-shipping-row">
            <span>Ongkos Kirim Standar</span>
            <strong><?= e(format_rupiah($shippingCost)) ?></strong>
          </div>
          <div class="checkout-total-row checkout-grand-total">
            <span>Total Tagihan</span>
            <strong class="checkout-total-value"><?= e(format_rupiah($grandTotal)) ?></strong>
          </div>
        </div>

        <button type="submit" class="btn btn-accent btn-block">Buat Pesanan Produksi</button>
      </form>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
