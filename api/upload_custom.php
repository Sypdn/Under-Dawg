<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/pricing.php';
require_once __DIR__ . '/../includes/upload_security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('kirim-gambar.php');
}

require_csrf();

if (!check_rate_limit('upload', 10, 300)) {
    set_flash('error', 'Terlalu banyak unggahan dalam waktu singkat. Coba beberapa menit lagi.');
    redirect('kirim-gambar.php');
}

if (empty($_FILES['artwork_file'])) {
    set_flash('error', 'Pilih berkas desain terlebih dahulu.');
    redirect('kirim-gambar.php');
}

$uploadResult = process_secure_artwork_upload($_FILES['artwork_file'], 'originals');
if (!$uploadResult['ok']) {
    set_flash('error', (string)$uploadResult['error']);
    redirect('kirim-gambar.php');
}

$productId = (int)($_POST['product_id'] ?? 1);
$shirtColor = sanitize_hex_color((string)($_POST['shirt_color'] ?? '#181715'));
$shirtSizeRaw = strtoupper(trim((string)($_POST['shirt_size'] ?? 'L')));
$shirtSize = in_array($shirtSizeRaw, ['S', 'M', 'L', 'XL', 'XXL'], true) ? $shirtSizeRaw : 'L';
$printMethodRaw = strtoupper(trim((string)($_POST['print_method'] ?? 'DTF')));
$printMethod = in_array($printMethodRaw, ['POLOS', 'DTF', 'PLASTISOL', 'POLYFLEX'], true) ? $printMethodRaw : 'DTF';
$printSizeRaw = strtoupper(trim((string)($_POST['print_size'] ?? 'A4')));
$printSize = in_array($printSizeRaw, ['DADA', 'A4', 'A3', 'DUO'], true) ? $printSizeRaw : 'A4';
$quantity = max(1, min(500, (int)($_POST['quantity'] ?? 1)));
$notes = trim((string)($_POST['notes'] ?? ''));

$stmtProd = db()->prepare('SELECT * FROM products WHERE id = ? AND is_active = 1 LIMIT 1');
$stmtProd->execute([$productId]);
$product = $stmtProd->fetch();

if (!$product) {
    set_flash('error', 'Produk kaos tujuan tidak valid.');
    redirect('kirim-gambar.php');
}

$uploadCode = 'UPL-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
$currentUser = current_user();

$stmtUp = db()->prepare(
    'INSERT INTO custom_uploads (upload_code, user_id, session_id, original_filename, stored_filename, mime_type, file_size, width_px, height_px, notes)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmtUp->execute([
    $uploadCode,
    $currentUser['id'] ?? null,
    owner_token(),
    $uploadResult['original_filename'],
    $uploadResult['stored_filename'],
    $uploadResult['mime_type'],
    $uploadResult['file_size'],
    $uploadResult['width_px'],
    $uploadResult['height_px'],
    $notes,
]);

$uploadId = (int)db()->lastInsertId();
$calc = calculate_item_price((int)$product['base_price'], $printMethod, $printSize, $shirtSize, $quantity);

$cart = get_cart();
$cart['upload_' . $uploadCode] = [
    'type' => 'upload',
    'product_id' => $productId,
    'design_id' => null,
    'design_code' => null,
    'upload_id' => $uploadId,
    'upload_code' => $uploadCode,
    'title' => $product['name'] . ' (File: ' . $uploadResult['original_filename'] . ')',
    'base_price' => (int)$product['base_price'],
    'shirt_color' => $shirtColor,
    'shirt_size' => $shirtSize,
    'print_method' => $printMethod,
    'print_size' => $printSize,
    'quantity' => $quantity,
    'unit_price' => $calc['unit_price'],
    'line_total' => $calc['line_total'],
];
$_SESSION['cart'] = $cart;

set_flash('success', 'Berkas ' . $uploadResult['original_filename'] . ' berhasil diunggah dan dimasukkan ke keranjang.');
redirect('keranjang.php');
