<?php
declare(strict_types=1);

require_once __DIR__ . '/security.php';

$pageTitle = $pageTitle ?? APP_NAME;
$pageDescription = $pageDescription ?? 'Studio sablon kaos kustom DTF, Plastisol, dan Polyflex dengan editor desain interaktif serta pengecekan file cetak.';
$activeNav = $activeNav ?? '';
$currentUser = current_user();
$cartTotalItems = cart_count();
$flash = get_flash();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="stylesheet" href="<?= e(base_url('css/app.css')) ?>">
  <?php if ($activeNav === 'admin'): ?>
    <link rel="stylesheet" href="<?= e(base_url('css/admin.css')) ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= e(base_url('css/' . ($activeNav === 'admin' ? 'admin/' : '') . basename((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'), '.php') . '.css')) ?>">
</head>
<body>
  <a class="skip-link" href="#main-content">Langsung ke konten utama</a>

  <header class="site-header">
    <div class="container header-inner">
      <a class="brand-mark" href="<?= e(base_url('index.php')) ?>" aria-label="Beranda Underdawg Kaos Studio">
        <img class="brand-logo" src="<?= e(base_url('assets/images/underdawg-logo.png')) ?>" alt="Underdawg Kaos Studio" width="56" height="56">
      </a>

      <button
        type="button"
        class="nav-toggle"
        id="navToggle"
        aria-expanded="false"
        aria-controls="primaryNav"
        aria-label="Buka menu navigasi">
        Menu
      </button>

      <nav class="primary-nav" id="primaryNav" aria-label="Navigasi Utama">
        <ul>
          <li><a href="<?= e(base_url('index.php')) ?>" class="<?= $activeNav === 'home' ? 'is-active' : '' ?>">Beranda</a></li>
          <li><a href="<?= e(base_url('katalog.php')) ?>" class="<?= $activeNav === 'katalog' ? 'is-active' : '' ?>">Katalog Bahan</a></li>
          <li><a href="<?= e(base_url('editor.php')) ?>" class="<?= $activeNav === 'editor' ? 'is-active' : '' ?>">Studio Desain</a></li>
          <li><a href="<?= e(base_url('kirim-gambar.php')) ?>" class="<?= $activeNav === 'kirim' ? 'is-active' : '' ?>">Kirim File Cetak</a></li>
          <li><a href="<?= e(base_url('lacak.php')) ?>" class="<?= $activeNav === 'lacak' ? 'is-active' : '' ?>">Lacak Produksi</a></li>
          <li><a href="<?= e(base_url('bantuan.php')) ?>" class="<?= $activeNav === 'bantuan' ? 'is-active' : '' ?>">Panduan Cetak</a></li>
        </ul>

        <div class="nav-actions">
          <a href="<?= e(base_url('keranjang.php')) ?>" class="btn btn-outline btn-sm <?= $activeNav === 'keranjang' ? 'is-active' : '' ?>">
            <span>Keranjang (<span id="headerCartCount"><?= (int)$cartTotalItems ?></span>)</span>
          </a>

          <?php if ($currentUser): ?>
            <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
              <a href="<?= e(base_url('admin/index.php')) ?>" class="btn btn-ink btn-sm <?= $activeNav === 'admin' ? 'is-active' : '' ?>">Meja Admin</a>
            <?php else: ?>
              <a href="<?= e(base_url('akun.php')) ?>" class="btn btn-ink btn-sm <?= $activeNav === 'akun' ? 'is-active' : '' ?>">Akun Saya</a>
            <?php endif; ?>
          <?php else: ?>
            <a href="<?= e(base_url('masuk.php')) ?>" class="btn btn-ink btn-sm <?= $activeNav === 'masuk' ? 'is-active' : '' ?>">Masuk</a>
          <?php endif; ?>
        </div>
      </nav>
    </div>
    <div class="header-scroll-tail" id="headerScrollTail" aria-hidden="true"></div>
  </header>

  <?php if ($flash): ?>
    <div class="container">
      <div class="alert alert-<?= e($flash['type']) ?>" role="status" id="flashBanner">
        <span><?= e($flash['message']) ?></span>
        <button type="button" class="alert-close" aria-label="Tutup pemberitahuan" data-dismiss-flash>&times;</button>
      </div>
    </div>
  <?php endif; ?>

  <main id="main-content" class="site-main">
