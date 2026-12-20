<?php
require __DIR__ . '/includes/bootstrap.php';
if (user()) redirect(user()['role'] === 'admin' ? 'admin/index.php' : 'index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = db()->prepare('SELECT * FROM users WHERE email = ?'); $st->execute([trim($_POST['email'] ?? '')]); $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'role' => $u['role']];
        redirect($u['role'] === 'admin' ? 'admin/index.php' : 'index.php');
    }
    $error = 'Email atau kata sandi salah.';
}
$pageTitle = 'Masuk';
require __DIR__ . '/partials/header.php';
?>
<div class="auth">
  <section class="l photo">
    <strong class="serif" style="font-size:24px"><?= e(SITE_NAME) ?></strong>
    <div>
      <h1 class="serif">Selamat datang kembali</h1>
      <p>Masuk untuk melanjutkan pesanan Anda.</p>
      <ul class="checks">
        <li>Pesan ulang dengan cepat</li>
        <li>Cek status pesanan</li>
        <li>Lihat riwayat pesanan</li>
      </ul>
    </div>
    <div class="strip" aria-hidden="true">
    <div style="background-image:url('<?= url('uploads/original.jpg') ?>')"></div>
    <div style="background-image:url('<?= url('uploads/cokelat.jpg') ?>')"></div>
    <div style="background-image:url('<?= url('uploads/pandan-butter.jpg') ?>')"></div>
    </div>
  </section>
  <section class="r"><div><h2 style="font-size:30px;margin-bottom:20px">Masuk</h2>
    <?php if ($error): ?><div class="err"><?= e($error) ?></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?>
      <label for="email">Email</label><input id="email" name="email" type="email" required>
      <label for="password">Kata sandi</label><input id="password" name="password" type="password" required>
      <button class="btn block">Masuk</button></form>
    <p>Belum punya akun? <a href="<?= url('register.php') ?>"><strong>Daftar</strong></a></p></div></section>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>