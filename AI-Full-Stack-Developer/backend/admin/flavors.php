<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0); $act = $_POST['action'] ?? '';
    if ($act === 'toggle') { db()->prepare('UPDATE flavors SET is_active = 1 - is_active WHERE id = ?')->execute([$id]); flash('ok', 'Status tampil diperbarui.'); }
    if ($act === 'delete') {
        $used = db()->prepare('SELECT COUNT(*) FROM order_items WHERE flavor_id = ?'); $used->execute([$id]);
        if ($used->fetchColumn() > 0) { db()->prepare('UPDATE flavors SET is_active = 0 WHERE id = ?')->execute([$id]); flash('ok', 'Rasa sudah pernah dipesan, jadi disembunyikan (riwayat tetap aman).'); }
        else { db()->prepare('DELETE FROM flavors WHERE id = ?')->execute([$id]); flash('ok', 'Rasa roti dihapus.'); }
    }
    if ($act === 'stock') { db()->prepare('UPDATE flavors SET stock = GREATEST(0, stock + ?) WHERE id = ?')->execute([(int)($_POST['delta'] ?? 0), $id]); flash('ok', 'Stok diperbarui.'); }
    redirect('admin/flavors.php');
}
$rows = db()->query('SELECT * FROM flavors ORDER BY id')->fetchAll();
$pageTitle = 'Rasa & Stok'; $adminActive = 'flavors.php';
require __DIR__ . '/partials/header.php';
?>
<div class="head-row"><div><h1 class="serif">Rasa Roti &amp; Stok</h1><p class="muted">Ubah harga, stok, dan foto di sini. Perubahan langsung tampil di website.</p></div><a class="btn" href="<?= url('admin/flavor_form.php') ?>">+ Tambah Rasa</a></div>
<div class="card tw"><table><thead><tr><th>Rasa</th><th>Harga</th><th>Stok</th><th>Tambah stok</th><th>Tampil</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($rows as $f): ?>
<tr><td><span class="dot" style="display:inline-block;width:18px;height:18px;margin:0 8px -3px 0;background:<?= e($f['color']) ?>"></span><strong><?= e($f['name']) ?></strong></td>
  <td><?= rupiah($f['price']) ?></td>
  <td><?= (int)$f['stock'] ?> <?= $f['stock'] <= LOW_STOCK ? '<span class="badge b-batal">Menipis</span>' : '' ?></td>
  <td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="stock"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><input type="number" name="delta" value="10" style="width:80px;margin:0;min-height:36px" aria-label="Tambah stok"><button class="btn sm alt">Tambah</button></form></td>
  <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><button class="btn sm <?= $f['is_active'] ? '' : 'alt' ?>"><?= $f['is_active'] ? 'Aktif' : 'Tersembunyi' ?></button></form></td>
  <td class="inline"><a class="btn sm alt" href="<?= url('admin/flavor_form.php?id='.$f['id']) ?>">Ubah</a>
    <form method="post" data-confirm="Hapus rasa ini?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><button class="btn sm danger">Hapus</button></form></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php require __DIR__ . '/partials/footer.php'; ?>
