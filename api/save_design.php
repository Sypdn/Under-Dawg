<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/pricing.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Metode tidak diizinkan.']);
    exit;
}

$raw = (string)file_get_contents('php://input');
$payload = json_decode($raw, true);

if (!is_array($payload) || !verify_csrf((string)($payload['csrf_token'] ?? ''))) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Token keamanan tidak valid.']);
    exit;
}

$productId = (int)($payload['product_id'] ?? 1);
$shirtColor = sanitize_hex_color((string)($payload['shirt_color'] ?? '#181715'));
$shirtSizeRaw = strtoupper(trim((string)($payload['shirt_size'] ?? 'L')));
$shirtSize = in_array($shirtSizeRaw, ['S', 'M', 'L', 'XL', 'XXL'], true) ? $shirtSizeRaw : 'L';
$printSide = ($payload['print_side'] ?? 'front') === 'back' ? 'back' : 'front';
$printMethodRaw = strtoupper(trim((string)($payload['print_method'] ?? 'DTF')));
$printMethod = in_array($printMethodRaw, ['POLOS', 'DTF', 'PLASTISOL', 'POLYFLEX'], true) ? $printMethodRaw : 'DTF';
$printSizeRaw = strtoupper(trim((string)($payload['print_size'] ?? 'A4')));
$printSize = in_array($printSizeRaw, ['DADA', 'A4', 'A3', 'DUO'], true) ? $printSizeRaw : 'A4';
$quantity = max(1, min(500, (int)($payload['quantity'] ?? 1)));
$canvasJson = json_encode($payload['canvas_json'] ?? [], JSON_UNESCAPED_UNICODE);
if ($canvasJson === false || strlen($canvasJson) > 200000) {
    http_response_code(413);
    echo json_encode(['ok' => false, 'error' => 'Data layer desain terlalu besar.']);
    exit;
}
$previewDataUrl = (string)($payload['preview_image'] ?? '');

$stmt = db()->prepare('SELECT * FROM products WHERE id = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Produk kaos tidak ditemukan.']);
    exit;
}

if (!preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', $previewDataUrl, $matches)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Data gambar pratinjau PNG tidak valid.']);
    exit;
}

$binaryPng = base64_decode($matches[1], true);
if ($binaryPng === false || strlen($binaryPng) > 5 * 1024 * 1024 || !str_starts_with($binaryPng, "\x89PNG\r\n\x1a\n")) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Berkas pratinjau PNG tidak valid atau melebihi batas.']);
    exit;
}

$previewDir = STORAGE_PATH . '/previews';
if (!is_dir($previewDir)) {
    mkdir($previewDir, 0750, true);
}

$designCode = 'DSN-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
$previewFilename = bin2hex(random_bytes(16)) . '.png';
file_put_contents($previewDir . '/' . $previewFilename, $binaryPng);

$calc = calculate_item_price((int)$product['base_price'], $printMethod, $printSize, $shirtSize, $quantity);
$currentUser = current_user();

$stmtInsert = db()->prepare(
    'INSERT INTO designs (design_code, user_id, session_id, product_id, shirt_color, print_side, print_method, print_size, canvas_json, preview_path, estimated_unit_price)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmtInsert->execute([
    $designCode,
    $currentUser['id'] ?? null,
    owner_token(),
    $productId,
    $shirtColor,
    $printSide,
    $printMethod,
    $printSize,
    $canvasJson ?: '{}',
    $previewFilename,
    $calc['unit_price'],
]);

$designId = (int)db()->lastInsertId();
$cart = get_cart();
$cart['design_' . $designCode] = [
    'type' => 'design',
    'product_id' => $productId,
    'design_id' => $designId,
    'design_code' => $designCode,
    'upload_id' => null,
    'upload_code' => null,
    'title' => $product['name'] . ' (Desain Studio)',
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

echo json_encode([
    'ok' => true,
    'design_code' => $designCode,
    'cart_count' => cart_count(),
]);
