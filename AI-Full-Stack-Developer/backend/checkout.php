<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
$items = cart_items();
if (!$items) { flash('error', 'Keranjang masih kosong.'); redirect('menu.php'); }
$u = user(); $errors = [];
$v = ['name' => $u['name'], 'phone' => '', 'method' => 'ambil', 'address' => '', 'payment' => 'transfer', 'note' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? $v[$k]);
    $r = validate($v, [
        'name'    => ['label' => 'Nama', 'required' => true, 'max' => 100],
        'phone'   => ['label' => 'Nomor WhatsApp', 'type' => 'phone', 'required' => true],
        'method'  => ['label' => 'Metode pengambilan', 'type' => 'enum', 'in' => array_keys(METODE), 'required' => true,
                      'message' => 'Pilih metode pengambilan.', 'required_message' => 'Pilih metode pengambilan.'],
        'payment' => ['label' => 'Metode pembayaran', 'type' => 'enum', 'in' => array_keys(BAYAR), 'required' => true,
                      'message' => 'Pilih metode pembayaran.', 'required_message' => 'Pilih metode pembayaran.'],
        'address' => ['label' => 'Alamat', 'required_if' => ['method', 'antar'], 'max' => 255,
                      'required_message' => 'Alamat wajib diisi untuk pengantaran.'],
        'note'    => ['label' => 'Catatan', 'max' => 255],
    ]);
    $errors = array_values($r['errors']);
    if (!$errors) {
        try {
            $code = create_order($v + ['user_id' => $u['id']], $items);
            unset($_SESSION['cart']);
            flash('ok', 'Pesanan ' . $code . ' berhasil dikirim dan tercatat otomatis.');
            redirect('riwayat.php?kode=' . $code);
        } catch (RuntimeException $ex) { $errors[] = $ex->getMessage(); }
    }
}
$pageTitle = 'Checkout';
require __DIR__ . '/partials/header.php';
?>
<section class="sec">
  <h1 style="font-size:36px;margin-bottom:20px">Checkout</h1>
  <?php if ($errors): ?><div class="err"><?php foreach ($errors as $er) echo '<div>' . e($er) . '</div>'; ?></div><?php endif; ?>
  <form method="post" class="two"><?= csrf_field() ?>
    <div class="main">
      <div class="card" style="margin-bottom:20px"><h2 style="font-size:20px;margin-bottom:14px">Data Pemesan</h2>
        <label for="name">Nama</label><input id="name" name="name" value="<?= e($v['name']) ?>" required>
        <label for="phone">No. WhatsApp</label><input id="phone" name="phone" value="<?= e($v['phone']) ?>" required></div>
      <div class="card" style="margin-bottom:20px"><h2 style="font-size:20px;margin-bottom:8px">Pengambilan</h2>
        <?php foreach (METODE as $k => $l): ?><label class="radio"><input type="radio" name="method" value="<?= $k ?>" <?= $v['method'] === $k ? 'checked' : '' ?>> <?= $l ?></label><?php endforeach; ?>
        <label for="address" style="margin-top:10px">Alamat (jika diantar)</label><input id="address" name="address" value="<?= e($v['address']) ?>"></div>
      <div class="card"><h2 style="font-size:20px;margin-bottom:8px">Pembayaran</h2>
        <?php foreach (BAYAR as $k => $l): ?><label class="radio"><input type="radio" name="payment" value="<?= $k ?>" <?= $v['payment'] === $k ? 'checked' : '' ?>> <?= $l ?></label><?php endforeach; ?>
        <label for="note" style="margin-top:10px">Catatan (opsional)</label><input id="note" name="note" value="<?= e($v['note']) ?>"></div>
    </div>
    <aside class="aside card">
      <h2 style="font-size:20px;margin-bottom:12px">Ringkasan</h2>
      <?php foreach ($items as $i): ?><p class="muted" style="margin:0 0 8px"><?= (int)$i['qty'] ?> × Roti <?= e($i['name']) ?> · <?= rupiah($i['subtotal']) ?></p><?php endforeach; ?>
      <div class="total"><span>Total</span><span><?= rupiah(cart_total()) ?></span></div>
      <p class="muted" style="font-size:13px">Pesanan otomatis masuk ke dasbor dan stok berkurang.</p>
      <button class="btn block">Kirim Pesanan</button>
    </aside>
  </form>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
