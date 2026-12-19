<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$valid = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$d) ? $d : null;
$from = $valid($_GET['from'] ?? null) ?: date('Y-m-01'); $to = $valid($_GET['to'] ?? null) ?: date('Y-m-d');
$a = [$from, $to];
$sum = db()->prepare("SELECT COUNT(*) n, COALESCE(SUM(total),0) t FROM orders WHERE status<>'batal' AND DATE(created_at) BETWEEN ? AND ?"); $sum->execute($a); $sum = $sum->fetch();
$cancel = db()->prepare("SELECT COUNT(*) FROM orders WHERE status='batal' AND DATE(created_at) BETWEEN ? AND ?"); $cancel->execute($a); $cancel = (int)$cancel->fetchColumn();
$byFlavor = db()->prepare("SELECT i.flavor_name n, SUM(i.qty) q, SUM(i.subtotal) t FROM order_items i JOIN orders o ON o.id=i.order_id WHERE o.status<>'batal' AND DATE(o.created_at) BETWEEN ? AND ? GROUP BY i.flavor_name ORDER BY q DESC"); $byFlavor->execute($a); $byFlavor = $byFlavor->fetchAll();
$dy = db()->prepare("SELECT DATE(created_at) d, COUNT(*) n, SUM(total) t FROM orders WHERE status<>'batal' AND DATE(created_at) BETWEEN ? AND ? GROUP BY d ORDER BY d DESC"); $dy->execute($a); $dy = $dy->fetchAll();
$pageTitle = 'Laporan'; $adminActive = 'reports.php';
require __DIR__ . '/partials/header.php';
?>
<div class="head-row"><div><h1 class="serif">Laporan Penjualan</h1><p class="muted">Rekap otomatis dari semua pesanan, tanpa catatan manual.</p></div>
  <div class="noprint inline"><a class="btn" href="<?= url('admin/export.php?from='.$from.'&to='.$to) ?>">Unduh Excel (CSV)</a><button class="btn alt" onclick="window.print()">Cetak</button></div></div>
<form class="filters noprint" method="get"><div><label for="from">Dari</label><input id="from" type="date" name="from" value="<?= e($from) ?>"></div><div><label for="to">Sampai</label><input id="to" type="date" name="to" value="<?= e($to) ?>"></div><div style="padding-top:26px"><button class="btn">Tampilkan</button></div></form>
<div class="stats">
  <div class="card stat"><small>Jumlah pesanan</small><b><?= (int)$sum['n'] ?></b></div>
  <div class="card stat"><small>Total pendapatan</small><b><?= rupiah($sum['t']) ?></b></div>
  <div class="card stat"><small>Rata-rata per pesanan</small><b><?= rupiah($sum['n'] ? $sum['t'] / $sum['n'] : 0) ?></b></div>
  <div class="card stat"><small>Pesanan dibatalkan</small><b><?= $cancel ?></b></div>
</div>
<div class="two">
  <section class="main card tw"><h2 style="font-size:20px;margin-bottom:12px">Per Hari</h2><table><thead><tr><th>Tanggal</th><th>Pesanan</th><th>Pendapatan</th></tr></thead><tbody>
    <?php foreach ($dy as $r): ?><tr><td><?= e(date('d M Y', strtotime($r['d']))) ?></td><td><?= (int)$r['n'] ?></td><td><?= rupiah($r['t']) ?></td></tr><?php endforeach; ?>
    <?php if (!$dy): ?><tr><td colspan="3" class="muted">Tidak ada data pada rentang ini.</td></tr><?php endif; ?></tbody></table></section>
  <section class="aside card tw"><h2 style="font-size:20px;margin-bottom:12px">Per Rasa</h2><table><thead><tr><th>Rasa</th><th>Terjual</th><th>Nilai</th></tr></thead><tbody>
    <?php foreach ($byFlavor as $r): ?><tr><td><?= e($r['n']) ?></td><td><?= (int)$r['q'] ?></td><td><?= rupiah($r['t']) ?></td></tr><?php endforeach; ?>
    <?php if (!$byFlavor): ?><tr><td colspan="3" class="muted">-</td></tr><?php endif; ?></tbody></table></section>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
