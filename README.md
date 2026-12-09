# Underdawg Kaos Studio

Website studio sablon dan produksi kaos kustom. Pelanggan merancang desain kaos langsung di browser, mengirim berkas siap cetak, memesan, lalu melacak produksinya. Admin mengelola pesanan, model kain, harga, dan laporan.

Dibangun dengan **PHP 8 (tanpa framework) + MySQL/MariaDB + HTML/CSS/JS murni**. Tidak ada dependensi Composer atau npm.

---

## Fitur

**Untuk pelanggan**
- **Beranda**: pengenalan studio, simulasi platen 3D (ganti warna kaos, tarik rakel, bedah layer), dan lembar spesifikasi teknis.
- **Katalog Bahan**: daftar model dan jenis kain (GSM, warna), filter kategori, pilihan warna, tombol ke studio.
- **Studio Desain** (`editor.php`): kanvas mockup kaos.
  - Tambah teks (gaya huruf, warna) dan unggah gambar/logo (PNG, JPG, SVG).
  - Geser, skala, putar, rata tengah, dan hapus elemen. Setiap elemen adalah layer.
  - Sisi depan dan belakang, putar 3D, unduh mockup PNG.
  - Pilih model kain, warna, ukuran, jumlah, teknik sablon, dan bidang cetak.
  - Harga dihitung langsung di halaman, lalu desain disimpan ke keranjang.
- **Kirim File Cetak**: unggah berkas siap cetak (PNG, JPG, WebP, SVG, PDF, maksimal 15 MB, resolusi gambar minimal 200 x 200 px).
- **Keranjang dan checkout**: ubah jumlah, hapus item, isi data pengiriman, buat pesanan produksi.
- **Lacak Produksi**: cek status pesanan dengan kode pesanan dan email pemesan.
- **Akun**: daftar, masuk, keluar, riwayat pesanan.
- **Panduan Cetak**: FAQ dengan pencarian.

**Untuk admin** (folder `admin/`)
- **Dashboard**: ringkasan pesanan.
- **Pesanan**: ubah status, isi kurir dan nomor resi, unggah bukti proof, unduh berkas desain pelanggan.
- **Produk**: tambah, ubah, aktifkan/nonaktifkan model kain.
- **Harga**: atur aturan harga (teknik sablon, ukuran bidang cetak, diskon kuantitas).
- **Laporan**: rekap pesanan dan pendapatan.

**Status pesanan**: `menunggu_pembayaran`, `verifikasi_desain`, `proses_cetak`, `quality_control`, `dikirim`, `selesai`, `dibatalkan`. Setiap perubahan tercatat di riwayat (`order_logs`).

---

## Kebutuhan

- PHP 8.1 atau lebih baru dengan ekstensi `pdo_mysql`, `fileinfo`, `gd`, `mbstring`
- MySQL 8.0+ atau MariaDB 10.5+
- Apache (XAMPP atau Laragon). File `.htaccess` memakai `mod_rewrite` dan `mod_authz_core` jika tersedia. Nginx perlu aturan tambahan (lihat bagian Laragon)

---

## Cara memasang (XAMPP)

1. Salin folder proyek ke `C:\xampp\htdocs\UnderDawg` (atau ke root web, keduanya didukung karena URL dasar dihitung otomatis).
2. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Buka phpMyAdmin, tab **Import**, pilih `database/schema.sql`, lalu jalankan. Skrip ini membuat database `underdawg_studio`, semua tabel, dan data contoh.
4. Jika MySQL kamu memakai password atau user lain, atur lewat `includes/config.php` atau variabel lingkungan:

   | Variabel | Bawaan |
   |---|---|
   | `UDW_DB_HOST` | `localhost` |
   | `UDW_DB_PORT` | `3306` |
   | `UDW_DB_NAME` | `underdawg_studio` |
   | `UDW_DB_USER` | `root` |
   | `UDW_DB_PASS` | (kosong) |

5. Pastikan folder `storage/uploads/` dapat ditulis oleh PHP. Di Linux: `chmod -R 775 storage/uploads`.
6. Buka `http://localhost/UnderDawg/`.

## Cara memasang (Laragon)

1. Salin folder proyek ke `C:\laragon\www\UnderDawg`.
2. Buka Laragon, klik **Start All** (Apache + MySQL/MariaDB). Disarankan memakai **Apache**, bukan Nginx (lihat catatan di bawah).
3. Impor database: klik kanan ikon Laragon, **Database**, lalu **phpMyAdmin** atau **HeidiSQL** (bawaan Laragon). Impor `database/schema.sql`. Lewat terminal Laragon juga bisa:

   ```bash
   mysql -u root < C:\laragon\www\UnderDawg\database\schema.sql
   ```

   User bawaan Laragon adalah `root` tanpa password, sama dengan nilai bawaan di `includes/config.php`, jadi tidak perlu mengubah apa pun.
