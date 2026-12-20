<?php
require __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $qty = max(0, (int)($_POST['qty'] ?? 1));
    $cart = cart();
    if ($action === 'add' || $action === 'update') {
        $st = db()->prepare('SELECT name, stock FROM flavors WHERE id = ? AND is_active = 1'); $st->execute([$id]); $f = $st->fetch();
        if (!$f) { flash('error', 'Rasa tidak ditemukan.'); redirect('cart.php'); }
        $new = $action === 'add' ? ($cart[$id] ?? 0) + max(1, $qty) : $qty;
        if ($new > $f['stock']) { $new = (int)$f['stock']; flash('error', 'Jumlah disesuaikan dengan stok roti ' . $f['name'] . '.'); }
        else flash('ok', $action === 'add' ? 'Roti ' . $f['name'] . ' ditambahkan ke keranjang.' : 'Keranjang diperbarui.');
        if ($new > 0) $cart[$id] = $new; else unset($cart[$id]);
    } elseif ($action === 'remove') { unset($cart[$id]); flash('ok', 'Roti dihapus dari keranjang.'); }
    elseif ($action === 'clear') { $cart = []; flash('ok', 'Keranjang dikosongkan.'); }
    $_SESSION['cart'] = $cart;
    $back = $_SERVER['HTTP_REFERER'] ?? '';
    if (in_array($action, ['add', 'update', 'remove', 'clear'], true) && $back && str_starts_with($back, (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'])) { header('Location: ' . $back); exit; }
    redirect('cart.php');
}
$pageTitle = 'Keranjang';
$items = cart_items();
require __DIR__ . '/partials/header.php';
?>
<section class="sec">
  <h1 style="font-size:36px;margin-bottom:20px">Keranjang</h1>
  <?php if (!$items): ?>
    <div class="card"><p>Keranjang masih kosong.</p><a class="btn" href="<?= url('menu.php') ?>">Lihat Menu</a></div>
  <?php else: ?>
  <div class="two">
    <div class="main card tw">
      <table><thead><tr><th>Roti</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th></th></tr></thead><tbody>
      <?php foreach ($items as $i): ?>
        <tr><td><strong>Roti <?= e($i['name']) ?></strong></td><td><?= rupiah($i['price']) ?></td>
          <td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
            <input type="number" name="qty" value="<?= (int)$i['qty'] ?>" min="0" max="<?= (int)$i['stock'] ?>" style="width:80px;margin:0" aria-label="Jumlah"><button class="btn sm alt">Ubah</button></form></td>
          <td><?= rupiah($i['subtotal']) ?></td>
          <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= (int)$i['id'] ?>"><button class="btn sm danger">Hapus</button></form></td></tr>
      <?php endforeach; ?></tbody></table>
    </div>
    <aside class="aside card">
      <h2 style="font-size:22px;margin-bottom:12px">Ringkasan</h2>
      <div class="total"><span>Total</span><span><?= rupiah(cart_total()) ?></span></div>
      <p><a class="btn block" href="<?= url('checkout.php') ?>">Lanjut ke Checkout</a></p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn alt block">Kosongkan Keranjang</button></form>
    </aside>
  </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
