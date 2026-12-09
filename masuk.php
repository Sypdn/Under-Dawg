<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/index.php' : 'akun.php');
}

$pageTitle = 'Masuk Akun | ' . APP_NAME;
$activeNav = 'masuk';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    if (!check_rate_limit('login', 8, 300)) {
        set_flash('error', 'Terlalu banyak percobaan masuk. Tunggu beberapa menit sebelum mencoba lagi.');
        redirect('masuk.php');
    }

    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $stmt = db()->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string)$user['password_hash'])) {
        set_flash('error', 'Email atau kata sandi tidak sesuai.');
        redirect('masuk.php');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];

    set_flash('success', 'Selamat datang kembali, ' . $user['name'] . '.');
    redirect($user['role'] === 'admin' ? 'admin/index.php' : 'akun.php');
}

require __DIR__ . '/includes/header.php';
?>

<div class="container auth-container">
  <div class="card card-elevated">
    <p class="mono-meta">AKSES PELANGGAN &amp; WORKSHOP</p>
    <h1>Masuk ke Akun</h1>

    <form method="post" action="<?= e(base_url('masuk.php')) ?>" class="form-grid">
      <?= csrf_field() ?>

      <div class="field">
        <label for="loginEmail">Alamat Email</label>
        <input type="email" id="loginEmail" name="email" required autocomplete="email">
      </div>

      <div class="field">
        <label for="loginPassword">Kata Sandi</label>
        <input type="password" id="loginPassword" name="password" required autocomplete="current-password">
      </div>

      <button type="submit" class="btn btn-accent btn-block">Masuk Sekarang</button>
    </form>

    <p class="auth-footer">
      Belum memiliki akun? <a href="<?= e(base_url('daftar.php')) ?>">Daftar akun pelanggan baru</a>.
    </p>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
