<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security.php';

$type = (string)($_GET['type'] ?? 'design');
$code = trim((string)($_GET['code'] ?? ''));

if ($code === '') {
    http_response_code(400);
    exit('Parameter kode tidak valid.');
}

$currentUser = current_user();
$sessionId = owner_token();

if ($type === 'design') {
    $stmt = db()->prepare('SELECT * FROM designs WHERE design_code = ? LIMIT 1');
    $stmt->execute([$code]);
    $row = $stmt->fetch();

    if (!$row) {
        http_response_code(404);
        exit('Pratinjau tidak ditemukan.');
    }

    $allowed = ($currentUser && (($currentUser['role'] ?? '') === 'admin' || (int)$row['user_id'] === (int)$currentUser['id']))
        || hash_equals((string)$row['session_id'], $sessionId);

    if (!$allowed) {
        http_response_code(403);
        exit('Akses ditolak.');
    }

    $safeFile = basename((string)$row['preview_path']);
    $fullPath = STORAGE_PATH . '/previews/' . $safeFile;
    if (!is_file($fullPath)) {
        http_response_code(404);
        exit('Berkas fisik tidak ditemukan.');
    }

    header('Content-Type: image/png');
    header('Content-Length: ' . filesize($fullPath));
    header('Cache-Control: private, max-age=3600');
    readfile($fullPath);
    exit;
}

http_response_code(404);
exit('Tipe berkas tidak dikenali.');
