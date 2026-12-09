<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security.php';

$type = (string)($_GET['type'] ?? 'design');
$code = trim((string)($_GET['code'] ?? ''));
$orderCode = trim((string)($_GET['order'] ?? ''));
$emailParam = trim((string)($_GET['email'] ?? ''));
$currentUser = current_user();
$sessionId = owner_token();

if ($type === 'design' && $code !== '') {
    $stmt = db()->prepare('SELECT * FROM designs WHERE design_code = ? LIMIT 1');
    $stmt->execute([$code]);
    $row = $stmt->fetch();

    if (!$row) {
        http_response_code(404);
        exit('Desain tidak ditemukan.');
    }

    $allowed = ($currentUser && (($currentUser['role'] ?? '') === 'admin' || (int)$row['user_id'] === (int)$currentUser['id']))
        || hash_equals((string)$row['session_id'], $sessionId);

    if (!$allowed) {
        http_response_code(403);
        exit('Akses unduhan ditolak.');
    }

    $safeFile = basename((string)$row['preview_path']);
    $fullPath = STORAGE_PATH . '/previews/' . $safeFile;
    if (!is_file($fullPath)) {
        http_response_code(404);
        exit('Berkas tidak ditemukan.');
    }

    header('Content-Type: image/png');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9_-]/', '', $code) . '.png"');
    header('Content-Length: ' . filesize($fullPath));
    readfile($fullPath);
    exit;
}

if ($type === 'upload' && $code !== '') {
    if (!is_admin()) {
        http_response_code(403);
        exit('Hanya operator admin yang dapat mengunduh berkas master pelanggan.');
    }

    $stmt = db()->prepare('SELECT * FROM custom_uploads WHERE upload_code = ? LIMIT 1');
    $stmt->execute([$code]);
    $row = $stmt->fetch();
    if (!$row) {
        http_response_code(404);
        exit('Berkas unggahan tidak ditemukan.');
    }

    $safeFile = basename((string)$row['stored_filename']);
    $fullPath = STORAGE_PATH . '/originals/' . $safeFile;
    if (!is_file($fullPath)) {
        http_response_code(404);
        exit('Berkas fisik tidak ditemukan.');
    }

    header('Content-Type: ' . $row['mime_type']);
    header('Content-Disposition: attachment; filename="' . basename((string)$row['original_filename']) . '"');
    header('Content-Length: ' . filesize($fullPath));
    readfile($fullPath);
    exit;
}

if ($type === 'proof' && $orderCode !== '') {
    $stmt = db()->prepare('SELECT * FROM orders WHERE order_code = ? LIMIT 1');
    $stmt->execute([$orderCode]);
    $order = $stmt->fetch();
    if (!$order || empty($order['proof_path'])) {
        http_response_code(404);
        exit('Foto proof belum tersedia.');
    }

    $isOwner = $currentUser && (
        ($currentUser['role'] ?? '') === 'admin'
        || ((int)($order['user_id'] ?? 0) === (int)$currentUser['id'])
        || strcasecmp((string)$order['customer_email'], (string)$currentUser['email']) === 0
    );
    $emailMatches = $emailParam !== '' && strcasecmp((string)$order['customer_email'], $emailParam) === 0;

    if (!$isOwner && !$emailMatches) {
        http_response_code(403);
        exit('Akses unduhan foto proof ditolak.');
    }

    $safeFile = basename((string)$order['proof_path']);
    $fullPath = STORAGE_PATH . '/proofs/' . $safeFile;
    if (!is_file($fullPath)) {
        http_response_code(404);
        exit('Berkas proof tidak ditemukan.');
    }

    $mime = mime_content_type($fullPath) ?: 'application/octet-stream';
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="proof-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $orderCode) . '.' . pathinfo($safeFile, PATHINFO_EXTENSION) . '"');
    header('Content-Length: ' . filesize($fullPath));
    readfile($fullPath);
    exit;
}

http_response_code(400);
exit('Permintaan unduhan tidak valid.');
