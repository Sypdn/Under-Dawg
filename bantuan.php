<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security.php';

$pageTitle = 'Panduan Cetak & Tanya Jawab | ' . APP_NAME;
$activeNav = 'bantuan';

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="section-header">
    <div>
      <p class="mono-meta">STANDAR PRA-CETAK &amp; PERAWATAN</p>
      <h1>Panduan Persiapan File &amp; Produksi</h1>
    </div>
  </div>

  <div class="card faq-search-card">
    <div class="field">
      <label for="faqSearchInput">Cari Topik Panduan</label>
      <input type="text" id="faqSearchInput" placeholder="Ketik kata kunci: DPI, DTF, Plastisol, ukuran A3, cuci...">
    </div>
  </div>

  <div id="faqList">
    <details class="faq-item" open>
      <summary>Berapa resolusi dan format berkas minimal agar hasil cetak tidak pecah?</summary>
      <p>Gunakan berkas raster (PNG atau JPG) dengan kerapatan minimal 300 DPI pada dimensi fisik cetak sebenarnya (misalnya 29 x 42 cm untuk ukuran A3). Untuk logo dan tipografi tajam, sangat disarankan mengirim berkas vektor SVG atau PDF dengan font yang sudah diubah menjadi kurva (outlined).</p>
    </details>

    <details class="faq-item">
      <summary>Apa perbedaan utama sablon DTF dan Plastisol manual?</summary>
      <p>DTF (Direct to Film) mencetak tinta pigmen penuh warna ke atas film transfer lalu dipres ke kain, cocok untuk ilustrasi gradasi dan pesanan satuan. Plastisol adalah tinta berbasis minyak yang disablon langsung melalui screen mesh, menghasilkan warna pekat dengan tekstur doff khas untuk produksi merchandise komunitas.</p>
    </details>

    <details class="faq-item">
      <summary>Berapa ukuran standar area cetak Logo Dada, A4, dan A3?</summary>
      <p>Logo Dada memiliki batas maksimum 10 x 10 cm (biasanya diletakkan di dada kiri). Area A4 mencakup bidang hingga 21 x 29 cm, sedangkan area A3 mencakup bidang lebar hingga 29 x 42 cm di bagian depan atau punggung kaos.</p>
    </details>

    <details class="faq-item">
      <summary>Berapa lama waktu pengerjaan pesanan satuan dan lusinan?</summary>
      <p>Pesanan satuan dengan metode DTF atau Polyflex dikerjakan dalam 2 hingga 3 hari kerja setelah pembayaran dan verifikasi file selesai. Pesanan lusinan (12 pcs ke atas) atau metode Plastisol manual membutuhkan 4 hingga 7 hari kerja.</p>
    </details>

    <details class="faq-item">
      <summary>Bagaimana cara merawat kaos sablon agar tidak mudah retak?</summary>
      <p>Balik bagian dalam kaos keluar saat mencuci dan menjemur, hindari pemutih pakaian, serta jangan menyetrika langsung di atas permukaan gambar sablon (lapisi kain tipis atau setrika dari sisi dalam).</p>
    </details>
  </div>

  <div id="faqEmptyNotice" class="empty-state faq-empty-notice">
    <p>Topik yang dicari belum ditemukan pada daftar panduan.</p>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
