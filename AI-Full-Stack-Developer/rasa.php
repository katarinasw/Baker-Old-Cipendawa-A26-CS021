<?php
require __DIR__ . '/includes/bootstrap.php';
$st = db()->prepare('SELECT * FROM flavors WHERE id = ? AND is_active = 1');
$st->execute([(int)($_GET['id'] ?? 0)]);
$f = $st->fetch();
if (!$f) { http_response_code(404); flash('error', 'Rasa roti tidak ditemukan.'); redirect('menu.php'); }
$others = db()->prepare('SELECT * FROM flavors WHERE is_active = 1 AND id <> ? ORDER BY id'); $others->execute([$f['id']]); $others = $others->fetchAll();
$pageTitle = 'Roti ' . $f['name'];
$gallery = flavor_gallery($f);
require __DIR__ . '/partials/header.php';
?>
<div class="wrap crumb"><a href="<?= url('menu.php') ?>">Menu</a> / Roti <?= e($f['name']) ?></div>
<section class="sec hero" style="padding-top:24px">
  <div class="art"><?= flavor_img($f) ?></div>
  <div>
    <span class="pill">Rasa <?= e($f['name']) ?></span>
    <h1 class="serif" style="font-size:46px">Roti <?= e($f['name']) ?></h1>
    <p style="font-size:18px;color:var(--ink)"><?= e($f['tagline']) ?></p>
    <p><?= nl2br(e($f['description'])) ?></p>
    <p class="price"><?= rupiah($f['price']) ?></p>
    <p class="muted">Stok tersedia: <?= (int)$f['stock'] ?></p>
    <?php if ($f['stock'] > 0): ?>
    <form method="post" action="<?= url('cart.php') ?>" class="inline" style="flex-wrap:wrap;gap:12px"><?= csrf_field() ?>
      <input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
      <div class="qty"><button type="button" data-step="-1" aria-label="Kurangi">−</button><input name="qty" type="number" value="1" min="1" max="<?= (int)$f['stock'] ?>" aria-label="Jumlah"><button type="button" data-step="1" aria-label="Tambah">+</button></div>
      <button class="btn">Tambah ke Keranjang</button>
      <a class="btn alt" href="<?= url('menu.php') ?>">Kembali ke Menu</a>
    </form>
    <?php else: ?><p><strong>Stok habis.</strong> <a class="btn alt" href="<?= url('menu.php') ?>">Kembali ke Menu</a></p><?php endif; ?>
  </div>
</section>
<?php if ($gallery): ?>
<section class="sec" style="padding-top:0">
  <h2 style="font-size:26px">Foto Roti <?= e($f['name']) ?></h2>
  <div class="gallery">
    <?php foreach ($gallery as $i => $g): ?><a href="<?= e($g) ?>" target="_blank" rel="noopener"><img src="<?= e($g) ?>" alt="Roti <?= e($f['name']) ?> foto <?= $i + 1 ?>" loading="lazy"></a><?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<section class="sec" style="padding-top:0">
  <h2 style="font-size:26px">Tentang Roti <?= e($f['name']) ?></h2>
  <div class="specs">
    <div class="card"><small>Bahan utama</small><b><?= e($f['ingredients'] ?: '-') ?></b></div>
    <div class="card"><small>Berat</small><b><?= e($f['weight'] ?: '-') ?></b></div>
    <div class="card"><small>Tahan hingga</small><b><?= e($f['shelf_life'] ?: '-') ?></b></div>
    <div class="card"><small>Informasi alergen</small><b><?= e($f['allergen'] ?: '-') ?></b></div>
  </div>
</section>
<section class="sec" style="padding-top:0">
  <h2 style="font-size:26px">Rasa Lainnya</h2>
  <div class="tiles">
    <?php foreach ($others as $o): ?><a class="tile" href="<?= url('rasa.php?id='.$o['id']) ?>"><div class="dot" style="background:<?= e($o['color']) ?>"></div><?= e($o['name']) ?></a><?php endforeach; ?>
  </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
