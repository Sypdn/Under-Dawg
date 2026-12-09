<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(503);
        $safeMsg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
        echo '<title>Koneksi Database Diperlukan - Underdawg Kaos Studio</title>';
        echo '<link rel="stylesheet" href="' . htmlspecialchars(base_url('css/includes/db.css'), ENT_QUOTES, 'UTF-8') . '"></head><body>';
        echo '<div class="box"><h1>Konfigurasi Database Belum Siap</h1>';
        echo '<p>Aplikasi tidak dapat terhubung ke MySQL. Pastikan layanan MySQL berjalan dan impor berkas <code>database/schema.sql</code>.</p>';
        echo '<p>Periksa pengaturan kredensial pada <code>includes/config.php</code>.</p>';
        echo '<details><summary>Detail Teknis</summary><pre>' . $safeMsg . '</pre></details>';
        echo '</div></body></html>';
        exit;
    }
}
