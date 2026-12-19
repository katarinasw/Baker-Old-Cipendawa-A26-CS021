<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ok = update_status((int)($_POST['id'] ?? 0), $_POST['status'] ?? '');
    flash($ok ? 'ok' : 'error', $ok ? 'Status pesanan diperbarui.' : 'Status tidak dapat diubah (pesanan sudah dibatalkan atau tidak berubah).');
    $back = $_POST['back'] ?? ''; header('Location: ' . (str_starts_with($back, BASE_URL . '/admin/') ? $back : url('admin/orders.php'))); exit;
}
$status = $_GET['status'] ?? ''; $ch = $_GET['channel'] ?? ''; $q = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1)); $per = 15;
$where = ['1=1']; $args = [];
if (isset(STATUS[$status])) { $where[] = 'status = ?'; $args[] = $status; }
if (isset(CHANNEL[$ch])) { $where[] = 'channel = ?'; $args[] = $ch; }
if ($q !== '') { $where[] = '(code LIKE ? OR customer_name LIKE ? OR phone LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
$w = implode(' AND ', $where);
$cnt = db()->prepare("SELECT COUNT(*) FROM orders WHERE $w"); $cnt->execute($args); $total = (int)$cnt->fetchColumn();
$pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages); $off = ($page - 1) * $per;
$st = db()->prepare("SELECT * FROM orders WHERE $w ORDER BY id DESC LIMIT $per OFFSET $off"); $st->execute($args); $rows = $st->fetchAll();
$qs = http_build_query(['status' => $status, 'channel' => $ch, 'q' => $q]);
$pageTitle = 'Pesanan Masuk'; $adminActive = 'orders.php';
require __DIR__ . '/partials/header.php';
?>
<h1 class="serif">Pesanan Masuk</h1><p class="muted"><?= $total ?> pesanan ditemukan.</p>
<form class="filters" method="get">
  <input name="q" value="<?= e($q) ?>" placeholder="Cari kode, nama, atau nomor" aria-label="Cari pesanan">
  <select name="status" aria-label="Filter status"><option value="">Semua status</option><?php foreach (STATUS as $k => $l): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
  <select name="channel" aria-label="Filter sumber"><option value="">Semua sumber</option><?php foreach (CHANNEL as $k => $l): ?><option value="<?= e($k) ?>" <?= $ch === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
  <button class="btn">Terapkan</button>
</form>
<div class="card tw"><table><thead><tr><th>Kode</th><th>Waktu</th><th>Sumber</th><th>Pelanggan</th><th>Metode</th><th>Total</th><th>Status</th><th>Ubah status</th></tr></thead><tbody>
<?php foreach ($rows as $o): ?>
  <tr><td><a href="<?= url('admin/order.php?id='.$o['id']) ?>"><strong><?= e($o['code']) ?></strong></a></td><td><?= e(tgl($o['created_at'])) ?></td><td><?= e(CHANNEL[$o['channel']] ?? $o['channel']) ?></td>
    <td><?= e($o['customer_name']) ?><br><small class="muted"><?= e($o['phone']) ?></small></td><td><?= e(METODE[$o['method']]) ?></td><td><?= rupiah($o['total']) ?></td><td><?= badge($o['status']) ?></td>
    <td><?php if ($o['status'] !== 'batal'): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
      <select name="status" aria-label="Status baru"><?php foreach (STATUS as $k => $l): ?><option value="<?= $k ?>" <?= $o['status'] === $k ? 'selected': '' ?>><?= $l ?></option><?php endforeach; ?></select><button class="btn sm">Simpan</button></form><?php else: ?><span class="muted">-</span><?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="8" class="muted">Tidak ada pesanan.</td></tr><?php endif; ?></tbody></table></div>
<div class="pager"><?php for ($i = 1; $i <= $pages; $i++): ?><?php if ($i === $page): ?><span class="cur"><?= $i ?></span><?php else: ?><a href="?<?= e($qs) ?>&page=<?= $i ?>"><?= $i ?></a><?php endif; ?><?php endfor; ?></div>
<?php require __DIR__ . '/partials/footer.php'; ?>