4. Pastikan ekstensi PHP aktif: menu Laragon, **PHP**, **Extensions**, centang `pdo_mysql`, `fileinfo`, `mbstring` (biasanya sudah aktif).
5. Buka salah satu alamat ini:
   - `http://localhost/UnderDawg/`
   - `http://UnderDawg.test/` (Laragon membuat host virtual otomatis dari nama folder; jika tidak muncul, klik kanan Laragon, **Apache**, **Reload**, atau **Menu > Tools > Auto virtual hosts**).
   
   Kedua alamat berfungsi karena URL dasar dihitung otomatis.

Akun admin dan peringatan `DROP TABLE` sama seperti di bagian XAMPP.

### Catatan penting: Apache vs Nginx

Perlindungan folder `storage/`, `includes/`, dan `database/` memakai `.htaccess`, yang **hanya dibaca Apache**. Jika Laragon kamu berjalan dengan **Nginx**, file itu diabaikan dan berkas unggahan serta skema database bisa diakses langsung lewat URL. Pilih salah satu:

- Ganti ke Apache: menu Laragon, **Preferences**, **Services & Ports**, pilih Apache.
- Atau tetap Nginx dan tambahkan aturan ini ke blok `server` pada host virtual (belum saya uji di Nginx):

  ```nginx
  location ~ ^/(UnderDawg/)?(storage|includes|database)/ { deny all; return 404; }
  location ~ ^/(UnderDawg/)?\.ht { deny all; }
  ```

  Sesuaikan awalan `UnderDawg/` jika proyek ada di root host virtual.

### Akun admin bawaan

| | |
|---|---|
| Email | `admin@underdawg.local` |
| Password | `AdminUnderdawg2026!` |

**Ganti password ini sebelum situs dipakai publik.** Buat hash baru dengan:

```bash
php -r "echo password_hash('PasswordBaruKamu', PASSWORD_BCRYPT);"
```

lalu perbarui kolom `password_hash` pada tabel `users` untuk akun admin.

> **Peringatan:** `schema.sql` berisi perintah `DROP TABLE`. Mengimpornya ulang pada database yang sudah berisi data akan **menghapus semua data**. Gunakan hanya untuk pemasangan awal.

---

## Struktur folder

```
UnderDawg/
├── index.php              Beranda
├── katalog.php            Katalog bahan
├── editor.php             Studio desain kaos
├── kirim-gambar.php       Unggah berkas siap cetak
├── keranjang.php          Keranjang dan checkout
├── lacak.php              Lacak produksi
├── bantuan.php            Panduan cetak (FAQ)
├── masuk.php / daftar.php / keluar.php / akun.php
├── preview_file.php       Menyajikan pratinjau gambar desain (dengan cek kepemilikan)
├── download_design.php    Unduh berkas desain/proof (pemilik atau admin saja)
├── 403.php / 404.php      Halaman galat
├── admin/                 Dashboard, pesanan, produk, harga, laporan
├── api/
│   ├── save_design.php    Simpan desain dari editor ke keranjang
│   ├── upload_custom.php  Unggah berkas cetak
│   └── cart_action.php    Ubah jumlah dan hapus item keranjang
├── includes/
│   ├── config.php         Konfigurasi, sesi, URL dasar
│   ├── db.php             Koneksi PDO
│   ├── security.php       CSRF, rate limit, escape, token pemilik, flash message
│   ├── upload_security.php Validasi dan pembersihan berkas unggahan
│   ├── pricing.php        Perhitungan harga
│   ├── header.php / footer.php
├── assets/
│   ├── css/app.css
│   ├── js/app.js          Menu mobile dan perilaku umum
│   ├── js/motion-3d.js    Efek scroll, platen 3D, animasi masuk
│   ├── js/studio-canvas.js Logika kanvas editor
│   └── images/underdawg-logo.png
├── database/schema.sql    Skema dan data contoh
├── storage/uploads/       Berkas unggahan (tidak bisa diakses langsung dari web)
├── robots.txt / sitemap.xml
└── .htaccess
```

### Tabel database

`users`, `products`, `pricing_rules`, `designs`, `custom_uploads`, `orders`, `order_items`, `order_logs`.

---

## Perhitungan harga

Harga satu item dihitung di server (`includes/pricing.php`) dari:

