<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pdo = db();
$today = $pdo->query("SELECT COUNT(*) c, COALESCE(SUM(total),0) t FROM orders WHERE DATE(created_at)=CURDATE() AND status<>'batal'")->fetch();
$new = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='baru'")->fetchColumn();
$cust = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='customer' AND DATE(created_at)=CURDATE()")->fetchColumn();
$best = $pdo->query("SELECT i.flavor_name, SUM(i.qty) q FROM order_items i JOIN orders o ON o.id=i.order_id WHERE o.status<>'batal' AND o.created_at>=CURDATE()-INTERVAL 6 DAY GROUP BY i.flavor_name ORDER BY q DESC LIMIT 1")->fetch();
$series = []; for ($i = 6; $i >= 0; $i--) $series[date('Y-m-d', strtotime("-$i day"))] = 0;
foreach ($pdo->query("SELECT DATE(created_at) d, SUM(total) t FROM orders WHERE created_at>=CURDATE()-INTERVAL 6 DAY AND status<>'batal' GROUP BY d") as $r) $series[$r['d']] = (int)$r['t'];
$perFlavor = $pdo->query("SELECT i.flavor_name n, SUM(i.qty) q FROM order_items i JOIN orders o ON o.id=i.order_id WHERE o.status<>'batal' GROUP BY i.flavor_name ORDER BY q DESC")->fetchAll();
$maxQ = max(array_column($perFlavor, 'q') ?: [1]);
$low = $pdo->prepare('SELECT name, stock FROM flavors WHERE is_active=1 AND stock <= ? ORDER BY stock'); $low->execute([LOW_STOCK]); $low = $low->fetchAll();
$prod = $pdo->query("SELECT f.name, SUM(p.qty) q FROM productions p JOIN flavors f ON f.id = p.flavor_id WHERE DATE(p.created_at)=CURDATE() GROUP BY f.id, f.name ORDER BY q DESC")->fetchAll();
$prodTotal = (int)array_sum(array_column($prod, 'q'));
$lowIng = low_ingredients();
$recent = $pdo->query('SELECT * FROM orders ORDER BY id DESC LIMIT 6')->fetchAll();
$pageTitle = 'Ringkasan'; $adminActive = 'index.php';
require __DIR__ . '/partials/header.php';
?>
<h1 class="serif">Penjualan Hari Ini</h1>
<p class="muted">Data terisi otomatis dari pesanan website dan penjualan yang dicatat manual.</p>
<div class="stats">
  <div class="card stat"><small>Pesanan hari ini</small><b><?= (int)$today['c'] ?></b></div>
  <div class="card stat"><small>Pendapatan hari ini</small><b><?= rupiah($today['t']) ?></b></div>
  <div class="card stat"><small>Pesanan baru (belum diproses)</small><b><?= $new ?></b></div>
  <div class="card stat"><small>Roti terlaris (7 hari)</small><b style="font-size:20px"><?= $best ? e($best['flavor_name']) : '-' ?></b></div>
  <div class="card stat"><small>Roti diproduksi hari ini</small><b><?= $prodTotal ?></b></div>
  <div class="card stat"><small>Pelanggan baru hari ini</small><b><?= $cust ?></b></div>
</div>
<div class="two" style="margin-bottom:20px">
  <section class="main card"><h2 style="font-size:20px;margin-bottom:12px">Penjualan 7 Hari</h2><canvas id="chart" height="120" aria-label="Grafik penjualan 7 hari"></canvas></section>
  <section class="aside card"><h2 style="font-size:20px;margin-bottom:12px">Stok Roti Menipis</h2>
    <?php if (!$low): ?><p class="muted">Semua stok roti aman.</p><?php endif; ?>
    <?php foreach ($low as $l): ?><p style="margin:0 0 8px"><strong><?= e($l['name']) ?></strong> <span class="muted">sisa <?= (int)$l['stock'] ?></span></p><?php endforeach; ?>
    <a class="btn sm alt" href="<?= url('admin/flavors.php') ?>">Kelola stok</a></section>
</div>
<div class="two" style="margin-bottom:20px">
  <section class="main card"><div class="head-row"><h2 style="font-size:20px">Produksi Hari Ini</h2><a href="<?= url('admin/production.php') ?>"><strong>Catat produksi</strong></a></div>
    <?php if (!$prod): ?><p class="muted">Belum ada produksi yang dicatat hari ini.</p><?php endif; ?>
    <?php foreach ($prod as $p): ?><p style="margin:0 0 8px"><strong>Roti <?= e($p['name']) ?></strong> <span class="muted"><?= (int)$p['q'] ?> buah</span></p><?php endforeach; ?></section>
  <section class="aside card"><h2 style="font-size:20px;margin-bottom:12px">Bahan Baku Menipis</h2>
    <?php if (!$lowIng): ?><p class="muted">Semua bahan baku aman.</p><?php endif; ?>
    <?php foreach ($lowIng as $g): ?><p style="margin:0 0 8px"><strong><?= e($g['name']) ?></strong> <?= ingredient_badge($g) ?> <span class="muted">sisa <?= num($g['stock']) ?> <?= e($g['unit']) ?></span></p><?php endforeach; ?>
    <a class="btn sm alt" href="<?= url('admin/ingredients.php') ?>">Kelola bahan</a></section>
</div>
<div class="two">
  <section class="main card tw"><div class="head-row"><h2 style="font-size:20px">Pesanan Terbaru</h2><a href="<?= url('admin/orders.php') ?>"><strong>Lihat semua</strong></a></div>
    <table><thead><tr><th>Kode</th><th>Pelanggan</th><th>Sumber</th><th>Total</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($recent as $o): ?><tr><td><a href="<?= url('admin/order.php?id='.$o['id']) ?>"><?= e($o['code']) ?></a></td><td><?= e($o['customer_name']) ?></td><td><?= e(CHANNEL[$o['channel']] ?? $o['channel']) ?></td><td><?= rupiah($o['total']) ?></td><td><?= badge($o['status']) ?></td></tr><?php endforeach; ?>
    <?php if (!$recent): ?><tr><td colspan="5" class="muted">Belum ada pesanan.</td></tr><?php endif; ?></tbody></table></section>
  <section class="aside card"><h2 style="font-size:20px;margin-bottom:12px">Terjual per Rasa</h2>
    <?php foreach ($perFlavor as $p): ?><div style="margin-bottom:12px"><div class="head-row" style="margin:0 0 4px"><span><?= e($p['n']) ?></span><strong><?= (int)$p['q'] ?></strong></div><div class="bar"><i style="width:<?= round($p['q'] / $maxQ * 100) ?>%"></i></div></div><?php endforeach; ?>
    <?php if (!$perFlavor): ?><p class="muted">Belum ada data.</p><?php endif; ?></section>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chart'), {
  type: 'bar',
  data: { labels: <?= json_encode(array_map(fn($d) => date('d M', strtotime($d)), array_keys($series))) ?>,
          datasets: [{ label: 'Pendapatan (Rp)', data: <?= json_encode(array_values($series)) ?>, backgroundColor: '#E3B97B', borderRadius: 6 }] },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
</script>
<?php require __DIR__ . '/partials/footer.php'; ?>
