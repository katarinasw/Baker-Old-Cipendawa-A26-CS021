<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
$u = user();
$detail = null; $lines = [];
if (!empty($_GET['kode'])) {
    $st = db()->prepare('SELECT * FROM orders WHERE code = ? AND user_id = ?'); $st->execute([$_GET['kode'], $u['id']]); $detail = $st->fetch();
    if ($detail) { $li = db()->prepare('SELECT * FROM order_items WHERE order_id = ?'); $li->execute([$detail['id']]); $lines = $li->fetchAll(); }
}
$st = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC'); $st->execute([$u['id']]); $orders = $st->fetchAll();
$pageTitle = 'Riwayat & Lacak Pesanan';
$steps = ['baru' => 'Diterima', 'diproses' => 'Diproses', 'siap' => 'Siap diambil', 'selesai' => 'Selesai'];
require __DIR__ . '/partials/header.php';
?>
<section class="sec">
  <h1 style="font-size:36px;margin-bottom:20px">Riwayat &amp; Lacak Pesanan</h1>
  <?php if ($detail): ?>
  <div class="card" style="margin-bottom:24px">
    <div class="head-row"><h2 style="font-size:20px">Pesanan <?= e($detail['code']) ?></h2><?= badge($detail['status']) ?></div>
    <?php if ($detail['status'] === 'batal'): ?><p class="muted">Pesanan ini dibatalkan.</p><?php else:
      $keys = array_keys($steps); $pos = array_search($detail['status'], $keys); ?>
      <div class="track"><?php foreach ($steps as $k => $l): $i = array_search($k, $keys); ?>
        <div class="<?= $i <= $pos ? 'on' : '' ?>"><div class="c"><?= $i + 1 ?></div><?= $l ?></div><?php endforeach; ?></div>
    <?php endif; ?>
    <div class="tw" style="margin-top:16px"><table><thead><tr><th>Roti</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th></tr></thead><tbody>
      <?php foreach ($lines as $l): ?><tr><td>Roti <?= e($l['flavor_name']) ?></td><td><?= rupiah($l['price']) ?></td><td><?= (int)$l['qty'] ?></td><td><?= rupiah($l['subtotal']) ?></td></tr><?php endforeach; ?></tbody></table></div>
    <p class="muted"><?= e(METODE[$detail['method']]) ?> · <?= e(BAYAR[$detail['payment']]) ?> · <?= e(tgl($detail['created_at'])) ?></p>
    <div class="total"><span>Total</span><span><?= rupiah($detail['total']) ?></span></div>
  </div>
  <?php endif; ?>
  <div class="card tw">
    <?php if (!$orders): ?><p>Belum ada pesanan. <a href="<?= url('menu.php') ?>"><strong>Mulai pesan</strong></a></p><?php else: ?>
    <table><thead><tr><th>No. Pesanan</th><th>Tanggal</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
      <?php foreach ($orders as $o): ?><tr><td><?= e($o['code']) ?></td><td><?= e(tgl($o['created_at'])) ?></td><td><?= rupiah($o['total']) ?></td><td><?= badge($o['status']) ?></td>
        <td><a href="<?= url('riwayat.php?kode=' . urlencode($o['code'])) ?>"><strong>Lacak</strong></a></td></tr><?php endforeach; ?></tbody></table>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
