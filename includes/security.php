<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_rupiah(int|float $amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function sanitize_hex_color(?string $hex, string $fallback = '#181715'): string
{
    $candidate = strtoupper(trim((string)$hex));
    if (preg_match('/^#[0-9A-F]{6}$/', $candidate)) {
        return $candidate;
    }
    return $fallback;
}

/** Stable per-browser owner token; unlike session_id() it survives session_regenerate_id() on login. */
function owner_token(): string
{
    if (empty($_SESSION['_owner_token'])) {
        $_SESSION['_owner_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['_owner_token'];
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    $candidate = $token ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (!is_string($candidate) || $candidate === '' || empty($_SESSION['_csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['_csrf_token'], $candidate);
}

function require_csrf(): void
{
    if (!verify_csrf()) {
        http_response_code(403);
        exit('Token keamanan CSRF tidak valid. Muat ulang halaman dan coba lagi.');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['_flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (empty($_SESSION['_flash'])) {
        return null;
    }
    $flash = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    return $flash;
}

function redirect(string $path): never
{
    $target = str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')
        ? $path
        : base_url($path);
    header('Location: ' . $target);
    exit;
}

function check_rate_limit(string $bucket, int $maxAttempts = 8, int $windowSeconds = 300): bool
{
    $now = time();
    $_SESSION['_rate'][$bucket] = array_values(array_filter(
        $_SESSION['_rate'][$bucket] ?? [],
        static fn(int $ts): bool => ($now - $ts) < $windowSeconds
    ));

    if (count($_SESSION['_rate'][$bucket]) >= $maxAttempts) {
        return false;
    }
    $_SESSION['_rate'][$bucket][] = $now;
    return true;
}

function current_user(bool $refresh = false): ?array
{
    static $cached = false;
    if ($refresh) {
        $cached = false;
    }
    if ($cached !== false) {
        return $cached;
    }
    if (empty($_SESSION['user_id'])) {
        $cached = null;
        return null;
    }
    $stmt = db()->prepare('SELECT id, name, email, phone, role, address, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        unset($_SESSION['user_id']);
        $cached = null;
        return null;
    }
    $cached = $user;
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('error', 'Silakan masuk ke akun Anda terlebih dahulu untuk melanjutkan.');
        redirect('masuk.php');
    }
    return $user;
}

function require_admin(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('error', 'Akses halaman admin memerlukan akun pengelola.');
        redirect('masuk.php');
    }
    if (($user['role'] ?? '') !== 'admin') {
        http_response_code(403);
        require ROOT_PATH . '/403.php';
        exit;
    }
    return $user;
}

/**
 * Cart management in PHP Session
 */
function get_cart(): array
{
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    return $_SESSION['cart'];
}

function cart_count(): int
{
    $total = 0;
    foreach (get_cart() as $item) {
        $total += max(1, (int)($item['quantity'] ?? 1));
    }
    return $total;
}

function status_label(string $status): string
{
    return match ($status) {
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'verifikasi_desain' => 'Verifikasi File Desain',
        'proses_cetak' => 'Proses Cetak & Press',
        'quality_control' => 'Quality Control',
        'dikirim' => 'Dalam Pengiriman',
        'selesai' => 'Selesai Diterima',
        'dibatalkan' => 'Dibatalkan',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
}
