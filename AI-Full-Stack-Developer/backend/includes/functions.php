<?php
const STATUS = ['baru'=>'Baru','diproses'=>'Diproses','siap'=>'Siap diambil','selesai'=>'Selesai','batal'=>'Batal'];
const METODE = ['ambil'=>'Ambil di toko','antar'=>'Antar ke alamat'];
const BAYAR  = ['transfer'=>'Transfer bank','qris'=>'QRIS','cod'=>'Bayar di tempat'];

function db(): PDO {
    static $pdo = null;
    if (!$pdo) {
        $pdo = new PDO('mysql:host='.DB_HOST.';port='.(int)(getenv('DB_PORT') ?: 3306).';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rupiah($n): string { return 'Rp ' . number_format((int)$n, 0, ',', '.'); }
function url(string $p = ''): string { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect(string $p): never { header('Location: ' . url($p)); exit; }
function tgl($d): string { return date('d M Y, H:i', strtotime($d)); }

function flash(?string $type = null, ?string $msg = null) {
    if ($type !== null) { $_SESSION['flash'] = ['t' => $type, 'm' => $msg]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.csrf_token().'">'; }
function csrf_check(): void {
    $s = $_SESSION['csrf'] ?? '';
    if ($s === '' || !hash_equals($s, (string)($_POST['csrf'] ?? ''))) {
        http_response_code(419); exit('Sesi tidak valid. Silakan muat ulang halaman.');
    }
}
function user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): void { if (!user()) { flash('error', 'Silakan masuk terlebih dahulu.'); redirect('login.php'); } }
function require_admin(): void { if (!user() || user()['role'] !== 'admin') { flash('error', 'Halaman ini khusus admin.'); redirect('login.php'); } }

// ---- Keranjang (disimpan di session: [id_rasa => jumlah]) ----
function cart(): array { return $_SESSION['cart'] ?? []; }
function cart_count(): int { return array_sum(cart()); }
function cart_items(): array {
    $c = cart(); if (!$c) return [];
    $in = implode(',', array_fill(0, count($c), '?'));
    $st = db()->prepare("SELECT * FROM flavors WHERE id IN ($in) AND is_active = 1");
    $st->execute(array_map('intval', array_keys($c)));
    $rows = [];
    foreach ($st as $r) { $r['qty'] = (int)$c[$r['id']]; $r['subtotal'] = $r['qty'] * $r['price']; $rows[] = $r; }
    return $rows;
}
function cart_total(): int { return (int)array_sum(array_column(cart_items(), 'subtotal')); }

// ---- Tampilan ----
function badge(string $s): string { return '<span class="badge b-'.e($s).'">'.e(STATUS[$s] ?? $s).'</span>'; }
function loaf(string $color = '#D9A25E', string $label = 'roti'): string {
    $c = e($color);
    return '<svg viewBox="0 0 400 300" role="img" aria-label="Ilustrasi roti '.e($label).'"><ellipse cx="200" cy="245" rx="140" ry="16" fill="#2B1D14" opacity=".12"/><path d="M65 190Q55 105 140 92Q200 78 260 92Q345 105 335 190Q335 232 292 238L108 238Q65 232 65 190Z" fill="'.$c.'" stroke="#2B1D14" stroke-opacity=".25" stroke-width="3"/><path d="M135 112Q150 150 138 185M200 100Q215 145 203 190M265 112Q280 150 268 185" stroke="#fff" stroke-opacity=".55" stroke-width="7" stroke-linecap="round" fill="none"/></svg>';
}
function flavor_slug(string $name): string {
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
}
// Foto utama: kolom `image` di database; kalau kosong, pakai uploads/<nama-rasa>.jpg (kalau ada); terakhir ilustrasi SVG.
function flavor_img(array $f): string {
    if (!empty($f['image'])) return '<img src="'.e(UPLOAD_URL.$f['image']).'" alt="Roti '.e($f['name']).'" loading="lazy">';
    $auto = flavor_slug((string)$f['name']).'.jpg';
    if (is_file(UPLOAD_DIR.$auto)) return '<img src="'.e(UPLOAD_URL.$auto).'" alt="Roti '.e($f['name']).'" loading="lazy">';
    return loaf($f['color'], $f['name']);
}
// Galeri foto tambahan: assets/img/roti/<nama-rasa>/1.jpg, 2.jpg, ... (daftar URL; kosong kalau tidak ada)
function flavor_gallery(array $f): array {
    $slug = flavor_slug((string)$f['name']);
    $dir = dirname(__DIR__).'/assets/img/roti/'.$slug;
    $out = [];
    foreach (glob($dir.'/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [] as $file) $out[] = url('assets/img/roti/'.$slug.'/'.basename($file));
    sort($out, SORT_NATURAL);
    return $out;
}

// ---- Pesanan: dicatat otomatis + stok roti & bahan baku berkurang otomatis ----
const CHANNEL = ['website'=>'Website','toko'=>'Toko','gofood'=>'GoFood','grabfood'=>'GrabFood','whatsapp'=>'WhatsApp'];

function num($n, int $dec = 2): string {
    $s = number_format((float)$n, $dec, ',', '.');
    return $dec > 0 ? rtrim(rtrim($s, '0'), ',') : $s;
}
function dec($s): float { return (float)str_replace(',', '.', trim((string)$s)); }

// Hitung total pemakaian bahan baku dari resep: [id_bahan => jumlah]
function usage_for_items(array $items): array {
    if (!$items) return [];
    $perFlavor = [];
    foreach ($items as $i) $perFlavor[(int)$i['id']] = (int)$i['qty'];
    $ids = array_keys($perFlavor);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = db()->prepare("SELECT flavor_id, ingredient_id, qty FROM recipes WHERE flavor_id IN ($in)");
    $st->execute($ids);
    $use = [];
    foreach ($st as $r) {
        $iid = (int)$r['ingredient_id'];
        $use[$iid] = ($use[$iid] ?? 0) + (float)$r['qty'] * $perFlavor[(int)$r['flavor_id']];
    }
    return array_map(fn($q) => round($q, 3), $use);
}

function create_order(array $d, array $items): string {
    $pdo = db(); $pdo->beginTransaction();
    try {
        $code = 'BOC-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $total = (int)array_sum(array_column($items, 'subtotal'));
        $pdo->prepare('INSERT INTO orders (code,user_id,customer_name,phone,method,address,payment,total,note,channel,status) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$code, $d['user_id'], $d['name'], $d['phone'], $d['method'], $d['address'], $d['payment'], $total, $d['note'],
                       $d['channel'] ?? 'website', $d['status'] ?? 'baru']);
        $oid = $pdo->lastInsertId();
        $ins = $pdo->prepare('INSERT INTO order_items (order_id,flavor_id,flavor_name,price,qty,subtotal) VALUES (?,?,?,?,?,?)');
        $dec = $pdo->prepare('UPDATE flavors SET stock = stock - ? WHERE id = ? AND stock >= ?');
        foreach ($items as $i) {
            $dec->execute([$i['qty'], $i['id'], $i['qty']]);
            if ($dec->rowCount() === 0) throw new RuntimeException('Stok roti ' . $i['name'] . ' tidak mencukupi.');
            $ins->execute([$oid, $i['id'], $i['name'], $i['price'], $i['qty'], $i['subtotal']]);
        }
        // bahan baku berkurang sesuai resep (boleh minus = tanda stok bahan belum diperbarui)
        $useStock = $pdo->prepare('UPDATE ingredients SET stock = stock - ? WHERE id = ?');
        $useLog = $pdo->prepare('INSERT INTO order_usage (order_id, ingredient_id, qty) VALUES (?,?,?)');
        foreach (usage_for_items($items) as $iid => $q) { $useStock->execute([$q, $iid]); $useLog->execute([$oid, $iid, $q]); }
        $pdo->commit();
        return $code;
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
}

function update_status(int $id, string $new): bool {
    if (!isset(STATUS[$new])) return false;
    $pdo = db(); $pdo->beginTransaction();
    $q = $pdo->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE'); $q->execute([$id]);
    $old = $q->fetchColumn();
    if ($old === false || $old === 'batal' || $old === $new) { $pdo->rollBack(); return false; }
    if ($new === 'batal') { // dibatalkan -> stok roti DAN bahan baku dikembalikan otomatis
        $pdo->prepare('UPDATE flavors f JOIN order_items i ON i.flavor_id = f.id SET f.stock = f.stock + i.qty WHERE i.order_id = ?')->execute([$id]);
        $pdo->prepare('UPDATE ingredients g JOIN order_usage u ON u.ingredient_id = g.id SET g.stock = g.stock + u.qty WHERE u.order_id = ?')->execute([$id]);
    }
    $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$new, $id]);
    $pdo->commit();
    return true;
}

// Produksi harian: jumlah roti yang dibuat menambah stok roti jadi
function record_production(int $flavorId, int $qty, string $note, int $userId): void {
    $pdo = db(); $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE flavors SET stock = stock + ? WHERE id = ?')->execute([$qty, $flavorId]);
        $pdo->prepare('INSERT INTO productions (flavor_id, qty, note, user_id) VALUES (?,?,?,?)')->execute([$flavorId, $qty, $note, $userId]);
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
}

function low_ingredients(): array {
    return db()->query('SELECT * FROM ingredients WHERE is_active = 1 AND stock <= min_stock ORDER BY stock - min_stock, name')->fetchAll();
}
function ingredient_badge(array $g): string {
    if ((float)$g['stock'] < 0) return '<span class="badge b-batal">Minus</span>';
    if ((float)$g['stock'] <= (float)$g['min_stock']) return '<span class="badge b-baru">Menipis</span>';
    return '<span class="badge b-selesai">Aman</span>';
}
