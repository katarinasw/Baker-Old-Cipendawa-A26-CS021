<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$flavors = db()->query('SELECT * FROM flavors WHERE is_active = 1 ORDER BY id')->fetchAll();
$channels = array_diff_key(CHANNEL, ['website' => 1]);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ch = $_POST['channel'] ?? ''; $pay = $_POST['payment'] ?? 'cod';
    $name = trim($_POST['customer'] ?? ''); $note = trim($_POST['note'] ?? '');
    $items = [];
    foreach ($flavors as $f) {
        $q = (int)($_POST['qty'][$f['id']] ?? 0);
        if ($q > 0) $items[] = ['id' => (int)$f['id'], 'name' => $f['name'], 'price' => (int)$f['price'], 'qty' => $q, 'subtotal' => $q * (int)$f['price']];
    }
    $r = validate(['channel' => $ch, 'payment' => $pay, 'customer' => $name, 'note' => $note], [
        'channel'  => ['label' => 'Sumber penjualan', 'type' => 'enum', 'in' => array_keys($channels), 'required' => true,
                       'message' => 'Pilih sumber penjualan.', 'required_message' => 'Pilih sumber penjualan.'],
        'payment'  => ['label' => 'Cara bayar', 'type' => 'enum', 'in' => array_keys(BAYAR), 'required' => true,
                       'message' => 'Pilih cara bayar yang valid.', 'required_message' => 'Pilih cara bayar yang valid.'],
        'customer' => ['label' => 'Nama pembeli', 'max' => 100],
        'note'     => ['label' => 'Catatan', 'max' => 255],
    ]);
    if (!$r['ok']) flash('error', reset($r['errors']));
    elseif (!$items) flash('error', 'Isi jumlah minimal satu roti.');
    elseif (array_sum(array_column($items, 'qty')) > 5000) flash('error', 'Jumlah terlalu besar.');
    else {
        try {
            $code = create_order([
                'user_id' => user()['id'], 'name' => $name !== '' ? $name : 'Pembeli ' . $channels[$ch], 'phone' => '-',
                'method' => 'ambil', 'address' => '', 'payment' => $pay, 'note' => $note,
                'channel' => $ch, 'status' => 'selesai',
            ], $items);
            flash('ok', 'Penjualan ' . $code . ' dicatat. Stok roti dan bahan baku berkurang otomatis.');
        } catch (RuntimeException $ex) { flash('error', $ex->getMessage()); }
    }
    redirect('admin/sales.php');
}
$today = db()->query("SELECT channel, COUNT(*) n, SUM(total) t FROM orders WHERE DATE(created_at)=CURDATE() AND status<>'batal' GROUP BY channel")->fetchAll(PDO::FETCH_ASSOC | PDO::FETCH_UNIQUE);
$recent = db()->query("SELECT * FROM orders WHERE channel <> 'website' ORDER BY id DESC LIMIT 15")->fetchAll();
$pageTitle = 'Catat Penjualan'; $adminActive = 'sales.php';
require __DIR__ . '/partials/header.php';
?>
<h1 class="serif">Catat Penjualan</h1>
<p class="muted">Catat penjualan di toko, GoFood, GrabFood, atau WhatsApp. Stok roti dan bahan baku berkurang otomatis.</p>
<div class="two" style="margin-top:16px">
  <form method="post" class="main card tw" data-sale><?= csrf_field() ?>
    <h2 style="font-size:20px;margin-bottom:12px">Penjualan Baru</h2>
    <label for="channel">Sumber penjualan</label>
    <select id="channel" name="channel" required><?php foreach ($channels as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select>
    <label for="customer">Nama pembeli (opsional)</label><input id="customer" name="customer" maxlength="100">
    <table class="sale-table" style="margin-top:12px"><thead><tr><th>Rasa</th><th>Harga</th><th>Stok</th><th>Jumlah</th></tr></thead><tbody>
    <?php foreach ($flavors as $f): ?><tr><td>Roti <?= e($f['name']) ?></td><td><?= rupiah($f['price']) ?></td><td><?= (int)$f['stock'] ?></td>
      <td><input type="number" min="0" max="<?= (int)$f['stock'] ?>" value="0" name="qty[<?= (int)$f['id'] ?>]" data-price="<?= (int)$f['price'] ?>" aria-label="Jumlah Roti <?= e($f['name']) ?>"></td></tr><?php endforeach; ?></tbody></table>
    <label for="payment">Cara bayar</label>
    <select id="payment" name="payment"><?php foreach (BAYAR as $k => $l): ?><option value="<?= e($k) ?>" <?= $k === 'cod' ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <label for="note">Catatan (opsional)</label><input id="note" name="note" maxlength="255">
    <p style="margin:14px 0"><strong>Total: <span data-sale-total>Rp 0</span></strong></p>
    <button class="btn block">Simpan Penjualan</button>
  </form>
  <div class="aside card tw"><h2 style="font-size:20px;margin-bottom:12px">Penjualan Hari Ini</h2>
    <table><thead><tr><th>Sumber</th><th>Pesanan</th><th>Total</th></tr></thead><tbody>
    <?php foreach (CHANNEL as $k => $l): ?><tr><td><?= e($l) ?></td><td><?= (int)($today[$k]['n'] ?? 0) ?></td><td><?= rupiah($today[$k]['t'] ?? 0) ?></td></tr><?php endforeach; ?></tbody></table>
  </div>
</div>
<div class="card tw" style="margin-top:20px"><h2 style="font-size:20px;margin-bottom:12px">Riwayat Penjualan</h2>
  <table><thead><tr><th>Kode</th><th>Waktu</th><th>Sumber</th><th>Pembeli</th><th>Total</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($recent as $o): ?><tr><td><a href="<?= url('admin/order.php?id=' . $o['id']) ?>"><strong><?= e($o['code']) ?></strong></a></td><td><?= e(tgl($o['created_at'])) ?></td><td><?= e(CHANNEL[$o['channel']] ?? $o['channel']) ?></td><td><?= e($o['customer_name']) ?></td><td><?= rupiah($o['total']) ?></td><td><?= badge($o['status']) ?></td></tr><?php endforeach; ?>
  <?php if (!$recent): ?><tr><td colspan="6" class="muted">Belum ada penjualan yang dicatat.</td></tr><?php endif; ?></tbody></table></div>
<?php require __DIR__ . '/partials/footer.php'; ?>
