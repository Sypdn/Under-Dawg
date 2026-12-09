<?php
declare(strict_types=1);
?>
  </main>

  <footer class="site-footer">
    <div class="container footer-inner">
      <div class="footer-brand">
        <a class="brand-mark" href="<?= e(base_url('index.php')) ?>" aria-label="Beranda Underdawg Kaos Studio">
          <img class="brand-logo" src="<?= e(base_url('assets/images/underdawg-logo.png')) ?>" alt="Underdawg Kaos Studio" width="88" height="88" loading="lazy">
        </a>
        <p>Produksi kaos sablon satuan maupun lusinan dengan standar pemisahan warna rapi, kain katun terukur, dan pratinjau cetak transparan.</p>
      </div>

      <div class="footer-links">
        <div>
          <p class="footer-heading">Layanan Studio</p>
          <ul>
            <li><a href="<?= e(base_url('index.php')) ?>">Beranda Studio</a></li>
            <li><a href="<?= e(base_url('katalog.php')) ?>">Katalog Bahan Kaos</a></li>
            <li><a href="<?= e(base_url('editor.php')) ?>">Editor Mockup Interaktif</a></li>
            <li><a href="<?= e(base_url('kirim-gambar.php')) ?>">Unggah File 300 DPI</a></li>
            <li><a href="<?= e(base_url('lacak.php')) ?>">Lacak Status Pesanan</a></li>
          </ul>
        </div>
        <div>
          <p class="footer-heading">Informasi Teknis</p>
          <ul>
            <li><a href="<?= e(base_url('bantuan.php')) ?>">Panduan Ukuran &amp; Resolusi</a></li>
            <li><a href="<?= e(base_url('keranjang.php')) ?>">Ringkasan Keranjang</a></li>
            <li><a href="<?= e(base_url('daftar.php')) ?>">Daftar Akun Pelanggan</a></li>
            <li><a href="<?= e(base_url('masuk.php')) ?>">Masuk Akun</a></li>
          </ul>
        </div>
      </div>
    </div>

    <div class="container footer-bottom">
      <p>&copy; <?= date('Y') ?> Underdawg Kaos Studio. Seluruh hak cipta dilindungi.</p>
      <p class="mono-meta">Spesifikasi File: PNG / SVG / PDF 300 DPI &bull; Toleransi Jahit &plusmn;1.5 cm</p>
    </div>
  </footer>

  <script src="<?= e(base_url('assets/js/app.js')) ?>" defer></script>
  <script src="<?= e(base_url('assets/js/motion-3d.js')) ?>" defer></script>
  <?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
    <?php foreach ($extraScripts as $scriptPath): ?>
      <script src="<?= e(base_url($scriptPath)) ?>" defer></script>
    <?php endforeach; ?>
  <?php endif; ?>
</body>
</html>