- harga dasar model kain,
- biaya teknik sablon (`method_*`) dan ukuran bidang cetak (`size_*`) dari tabel `pricing_rules`,
- diskon kuantitas bertingkat (contoh: 12 pcs mendapat 8%, 50 pcs mendapat 22%).

Angka di editor hanya tampilan. Server menghitung ulang saat desain disimpan ke keranjang, jadi manipulasi di browser tidak mengubah harga. Semua nilai bisa diubah admin di halaman **Harga**.

---

## Keamanan

- **CSRF**: token pada semua formulir dan permintaan API yang mengubah data.
- **Kata sandi**: disimpan dengan bcrypt; ID sesi diperbarui setelah login.
- **Sesi**: cookie `HttpOnly`, `SameSite=Lax`, `Secure` otomatis di HTTPS.
- **Query**: semua memakai prepared statement PDO.
- **Output**: semua data dinamis di-escape, termasuk JSON yang disematkan ke halaman. Teks layer dan kode desain dirender dengan `textContent`, bukan `innerHTML`.
- **Unggahan**:
  - Tipe berkas diperiksa dari isi (MIME), bukan ekstensi.
  - Nama file diacak.
  - SVG dibersihkan dari `<script>` dan atribut `on...`.
  - Ukuran dibatasi 15 MB.
  - Folder `storage/` ditolak oleh `.htaccess`. Berkas hanya keluar lewat `preview_file.php` dan `download_design.php` setelah cek kepemilikan.
- **Pemilik desain**: memakai token sesi stabil (`owner_token()`), sehingga pratinjau desain tamu tetap muncul setelah login atau daftar.
- **Pembatasan percobaan**: login, unggah, dan pelacakan pesanan dibatasi lajunya.
- **Admin**: semua halaman `admin/` dan API terkait memeriksa peran admin.

---

## Tampilan dan animasi

- Gaya: kertas krem, tinta hitam, aksen merah; bayangan keras tanpa blur. Tidak memakai glassmorphism, gradien pelangi, atau ilustrasi kartun (mengikuti aturan anti-slop).
- **Tanpa animasi yang bereaksi pada pointer.** Tidak ada efek miring kartu, pil geser di menu, atau rotasi yang mengikuti mouse.
- Animasi yang bergerak sendiri: header turun saat halaman dibuka, judul hero naik berurutan, elemen muncul dengan efek 3D saat di-scroll, platen di beranda bergoyang pelan, angka keranjang berdenyut saat desain disimpan, kilau pada tombol aksen.
- Semua animasi otomatis mati jika perangkat mengaktifkan **reduce motion**.
- Responsif: menu menjadi drawer di bawah 1180 px; layout editor satu kolom di bawah 1200 px.

---

## Riwayat perbaikan

**Header**
- Pil hitam geser yang salah posisi (menutupi "Beranda/Katalog Bahan" dan membuat "Studio Desain" tak terbaca) dihapus; menu aktif memakai latar hitam biasa.
- Teks "Keranjang ( 0 )" berspasi aneh, kini "Keranjang (0)".
- Blur di header dihapus.

**Bug kode**
- Parse error PHP di `upload_security.php` (regex bertanda kutip) yang membuat unggahan gagal total.
- Hash password admin di `schema.sql` tidak cocok dengan password yang didokumentasikan.
- Pratinjau desain hilang setelah login/daftar (kini memakai `owner_token()`).
- Layout keranjang dan admin produk tetap dua kolom di HP karena inline style.
- Tambah produk dengan nama yang sama menyebabkan slug bentrok.
- Kotak teks editor menyisakan spasi di depan setelah dikosongkan.
- Pesan "tidak ditemukan" pada pencarian panduan tidak terlihat.
- Filter SVG diperketat (termasuk `onload=` tanpa tanda kutip); JSON konfigurasi diamankan terhadap `</script>`; ukuran `canvas_json` dibatasi 200 KB.
- `ErrorDocument` di `.htaccess` dihapus karena rusak di subfolder.
- Contoh akun demo dihapus dari halaman lacak.

---

## Catatan sebelum online

- Ganti password admin (lihat di atas).
- Isi `sitemap.xml` dan `robots.txt` dengan URL lengkap domainmu; Google Search Console membutuhkan alamat absolut.
- Pasang HTTPS agar cookie sesi bertanda `Secure`.
- Hapus pesanan contoh `UDW-2026-0001` dari database jika tidak diperlukan.
- Pesan galat koneksi database saat ini ditampilkan apa adanya (nyaman untuk pengembangan). Untuk produksi, sembunyikan detailnya.
- Belum diuji di Safari dan Firefox, serta di perangkat HP asli.