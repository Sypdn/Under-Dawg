<?php
declare(strict_types=1);

require_once __DIR__ . '/security.php';

function get_pricing_map(): array
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }

    $defaults = [
        'method_polos' => 0,
        'method_dtf' => 25000,
        'method_plastisol' => 35000,
        'method_polyflex' => 22000,
        'size_dada' => 0,
        'size_a4' => 10000,
        'size_a3' => 20000,
        'size_duo' => 28000,
        'shirt_xxl' => 10000,
        'shipping_flat' => 18000,
    ];

    try {
        $rows = db()->query('SELECT rule_key, amount FROM pricing_rules')->fetchAll();
        foreach ($rows as $row) {
            $defaults[$row['rule_key']] = (int)$row['amount'];
        }
    } catch (Throwable) {
        // Fallback to defaults if pricing_rules table is temporarily unavailable
    }

    $map = $defaults;
    return $map;
}

function normalize_method_key(string $method): string
{
    return match (strtoupper(trim($method))) {
        'POLOS' => 'method_polos',
        'PLASTISOL' => 'method_plastisol',
        'POLYFLEX' => 'method_polyflex',
        default => 'method_dtf',
    };
}

function normalize_size_key(string $printSize): string
{
    return match (strtoupper(trim($printSize))) {
        'DADA', 'LOGO DADA' => 'size_dada',
        'A3' => 'size_a3',
        'DUO', 'DEPAN + BELAKANG' => 'size_duo',
        default => 'size_a4',
    };
}

function quantity_discount_rate(int $quantity): float
{
    if ($quantity >= 50) {
        return 0.22;
    }
    if ($quantity >= 24) {
        return 0.15;
    }
    if ($quantity >= 12) {
        return 0.08;
    }
    return 0.0;
}

function calculate_item_price(
    int $basePrice,
    string $printMethod = 'DTF',
    string $printSize = 'A4',
    string $shirtSize = 'L',
    int $quantity = 1
): array {
    $prices = get_pricing_map();
    $qty = max(1, $quantity);
    $methodUpper = strtoupper(trim($printMethod));

    $methodCost = $prices[normalize_method_key($methodUpper)] ?? 0;
    $areaCost = $methodUpper === 'POLOS' ? 0 : ($prices[normalize_size_key($printSize)] ?? 0);
    $sizeSurcharge = strtoupper(trim($shirtSize)) === 'XXL' ? ($prices['shirt_xxl'] ?? 0) : 0;

    $rawUnit = $basePrice + $methodCost + $areaCost + $sizeSurcharge;
    $discountRate = quantity_discount_rate($qty);
    $unitPrice = (int)round($rawUnit * (1 - $discountRate));
    $lineTotal = $unitPrice * $qty;

    return [
        'base_price' => $basePrice,
        'method_cost' => $methodCost,
        'area_cost' => $areaCost,
        'size_surcharge' => $sizeSurcharge,
        'discount_rate' => $discountRate,
        'unit_price' => $unitPrice,
        'quantity' => $qty,
        'line_total' => $lineTotal,
    ];
}
