<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$id = (int)($_GET['id'] ?? 0);
$f = ['name'=>'','tagline'=>'','description'=>'','price'=>0,'stock'=>0,'ingredients'=>'','weight'=>'','shelf_life'=>'','allergen'=>'','color'=>'#D9A25E','image'=>null];
if ($id) { $st = db()->prepare('SELECT * FROM flavors WHERE id = ?'); $st->execute([$id]); $f = $st->fetch() ?: redirect('admin/flavors.php'); }
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['name','tagline','description','ingredients','weight','shelf_life','allergen','color'] as $k) $f[$k] = trim($_POST[$k] ?? '');
    $f['price'] = max(0, (int)($_POST['price'] ?? 0)); $f['stock'] = max(0, (int)($_POST['stock'] ?? 0));
    if ($f['name'] === '') $errors[] = 'Nama rasa wajib diisi.';
    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $f['color'])) $f['color'] = '#D9A25E';
    $img = $f['image'];
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['image']['tmp_name']);
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
        if (!$ext || $_FILES['image']['size'] > 2 * 1024 * 1024) $errors[] = 'Foto harus JPG/PNG/WebP dengan ukuran maksimal 2 MB.';
        else { $img = bin2hex(random_bytes(8)) . '.' . $ext; move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_DIR . $img); }
    }
    if (!$errors) {
        $d = [$f['name'],$f['tagline'],$f['description'],$f['price'],$f['stock'],$f['ingredients'],$f['weight'],$f['shelf_life'],$f['allergen'],$f['color'],$img];
        if ($id) db()->prepare('UPDATE flavors SET name=?,tagline=?,description=?,price=?,stock=?,ingredients=?,weight=?,shelf_life=?,allergen=?,color=?,image=? WHERE id=?')->execute([...$d, $id]);
        else db()->prepare('INSERT INTO flavors (name,tagline,description,price,stock,ingredients,weight,shelf_life,allergen,color,image) VALUES (?,?,?,?,?,?,?,?,?,?,?)')->execute($d);
        flash('ok', 'Rasa roti disimpan.'); redirect('admin/flavors.php');
    }
}
$pageTitle = $id ? 'Ubah Rasa' : 'Tambah Rasa'; $adminActive = 'flavors.php';
require __DIR__ . '/partials/header.php';
?>
<h1 class="serif"><?= e($pageTitle) ?></h1>
<?php if ($errors): ?><div class="err"><?php foreach ($errors as $er) echo '<div>' . e($er) . '</div>'; ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="card" style="max-width:760px;margin-top:16px"><?= csrf_field() ?>
  <label for="name">Nama rasa</label><input id="name" name="name" value="<?= e($f['name']) ?>" required>
  <label for="tagline">Kalimat singkat</label><input id="tagline" name="tagline" value="<?= e($f['tagline']) ?>">
  <label for="description">Deskripsi</label><textarea id="description" name="description" rows="3"><?= e($f['description']) ?></textarea>
  <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:0 16px">
    <div><label for="price">Harga (Rp)</label><input id="price" name="price" type="number" min="0" value="<?= (int)$f['price'] ?>"></div>
    <div><label for="stock">Stok</label><input id="stock" name="stock" type="number" min="0" value="<?= (int)$f['stock'] ?>"></div>
    <div><label for="color">Warna ilustrasi</label><input id="color" name="color" type="color" value="<?= e($f['color']) ?>"></div>
  </div>
  <label for="ingredients">Bahan utama</label><input id="ingredients" name="ingredients" value="<?= e($f['ingredients']) ?>">
  <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:0 16px">
    <div><label for="weight">Berat</label><input id="weight" name="weight" value="<?= e($f['weight']) ?>"></div>
    <div><label for="shelf_life">Tahan hingga</label><input id="shelf_life" name="shelf_life" value="<?= e($f['shelf_life']) ?>"></div>
    <div><label for="allergen">Alergen</label><input id="allergen" name="allergen" value="<?= e($f['allergen']) ?>"></div>
  </div>
  <label for="image">Foto roti (JPG/PNG/WebP, maks 2 MB)</label><input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
  <?php if ($f['image']): ?><p class="muted">Foto saat ini: <?= e($f['image']) ?> (unggah baru untuk mengganti)</p><?php endif; ?>
  <div class="inline"><button class="btn">Simpan</button><a class="btn alt" href="<?= url('admin/flavors.php') ?>">Batal</a></div>
</form>
<?php require __DIR__ . '/partials/footer.php'; ?>
