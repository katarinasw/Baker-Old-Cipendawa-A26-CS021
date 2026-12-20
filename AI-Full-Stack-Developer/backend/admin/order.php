<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT * FROM orders WHERE id = ?'); $st->execute([$id]); $o = $st->fetch();
if (!$o) { flash('error', 'Pesanan tidak ditemukan.'); redirect('admin/orders.php'); }
$li = db()->prepare('SELECT * FROM order_items WHERE order_id = ?'); $li->execute([$id]); $lines = $li->fetchAll();
$pageTitle = 'Pesanan ' . $o['code']; $adminActive = 'orders.php';
require __DIR__ . '/partials/header.php';
?>
<div class="head-row"><div><h1 class="serif">Pesanan <?= e($o['code']) ?></h1><p class="muted"><?= e(tgl($o['created_at'])) ?></p></div>
  <div class="noprint inline"><a class="btn alt" href="<?= url('admin/orders.php') ?>">Kembali</a><button class="btn" onclick="window.print()">Cetak</button></div></div>
<div class="two">
  <section class="main card tw"><h2 style="font-size:20px;margin-bottom:12px">Isi Pesanan</h2>
    <table><thead><tr><th>Roti</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th></tr></thead><tbody>
    <?php foreach ($lines as $l): ?><tr><td>Roti <?= e($l['flavor_name']) ?></td><td><?= rupiah($l['price']) ?></td><td><?= (int)$l['qty'] ?></td><td><?= rupiah($l['subtotal']) ?></td></tr><?php endforeach; ?></tbody></table>
    <div class="total" style="margin-top:12px"><span>Total</span><span><?= rupiah($o['total']) ?></span></div></section>
  <aside class="aside card"><h2 style="font-size:20px;margin-bottom:12px">Pelanggan</h2>
    <p style="margin:0"><strong><?= e($o['customer_name']) ?></strong><br><?= e($o['phone']) ?></p>
    <p class="muted"><?= e(METODE[$o['method']]) ?><?= $o['address'] ? ': ' . e($o['address']) : '' ?><br>Pembayaran: <?= e(BAYAR[$o['payment']]) ?><?= $o['note'] ? '<br>Catatan: ' . e($o['note']) : '' ?></p>
    <p>Status: <?= badge($o['status']) ?></p>
    <?php if ($o['status'] !== 'batal'): ?>
    <form method="post" action="<?= url('admin/orders.php') ?>" class="noprint"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="back" value="<?= e(url('admin/order.php?id='.$id)) ?>">
      <label for="s">Ubah status</label><select id="s" name="status"><?php foreach (STATUS as $k => $l): ?><option value="<?= $k ?>" <?= $o['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
      <button class="btn block">Simpan</button><p class="muted" style="font-size:13px">Memilih "Batal" mengembalikan stok roti otomatis.</p></form>
    <?php endif; ?></aside>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
