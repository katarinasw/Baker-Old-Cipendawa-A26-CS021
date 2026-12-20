<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$flavors = db()->query('SELECT id, name FROM flavors ORDER BY id')->fetchAll();
$fid = (int)($_GET['flavor'] ?? $_POST['flavor_id'] ?? 0);
if (!in_array($fid, array_map('intval', array_column($flavors, 'id')), true)) $fid = $flavors ? (int)$flavors[0]['id'] : 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $fid > 0) {
    $act = $_POST['action'] ?? ''; $gid = (int)($_POST['ingredient_id'] ?? 0);
    try {
        if ($act === 'add' || $act === 'update') {
            $q = dec($_POST['qty'] ?? 0);
            $ex = db()->prepare('SELECT COUNT(*) FROM recipes WHERE flavor_id = ? AND ingredient_id = ?'); $ex->execute([$fid, $gid]);
            $inRecipe = $ex->fetchColumn() > 0;
            if ($q <= 0) flash('error', 'Takaran harus lebih dari 0.');
            elseif ($act === 'add') {
                $ck = db()->prepare('SELECT COUNT(*) FROM ingredients WHERE id = ?'); $ck->execute([$gid]);
                if ($ck->fetchColumn() < 1) flash('error', 'Pilih bahan baku yang valid.');
                elseif ($inRecipe) flash('error', 'Bahan itu sudah ada di resep ini.');
                else { db()->prepare('INSERT INTO recipes (flavor_id, ingredient_id, qty) VALUES (?,?,?)')->execute([$fid, $gid, $q]); flash('ok', 'Bahan ditambahkan ke resep.'); }
            } else {
                if (!$inRecipe) flash('error', 'Bahan itu tidak ada di resep ini.');
                else { db()->prepare('UPDATE recipes SET qty = ? WHERE flavor_id = ? AND ingredient_id = ?')->execute([$q, $fid, $gid]); flash('ok', 'Takaran diperbarui.'); }
            }
        } elseif ($act === 'delete') {
            db()->prepare('DELETE FROM recipes WHERE flavor_id = ? AND ingredient_id = ?')->execute([$fid, $gid]); flash('ok', 'Bahan dihapus dari resep.');
        }
    } catch (PDOException $ex) { flash('error', 'Gagal menyimpan resep.'); }
    redirect('admin/recipes.php?flavor=' . $fid);
}
$rows = []; $free = [];
if ($fid > 0) {
    $st = db()->prepare('SELECT r.ingredient_id, r.qty, g.name, g.unit FROM recipes r JOIN ingredients g ON g.id = r.ingredient_id WHERE r.flavor_id = ? ORDER BY g.name'); $st->execute([$fid]); $rows = $st->fetchAll();
    $fr = db()->prepare('SELECT id, name, unit FROM ingredients WHERE id NOT IN (SELECT ingredient_id FROM recipes WHERE flavor_id = ?) ORDER BY name'); $fr->execute([$fid]); $free = $fr->fetchAll();
}
$pageTitle = 'Resep'; $adminActive = 'recipes.php';
require __DIR__ . '/partials/header.php';
?>
<h1 class="serif">Resep per Rasa</h1>
<p class="muted">Takaran bahan untuk satu roti. Setiap penjualan memotong stok bahan sesuai resep ini. Perubahan resep hanya berlaku untuk penjualan berikutnya.</p>
<?php if (!$flavors): ?>
<p class="muted">Belum ada rasa roti.</p>
<?php else: ?>
<form method="get" class="card" style="max-width:420px;margin:16px 0">
  <label for="fl">Pilih rasa</label>
  <select id="fl" name="flavor" onchange="this.form.submit()"><?php foreach ($flavors as $f): ?><option value="<?= (int)$f['id'] ?>" <?= (int)$f['id'] === $fid ? 'selected' : '' ?>>Roti <?= e($f['name']) ?></option><?php endforeach; ?></select>
  <noscript><button class="btn sm">Tampilkan</button></noscript>
</form>
<div class="card tw" style="margin-bottom:16px"><table><thead><tr><th>Bahan</th><th>Takaran per roti</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td><strong><?= e($r['name']) ?></strong></td>
  <td><form method="post" class="mini"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="flavor_id" value="<?= $fid ?>"><input type="hidden" name="ingredient_id" value="<?= (int)$r['ingredient_id'] ?>"><input name="qty" value="<?= e(num($r['qty'])) ?>" aria-label="Takaran <?= e($r['name']) ?>"> <?= e($r['unit']) ?> <button class="btn sm alt">Simpan</button></form></td>
  <td><form method="post" data-confirm="Hapus bahan ini dari resep?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="flavor_id" value="<?= $fid ?>"><input type="hidden" name="ingredient_id" value="<?= (int)$r['ingredient_id'] ?>"><button class="btn sm danger">Hapus</button></form></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="3" class="muted">Resep rasa ini masih kosong.</td></tr><?php endif; ?></tbody></table></div>
<form method="post" class="card" style="max-width:520px"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="flavor_id" value="<?= $fid ?>">
  <h2 style="font-size:20px;margin-bottom:12px">Tambah Bahan ke Resep</h2>
  <?php if ($free): ?>
  <label for="g">Bahan</label>
  <select id="g" name="ingredient_id"><?php foreach ($free as $g): ?><option value="<?= (int)$g['id'] ?>"><?= e($g['name']) ?> (<?= e($g['unit']) ?>)</option><?php endforeach; ?></select>
  <label for="q">Takaran per roti</label><input id="q" name="qty" required>
  <button class="btn">Tambah ke Resep</button>
  <?php else: ?><p class="muted">Semua bahan baku sudah ada di resep ini.</p><?php endif; ?>
</form>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
