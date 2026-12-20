<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$q = trim($_GET['q'] ?? '');
$st = db()->prepare("SELECT u.*, COUNT(o.id) n, COALESCE(SUM(CASE WHEN o.status<>'batal' THEN o.total END),0) spent, MAX(o.created_at) last_order
  FROM users u LEFT JOIN orders o ON o.user_id = u.id WHERE u.role='customer' AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?) GROUP BY u.id ORDER BY spent DESC, u.id DESC");
$st->execute(["%$q%", "%$q%", "%$q%"]); $rows = $st->fetchAll();
$pageTitle = 'Pelanggan'; $adminActive = 'customers.php';
require __DIR__ . '/partials/header.php';
?>
<h1 class="serif">Pelanggan</h1><p class="muted"><?= count($rows) ?> pelanggan terdaftar.</p>
<form class="filters" method="get"><input name="q" value="<?= e($q) ?>" placeholder="Cari nama, email, atau nomor" aria-label="Cari pelanggan"><button class="btn">Cari</button></form>
<div class="card tw"><table><thead><tr><th>Nama</th><th>Kontak</th><th>Bergabung</th><th>Pesanan</th><th>Total belanja</th><th>Terakhir pesan</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><strong><?= e($r['name']) ?></strong></td><td><?= e($r['email']) ?><br><small class="muted"><?= e($r['phone']) ?></small></td><td><?= e(tgl($r['created_at'])) ?></td><td><?= (int)$r['n'] ?></td><td><?= rupiah($r['spent']) ?></td><td><?= $r['last_order'] ? e(tgl($r['last_order'])) : '-' ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6" class="muted">Belum ada pelanggan.</td></tr><?php endif; ?></tbody></table></div>
<?php require __DIR__ . '/partials/footer.php'; ?>
