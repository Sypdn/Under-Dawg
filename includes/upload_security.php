<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Validate and store uploaded customer artwork securely outside web-executable paths.
 */
function process_secure_artwork_upload(array $file, string $targetSubdir = 'originals'): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'Format pengiriman berkas tidak valid.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $msg = match ($file['error']) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran berkas melebihi batas maksimum 15 MB.',
            UPLOAD_ERR_NO_FILE => 'Tidak ada berkas yang dipilih untuk diunggah.',
            default => 'Terjadi gangguan saat mengunggah berkas (kode ' . (int)$file['error'] . ').',
        };
        return ['ok' => false, 'error' => $msg];
    }

    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'Ukuran berkas harus antara 1 byte hingga 15 MB.'];
    }

    $tmpPath = (string)($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'error' => 'Sumber unggahan tidak terverifikasi.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = (string)$finfo->file($tmpPath);

    $allowedMap = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'image/svg+xml' => 'svg',
        'image/svg' => 'svg',
        'text/xml' => 'svg',
        'application/xml' => 'svg',
        'application/pdf' => 'pdf',
    ];

    if (!isset($allowedMap[$detectedMime])) {
        return [
            'ok' => false,
            'error' => 'Format berkas tidak didukung (' . $detectedMime . '). Gunakan PNG, JPG, WEBP, SVG, atau PDF.',
        ];
    }

    $ext = $allowedMap[$detectedMime];
    $safeDir = trim($targetSubdir, '/');
    $destFolder = STORAGE_PATH . '/' . $safeDir;
    if (!is_dir($destFolder)) {
        mkdir($destFolder, 0750, true);
    }

    $storedFilename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destPath = $destFolder . '/' . $storedFilename;

    $widthPx = 0;
    $heightPx = 0;
    $finalMime = $detectedMime;

    if (in_array($ext, ['png', 'jpg', 'webp'], true)) {
        $info = @getimagesize($tmpPath);
        if ($info === false) {
            return ['ok' => false, 'error' => 'Berkas gambar rusak atau tidak dapat dibaca.'];
        }
        $widthPx = (int)$info[0];
        $heightPx = (int)$info[1];

        if ($widthPx < 200 || $heightPx < 200) {
            return ['ok' => false, 'error' => 'Resolusi gambar terlalu kecil (minimal 200 x 200 piksel).'];
        }

        if (!move_uploaded_file($tmpPath, $destPath)) {
            return ['ok' => false, 'error' => 'Gagal menyimpan berkas ke penyimpanan studio.'];
        }
    } elseif ($ext === 'svg') {
        $rawSvg = (string)file_get_contents($tmpPath);
        if (stripos($rawSvg, '<svg') === false) {
            return ['ok' => false, 'error' => 'Berkas SVG tidak valid.'];
        }
        // Strip DOCTYPE/ENTITY, script tags, foreignObject, and inline event handlers
        $cleanSvg = preg_replace('/<!DOCTYPE[^>]*>/is', '', $rawSvg) ?? '';
        $cleanSvg = preg_replace('/<!ENTITY[^>]*>/is', '', $cleanSvg) ?? '';
        $cleanSvg = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $cleanSvg) ?? '';
        $cleanSvg = preg_replace('#<foreignObject\b[^>]*>.*?</foreignObject>#is', '', $cleanSvg) ?? '';
        $cleanSvg = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/is', '', $cleanSvg) ?? '';
        $cleanSvg = preg_replace('/javascript\s*:/i', '', $cleanSvg) ?? '';
        if (file_put_contents($destPath, $cleanSvg) === false) {
            return ['ok' => false, 'error' => 'Gagal menyimpan berkas SVG ke penyimpanan studio.'];
        }
        $finalMime = 'image/svg+xml';
        $size = (int)filesize($destPath);
    } else {
        // PDF verification header
        $head = (string)file_get_contents($tmpPath, false, null, 0, 8);
        if (!str_starts_with($head, '%PDF-')) {
            return ['ok' => false, 'error' => 'Header berkas PDF tidak valid.'];
        }
        if (!move_uploaded_file($tmpPath, $destPath)) {
            return ['ok' => false, 'error' => 'Gagal menyimpan dokumen PDF.'];
        }
    }

    $originalClean = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename((string)($file['name'] ?? 'artwork.' . $ext)));

    return [
        'ok' => true,
        'original_filename' => $originalClean ?: ('artwork.' . $ext),
        'stored_filename' => $storedFilename,
        'relative_path' => $safeDir . '/' . $storedFilename,
        'mime_type' => $finalMime,
        'file_size' => $size,
        'width_px' => $widthPx,
        'height_px' => $heightPx,
    ];
}
