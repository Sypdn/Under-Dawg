<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security.php';
http_response_code(403);
$pageTitle = '403 Akses Ditolak | ' . APP_NAME;
require __DIR__ . '/includes/header.php';
?>
<div class="container page-error-container">
  <div class="card card-elevated">
    <p class="mono-meta">KODE STATUS 403</p>
    <h1>Akses ke Halaman Ini Dibatasi</h1>
    <p>Anda tidak memiliki izin untuk membuka sumber daya atau direktori ini.</p>
    <a href="<?= e(base_url('index.php')) ?>" class="btn btn-ink">Kembali ke Beranda</a>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
