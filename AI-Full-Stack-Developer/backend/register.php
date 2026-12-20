<?php
require __DIR__ . '/includes/bootstrap.php';
if (user()) redirect('index.php');
$errors = []; $v = ['name' => '', 'phone' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $pw = $_POST['password'] ?? '';
    $r = validate($_POST, [
        'name'     => ['label' => 'Nama', 'required' => true, 'max' => 100],
        'phone'    => ['label' => 'Nomor WhatsApp', 'type' => 'phone', 'required' => true],
        'email'    => ['label' => 'Email', 'type' => 'email', 'required' => true, 'max' => 120],
        'password' => ['label' => 'Kata sandi', 'required' => true, 'min' => 6, 'max' => 72, 'trim' => false,
                       'min_message' => 'Kata sandi minimal 6 karakter.'],
    ]);
    $errors = array_values($r['errors']);
    if (!$errors) {
        $c = db()->prepare('SELECT 1 FROM users WHERE email = ?'); $c->execute([$v['email']]);
        if ($c->fetchColumn()) $errors[] = 'Email sudah terdaftar.';
    }
    if (!$errors) {
        db()->prepare('INSERT INTO users (name, phone, email, password) VALUES (?,?,?,?)')->execute([$v['name'], $v['phone'], $v['email'], password_hash($pw, PASSWORD_DEFAULT)]);
        flash('ok', 'Akun berhasil dibuat. Silakan masuk.');
        redirect('login.php');
    }
}
$pageTitle = 'Daftar';
require __DIR__ . '/partials/header.php';
?>
<div class="auth">
  <section class="l photo">
    <strong class="serif" style="font-size:24px"><?= e(SITE_NAME) ?></strong>
    <div>
      <h1 class="serif">Bergabung bersama <?= e(SITE_NAME) ?></h1>
      <p>Nikmati roti segar dengan pemesanan yang mudah.</p>
      <ul class="checks">
        <li>Pilih rasa favorit Anda</li>
        <li>Pesan dari mana saja</li>
        <li>Pantau status pesanan Anda</li>
      </ul>
    </div>
    <div class="strip" aria-hidden="true">
    <div style="background-image:url('<?= url('uploads/keju.jpg') ?>')"></div>
    <div style="background-image:url('<?= url('uploads/vanilla.jpg') ?>')"></div>
    <div style="background-image:url('<?= url('uploads/pandan-cokelat.jpg') ?>')"></div>
    </div>
  </section>
  <section class="r"><div><h2 style="font-size:30px;margin-bottom:20px">Buat Akun</h2>
    <?php if ($errors): ?><div class="err"><?php foreach ($errors as $er) echo '<div>' . e($er) . '</div>'; ?></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?>
      <label for="name">Nama lengkap</label><input id="name" name="name" value="<?= e($v['name']) ?>" required>
      <label for="phone">No. WhatsApp</label><input id="phone" name="phone" value="<?= e($v['phone']) ?>" required>
      <label for="email">Email</label><input id="email" name="email" type="email" value="<?= e($v['email']) ?>" required>
      <label for="password">Kata sandi</label><input id="password" name="password" type="password" minlength="6" required>
      <button class="btn block">Daftar</button></form></div></section>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>