<?php
$u = user(); $fl = flash(); $cc = cart_count();
$home = !empty($homeHero);                       // true hanya di index.php: header menumpuk di atas hero
$cur  = basename($_SERVER['SCRIPT_NAME'] ?? '');
$act  = fn(string $f) => $cur === $f ? ' class="on" aria-current="page"' : '';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Beranda') ?> | <?= e(SITE_NAME) ?></title>
<link rel="icon" type="image/png" href="<?= url('assets/img/favicon.png') ?>">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= url('assets/css/extra.css') ?>">
<link rel="stylesheet" href="<?= url('assets/css/home.css') ?>">
<script>try{if(localStorage.getItem('boc_ann_v1')==='1')document.documentElement.classList.add('no-ann')}catch(e){}</script>
</head>
<body<?= $home ? ' class="is-home"' : '' ?>>
<?php if ($home): ?><div class="hx-shell"><?php endif; ?>
<div class="site-head <?= $home ? 'on-hero' : 'solid' ?>">

  <?php if ($home): ?>
  <!-- Bilah pengumuman (bisa ditutup; ingatannya disimpan di browser pengunjung) -->
  <div class="announce" id="announce" role="region" aria-label="Pengumuman">
    <span class="tag">Pengumuman</span>
    <p>Pesan roti online sekarang: pilih rasa favoritmu, bayar lewat transfer, QRIS, atau di tempat.</p>
    <a class="more" href="<?= url('menu.php') ?>">Lihat Menu</a>
    <button type="button" class="x" id="announce-close" aria-label="Tutup pengumuman">&times;</button>
  </div>
  <?php endif; ?>

  <!-- Tautan kecil -->
  <div class="utility">
    <div>
      <a href="<?= url('index.php#cara-pesan') ?>">Cara Pesan</a>
      <a href="<?= url('index.php#menu-favorit') ?>">Menu Favorit</a>
      <a href="<?= url('index.php#tentang') ?>">Tentang Kami</a>
    </div>
    <div>
      <?php if ($u): ?>
        <a href="<?= url('riwayat.php') ?>">Riwayat</a>
        <?php if ($u['role'] === 'admin'): ?><a href="<?= url('admin/index.php') ?>">Dasbor Admin</a><?php endif; ?>
        <a href="<?= url('logout.php') ?>">Keluar</a>
      <?php else: ?>
        <a href="<?= url('login.php') ?>">Masuk</a>
        <a href="<?= url('register.php') ?>">Daftar</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Menu utama: logo + tautan + keranjang (tombol keranjang harus tetap anak terakhir <nav>, dipakai app.js) -->
  <div class="top">
    <a class="brand" href="<?= url('index.php') ?>" aria-label="<?= e(SITE_NAME) ?> - Beranda">
      <img src="<?= url('assets/img/logo-baker-old-sm.png') ?>" alt="" width="52" height="52">
      <span><strong>Baker Old</strong><small>Cipendawa</small></span>
    </a>
    <nav aria-label="Menu utama">
      <div class="links">
        <a href="<?= url('index.php') ?>"<?= $act('index.php') ?>>Beranda</a>
        <a href="<?= url('menu.php') ?>"<?= $act('menu.php') ?>>Menu</a>
        <a href="<?= url('index.php#cara-pesan') ?>">Cara Pesan</a>
        <a href="<?= url('index.php#tentang') ?>">Tentang</a>
      </div>
      <a class="btn" href="<?= url('cart.php') ?>">Keranjang (<?= $cc ?>)</a>
    </nav>
  </div>
</div>
<?php if ($fl): ?><div class="flash <?= e($fl['t']) ?>" role="status"><?= e($fl['m']) ?></div><?php endif; ?>
<?php if (!$home): ?><main><?php endif; ?>
