<?php
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Menu Roti';
$q = trim($_GET['q'] ?? '');
$st = db()->prepare('SELECT * FROM flavors WHERE is_active = 1 AND name LIKE ? ORDER BY id');
$st->execute(['%' . $q . '%']);
$flavors = $st->fetchAll();
$items = cart_items();
require __DIR__ . '/partials/header.php';
?>
<section class="sec">
  <h1 style="font-size:36px;margin-bottom:16px">Menu Roti</h1>
  <form class="filters" method="get"><input name="q" value="<?= e($q) ?>" placeholder="Cari rasa roti" aria-label="Cari rasa roti"><button class="btn">Cari</button></form>
  <div class="two">
    <div class="main grid">
      <?php foreach ($flavors as $f): ?>
        <article class="card pc">
          <div class="thumb"><?= flavor_img($f) ?></div>
          <span class="pill">Rasa <?= e($f['name']) ?></span>
          <h3><a href="<?= url('rasa.php?id='.$f['id']) ?>">Roti <?= e($f['name']) ?></a></h3>
          <p class="muted"><?= rupiah($f['price']) ?> · Stok <?= (int)$f['stock'] ?></p>
          <form method="post" action="<?= url('cart.php') ?>"><?= csrf_field() ?>
            <input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><input type="hidden" name="qty" value="1">
            <button class="btn block" <?= $f['stock'] < 1 ? 'disabled' : '' ?>><?= $f['stock'] < 1 ? 'Stok habis' : 'Tambah' ?></button>
          </form>
        </article>
      <?php endforeach; ?>
      <?php if (!$flavors): ?><p class="muted">Rasa tidak ditemukan.</p><?php endif; ?>
    </div>
    <aside class="aside card">
      <h2 style="font-size:22px;margin-bottom:12px">Keranjang</h2>
      <?php if (!$items): ?><p class="muted">Belum ada roti di keranjang.</p><?php endif; ?>
      <?php foreach ($items as $i): $n = (int)$i['qty']; ?>
        <div class="cart-line">
          <div class="cart-name"><strong>Roti <?= e($i['name']) ?></strong><span class="muted"><?= rupiah($i['price']) ?> · subtotal <?= rupiah($i['subtotal']) ?></span></div>
          <div class="cart-ctl">
            <!-- Kurangi: jika jumlah jadi 0, roti otomatis terhapus dari keranjang -->
            <form method="post" action="<?= url('cart.php') ?>"><?= csrf_field() ?>
              <input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$i['id'] ?>"><input type="hidden" name="qty" value="<?= $n - 1 ?>">
              <button class="qbtn" aria-label="Kurangi jumlah Roti <?= e($i['name']) ?>">&minus;</button>
            </form>
            <span class="qnum" aria-label="Jumlah"><?= $n ?></span>
            <form method="post" action="<?= url('cart.php') ?>"><?= csrf_field() ?>
              <input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$i['id'] ?>"><input type="hidden" name="qty" value="<?= $n + 1 ?>">
              <button class="qbtn plus" aria-label="Tambah jumlah Roti <?= e($i['name']) ?>" <?= $n >= (int)$i['stock'] ? 'disabled title="Stok habis"' : '' ?>>+</button>
            </form>
            <form method="post" action="<?= url('cart.php') ?>"><?= csrf_field() ?>
              <input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
              <button class="btn sm danger" aria-label="Hapus Roti <?= e($i['name']) ?> dari keranjang">Hapus</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
      <div class="total"><span>Total</span><span><?= rupiah(cart_total()) ?></span></div>
      <p><a class="btn block" href="<?= url($items ? 'checkout.php' : 'menu.php') ?>">Lanjut ke Checkout</a></p>
      <?php if ($items): ?><form method="post" action="<?= url('cart.php') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn alt block">Kosongkan Keranjang</button></form><?php endif; ?>
    </aside>
  </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
