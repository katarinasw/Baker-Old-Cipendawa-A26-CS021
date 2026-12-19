<?php
$u = user(); $fl = flash();
$menu = ['index.php'=>'Ringkasan','orders.php'=>'Pesanan Masuk','sales.php'=>'Catat Penjualan','production.php'=>'Produksi','flavors.php'=>'Rasa & Stok','recipes.php'=>'Resep','ingredients.php'=>'Bahan Baku','customers.php'=>'Pelanggan','reports.php'=>'Laporan','streamlit.php'=>'Analitik Stok','guide.php'=>'Panduan'];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Dasbor') ?> | Admin <?= e(SITE_NAME) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= url('assets/css/extra.css') ?>">
</head>
<body class="admin">
<aside class="side">
  <strong class="serif brand-a"><?= e(SITE_NAME) ?></strong>
  <nav>
    <?php foreach ($menu as $file => $label): ?>
      <a href="<?= url('admin/'.$file) ?>" class="<?= ($adminActive ?? '') === $file ? 'on' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
    <a href="<?= url('index.php') ?>">Lihat Website</a>
    <a href="<?= url('logout.php') ?>">Keluar</a>
  </nav>
  <small>Masuk sebagai<br><?= e($u['name']) ?></small>
</aside>
<main class="adm-main">
<?php if ($fl): ?><div class="flash <?= e($fl['t']) ?>" role="status"><?= e($fl['m']) ?></div><?php endif; ?>
