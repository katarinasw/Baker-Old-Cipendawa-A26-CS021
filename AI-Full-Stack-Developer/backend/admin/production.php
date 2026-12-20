<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$flavors = db()->query('SELECT * FROM flavors WHERE is_active = 1 ORDER BY id')->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fid = (int)($_POST['flavor_id'] ?? 0); $qty = (int)($_POST['qty'] ?? 0); $note = trim($_POST['note'] ?? '');
    $ok = array_filter($flavors, fn($f) => (int)$f['id'] === $fid);
    if (!$ok) flash('error', 'Pilih rasa roti yang valid.');
    elseif ($qty < 1 || $qty > 5000) flash('error', 'Jumlah produksi harus antara 1 sampai 5000.');
    else { record_production($fid, $qty, $note, user()['id']); flash('ok', 'Produksi dicatat. Stok roti bertambah ' . $qty . '.'); }
    redirect('admin/production.php');
}
$prod = []; foreach (db()->query('SELECT flavor_id, SUM(qty) q FROM productions WHERE DATE(created_at)=CURDATE() GROUP BY flavor_id') as $r) $prod[$r['flavor_id']] = (int)$r['q'];
$sold = []; foreach (db()->query("SELECT i.flavor_id, SUM(i.qty) q FROM order_items i JOIN orders o ON o.id=i.order_id WHERE DATE(o.created_at)=CURDATE() AND o.status<>'batal' GROUP BY i.flavor_id") as $r) $sold[$r['flavor_id']] = (int)$r['q'];
$hist = db()->query('SELECT p.*, f.name fname FROM productions p JOIN flavors f ON f.id=p.flavor_id ORDER BY p.id DESC LIMIT 15')->fetchAll();
$pageTitle = 'Produksi Harian'; $adminActive = 'production.php';
require __DIR__ . '/partials/header.php';
?>
<h1 class="serif">Produksi Harian</h1>
<p class="muted">Catat jumlah roti yang dibuat hari ini. Stok roti jadi bertambah otomatis.</p>
<div class="two" style="margin-top:16px">
  <form method="post" class="aside card" style="order:2"><?= csrf_field() ?>
    <h2 style="font-size:20px;margin-bottom:12px">Catat Produksi</h2>
    <label for="flavor_id">Rasa roti</label><select id="flavor_id" name="flavor_id"><?php foreach ($flavors as $f): ?><option value="<?= (int)$f['id'] ?>">Roti <?= e($f['name']) ?></option><?php endforeach; ?></select>
    <label for="qty">Jumlah roti yang dibuat</label><input id="qty" name="qty" type="number" min="1" max="5000" required>
    <label for="note">Catatan (opsional)</label><input id="note" name="note">
    <button class="btn block">Simpan Produksi</button>
  </form>
  <div class="main card tw"><h2 style="font-size:20px;margin-bottom:12px">Ringkasan Hari Ini</h2>
    <table><thead><tr><th>Rasa</th><th>Diproduksi</th><th>Terjual</th><th>Stok sekarang</th></tr></thead><tbody>
    <?php foreach ($flavors as $f): $id = $f['id']; ?><tr><td>Roti <?= e($f['name']) ?></td><td><?= $prod[$id] ?? 0 ?></td><td><?= $sold[$id] ?? 0 ?></td><td><strong><?= (int)$f['stock'] ?></strong><?= $f['stock'] <= LOW_STOCK ? ' <span class="badge b-baru">Menipis</span>' : '' ?></td></tr><?php endforeach; ?></tbody></table></div>
</div>
<div class="card tw" style="margin-top:20px"><h2 style="font-size:20px;margin-bottom:12px">Riwayat Produksi</h2>
  <table><thead><tr><th>Waktu</th><th>Rasa</th><th>Jumlah</th><th>Catatan</th></tr></thead><tbody>
  <?php foreach ($hist as $h): ?><tr><td><?= e(tgl($h['created_at'])) ?></td><td>Roti <?= e($h['fname']) ?></td><td><?= (int)$h['qty'] ?></td><td><?= e($h['note'] ?: '-') ?></td></tr><?php endforeach; ?>
  <?php if (!$hist): ?><tr><td colspan="4" class="muted">Belum ada produksi yang dicatat.</td></tr><?php endif; ?></tbody></table></div>
<?php require __DIR__ . '/partials/footer.php'; ?>
