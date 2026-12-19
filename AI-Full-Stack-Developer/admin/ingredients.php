<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    try {
        if ($act === 'add') {
            $name = trim($_POST['name'] ?? ''); $unit = trim($_POST['unit'] ?? '');
            if ($name === '' || $unit === '') flash('error', 'Nama dan satuan bahan wajib diisi.');
            else { db()->prepare('INSERT INTO ingredients (name, unit, stock, min_stock) VALUES (?,?,?,?)')->execute([$name, $unit, max(0, dec($_POST['stock'] ?? 0)), max(0, dec($_POST['min_stock'] ?? 0))]); flash('ok', 'Bahan baku ditambahkan.'); }
        } elseif ($act === 'restock') {
            $d = dec($_POST['delta'] ?? 0);
            if ($d <= 0) flash('error', 'Jumlah tambahan harus lebih dari 0.');
            else { db()->prepare('UPDATE ingredients SET stock = stock + ? WHERE id = ?')->execute([$d, $id]); flash('ok', 'Stok bahan bertambah.'); }
        } elseif ($act === 'setstock') {
            db()->prepare('UPDATE ingredients SET stock = ? WHERE id = ?')->execute([dec($_POST['stock'] ?? 0), $id]); flash('ok', 'Stok bahan disesuaikan dengan hitungan fisik.');
        } elseif ($act === 'setmin') {
            db()->prepare('UPDATE ingredients SET min_stock = ? WHERE id = ?')->execute([max(0, dec($_POST['min_stock'] ?? 0)), $id]); flash('ok', 'Batas minimal diperbarui.');
        } elseif ($act === 'delete') {
            $u = db()->prepare('SELECT (SELECT COUNT(*) FROM recipes WHERE ingredient_id = ?) + (SELECT COUNT(*) FROM order_usage WHERE ingredient_id = ?)'); $u->execute([$id, $id]);
            if ($u->fetchColumn() > 0) flash('error', 'Bahan ini masih dipakai di resep atau riwayat pesanan, jadi tidak bisa dihapus.');
            else { db()->prepare('DELETE FROM ingredients WHERE id = ?')->execute([$id]); flash('ok', 'Bahan baku dihapus.'); }
        }
    } catch (PDOException $ex) { flash('error', 'Gagal menyimpan. Pastikan nama bahan belum dipakai.'); }
    redirect('admin/ingredients.php');
}
$rows = db()->query('SELECT * FROM ingredients ORDER BY name')->fetchAll();
$pageTitle = 'Bahan Baku'; $adminActive = 'ingredients.php';
require __DIR__ . '/partials/header.php';
?>
<h1 class="serif">Bahan Baku</h1>
<p class="muted">Stok bahan berkurang otomatis setiap ada penjualan, sesuai resep. Tambahkan stok saat belanja bahan.</p>
<div class="card tw" style="margin:16px 0"><table><thead><tr><th>Bahan</th><th>Stok</th><th>Batas minimal</th><th>Status</th><th>Tambah stok (belanja)</th><th>Sesuaikan stok</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $g): ?>
<tr><td><strong><?= e($g['name']) ?></strong></td>
  <td class="<?= $g['stock'] < 0 ? 'low' : '' ?>"><?= num($g['stock']) ?> <?= e($g['unit']) ?></td>
  <td><form method="post" class="mini"><?= csrf_field() ?><input type="hidden" name="action" value="setmin"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>"><input name="min_stock" value="<?= e(num($g['min_stock'])) ?>" aria-label="Batas minimal <?= e($g['name']) ?>"><button class="btn sm alt">Simpan</button></form></td>
  <td><?= ingredient_badge($g) ?></td>
  <td><form method="post" class="mini"><?= csrf_field() ?><input type="hidden" name="action" value="restock"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>"><input name="delta" placeholder="+ <?= e($g['unit']) ?>" aria-label="Tambah stok <?= e($g['name']) ?>"><button class="btn sm">Tambah</button></form></td>
  <td><form method="post" class="mini"><?= csrf_field() ?><input type="hidden" name="action" value="setstock"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>"><input name="stock" value="<?= e(num($g['stock'])) ?>" aria-label="Stok fisik <?= e($g['name']) ?>"><button class="btn sm alt">Atur</button></form></td>
  <td><form method="post" data-confirm="Hapus bahan ini?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>"><button class="btn sm danger">Hapus</button></form></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="muted">Belum ada bahan baku.</td></tr><?php endif; ?></tbody></table></div>
<form method="post" class="card" style="max-width:760px"><?= csrf_field() ?><input type="hidden" name="action" value="add">
  <h2 style="font-size:20px;margin-bottom:12px">Tambah Bahan Baru</h2>
  <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:0 16px">
    <div><label for="n">Nama bahan</label><input id="n" name="name" required></div>
    <div><label for="u">Satuan (gram, ml, butir)</label><input id="u" name="unit" required></div>
    <div><label for="s">Stok awal</label><input id="s" name="stock" value="0"></div>
    <div><label for="m">Batas minimal</label><input id="m" name="min_stock" value="0"></div>
  </div>
  <button class="btn">Tambah Bahan</button>
</form>
<p class="muted" style="font-size:13px;margin-top:12px">Stok bahan boleh menunjukkan "Minus". Itu tanda stok bahan belum diperbarui setelah belanja, jadi cukup tambah stok atau sesuaikan dengan hitungan fisik.</p>
<?php require __DIR__ . '/partials/footer.php'; ?>
