<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security.php';
http_response_code(404);
$pageTitle = '404 Halaman Tidak Ditemukan | ' . APP_NAME;
require __DIR__ . '/includes/header.php';
?>
<div class="container page-error-container">
  <div class="card card-elevated">
    <p class="mono-meta">KODE STATUS 404</p>
    <h1>Halaman Tidak Ditemukan</h1>
    <p>Alamat tautan yang Anda buka mungkin telah dipindahkan atau tidak tersedia.</p>
    <div class="page-error-actions">
      <a href="<?= e(base_url('index.php')) ?>" class="btn btn-ink">Ke Beranda Studio</a>
      <a href="<?= e(base_url('katalog.php')) ?>" class="btn btn-outline">Buka Katalog Bahan</a>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
