<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/pricing.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('keranjang.php');
}

require_csrf();
$action = (string)($_POST['action'] ?? '');
$cart = get_cart();

if ($action === 'add_blank') {
    $productId = (int)($_POST['product_id'] ?? 0);
    $shirtColor = sanitize_hex_color((string)($_POST['shirt_color'] ?? '#181715'));
    $shirtSizeRaw = strtoupper(trim((string)($_POST['shirt_size'] ?? 'L')));
    $shirtSize = in_array($shirtSizeRaw, ['S', 'M', 'L', 'XL', 'XXL'], true) ? $shirtSizeRaw : 'L';
    $quantity = max(1, min(500, (int)($_POST['quantity'] ?? 1)));

    $stmt = db()->prepare('SELECT * FROM products WHERE id = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product) {
        set_flash('error', 'Produk tidak ditemukan.');
        redirect('katalog.php');
    }

    $calc = calculate_item_price((int)$product['base_price'], 'POLOS', 'DADA', $shirtSize, $quantity);
    $key = 'blank_' . $productId . '_' . md5($shirtColor . '_' . $shirtSize);

    if (isset($cart[$key])) {
        $newQty = min(500, (int)$cart[$key]['quantity'] + $quantity);
        $recalc = calculate_item_price((int)$product['base_price'], 'POLOS', 'DADA', $shirtSize, $newQty);
        $cart[$key]['quantity'] = $newQty;
        $cart[$key]['unit_price'] = $recalc['unit_price'];
        $cart[$key]['line_total'] = $recalc['line_total'];
    } else {
        $cart[$key] = [
            'type' => 'blank',
            'product_id' => $productId,
            'design_id' => null,
            'design_code' => null,
            'upload_id' => null,
            'upload_code' => null,
            'title' => $product['name'] . ' (Kaos Polos)',
            'base_price' => (int)$product['base_price'],
            'shirt_color' => $shirtColor,
            'shirt_size' => $shirtSize,
            'print_method' => 'POLOS',
            'print_size' => 'NONE',
            'quantity' => $quantity,
            'unit_price' => $calc['unit_price'],
            'line_total' => $calc['line_total'],
        ];
    }

    $_SESSION['cart'] = $cart;
    set_flash('success', $product['name'] . ' ditambahkan ke keranjang.');
    redirect('keranjang.php');
}

if ($action === 'update_qty') {
    $itemKey = (string)($_POST['item_key'] ?? '');
    $newQty = max(1, min(500, (int)($_POST['quantity'] ?? 1)));

    if (isset($cart[$itemKey])) {
        $item = $cart[$itemKey];
        $recalc = calculate_item_price(
            (int)($item['base_price'] ?? 68000),
            (string)($item['print_method'] ?? 'DTF'),
            (string)($item['print_size'] ?? 'A4'),
            (string)($item['shirt_size'] ?? 'L'),
            $newQty
        );
        $cart[$itemKey]['quantity'] = $newQty;
        $cart[$itemKey]['unit_price'] = $recalc['unit_price'];
        $cart[$itemKey]['line_total'] = $recalc['line_total'];
        $_SESSION['cart'] = $cart;
        set_flash('success', 'Jumlah pesanan diperbarui.');
    }
    redirect('keranjang.php');
}

if ($action === 'remove') {
    $itemKey = (string)($_POST['item_key'] ?? '');
    if (isset($cart[$itemKey])) {
        unset($cart[$itemKey]);
        $_SESSION['cart'] = $cart;
        set_flash('info', 'Item dihapus dari keranjang.');
    }
    redirect('keranjang.php');
}

redirect('keranjang.php');
