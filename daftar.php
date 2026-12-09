<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security.php';

if (is_logged_in()) {
    redirect('akun.php');
}

$pageTitle = 'Daftar Akun Pelanggan | ' . APP_NAME;
$activeNav = 'masuk';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    if (!check_rate_limit('register', 6, 300)) {
        set_flash('error', 'Terlalu banyak percobaan pendaftaran. Silakan tunggu beberapa menit.');
        redirect('daftar.php');
    }

    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        set_flash('error', 'Pastikan nama terisi, email valid, dan kata sandi minimal 8 karakter.');
        redirect('daftar.php');
    }

    $exists = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $exists->execute([$email]);
    if ($exists->fetch()) {
        set_flash('error', 'Alamat email tersebut sudah terdaftar.');
        redirect('daftar.php');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = db()->prepare('INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$name, $email, $phone, $hash, 'customer']);

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)db()->lastInsertId();

    set_flash('success', 'Akun pelanggan berhasil dibuat.');
    redirect('akun.php');
}

require __DIR__ . '/includes/header.php';
?>

<div class="container auth-container auth-register-container">
  <div class="card card-elevated">
    <p class="mono-meta">PENDAFTARAN PELANGGAN BARU</p>
    <h1>Buat Akun Studio</h1>

    <form method="post" action="<?= e(base_url('daftar.php')) ?>" class="form-grid">
      <?= csrf_field() ?>

      <div class="field">
        <label for="regName">Nama Lengkap / Nama Brand</label>
        <input type="text" id="regName" name="name" required autocomplete="name">
      </div>

      <div class="field">
        <label for="regEmail">Alamat Email</label>
        <input type="email" id="regEmail" name="email" required autocomplete="email">
      </div>

      <div class="field">
        <label for="regPhone">Nomor WhatsApp</label>
        <input type="tel" id="regPhone" name="phone" required autocomplete="tel">
      </div>

      <div class="field">
        <label for="regPass">Kata Sandi (Minimal 8 Karakter)</label>
        <input type="password" id="regPass" name="password" minlength="8" required autocomplete="new-password">
      </div>

      <button type="submit" class="btn btn-accent btn-block">Daftar Akun</button>
    </form>

    <p class="auth-footer">
      Sudah punya akun? <a href="<?= e(base_url('masuk.php')) ?>">Masuk di sini</a>.
    </p>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
