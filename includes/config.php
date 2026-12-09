<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

define('APP_NAME', 'Underdawg Kaos Studio');
define('APP_TAGLINE', 'Studio Sablon & Produksi Kaos Kustom');
define('ROOT_PATH', dirname(__DIR__));
define('STORAGE_PATH', ROOT_PATH . '/storage/uploads');
define('MAX_UPLOAD_BYTES', 15 * 1024 * 1024); // 15 MB

// Database configuration (supports environment overrides)
define('DB_HOST', getenv('UDW_DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('UDW_DB_PORT') ?: '3306');
define('DB_NAME', getenv('UDW_DB_NAME') ?: 'underdawg_studio');
define('DB_USER', getenv('UDW_DB_USER') ?: 'root');
define('DB_PASS', getenv('UDW_DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Compute dynamic base URL path so app works in subdirectory (/UnderDawg) or web root (/).
 */
function base_url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
        $appRoot = realpath(ROOT_PATH);
        if ($docRoot && $appRoot) {
            $normDoc = rtrim(str_replace('\\', '/', $docRoot), '/');
            $normApp = rtrim(str_replace('\\', '/', $appRoot), '/');
            if ($normApp === $normDoc) {
                $base = '';
            } elseif (str_starts_with($normApp, $normDoc . '/')) {
                $base = substr($normApp, strlen($normDoc));
            }
        }
        if ($base === null) {
            $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
            $scriptDir = preg_replace('#/(admin|api)$#', '', $scriptDir);
            $base = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');
        }
    }
    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? ($base === '' ? '/' : $base . '/') : ($base . '/' . $cleanPath);
}
