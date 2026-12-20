<?php
/**
 * Router untuk server bawaan PHP (php -S). Tidak dipakai di Apache/XAMPP.
 *
 * Jalankan dari folder backend/:
 *     php -S 127.0.0.1:8080 router.php
 *
 * Fungsinya: file yang ada dilayani seperti biasa, alamat /api/v1/... diarahkan
 * ke API, dan alamat yang tidak ada menampilkan halaman error 404 (error.php).
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rawurldecode($path);
$file = realpath(__DIR__ . $path);
$root = realpath(__DIR__);

// Jangan layani file rahasia atau direktori server-side secara langsung.
if (preg_match('#^/(config|includes)(/|$)#i', $path)) { $GLOBALS['ERROR_CODE'] = 403; require __DIR__ . '/error.php'; return true; }
if (preg_match('#(^|/)\.(?!well-known)|\.(sql|bak|log|md)$#i', $path)) { $GLOBALS['ERROR_CODE'] = 403; require __DIR__ . '/error.php'; return true; }

if ($file !== false && $root !== false && str_starts_with($file, $root) && is_file($file)) {
    return false;                      // file asli (php, css, gambar) dilayani apa adanya
}
if (preg_match('#^/api/v1(/|$)#', $path)) {
    require __DIR__ . '/api/v1/index.php';   // /api/v1/health dst.
    return true;
}
if ($file !== false && is_dir($file) && is_file($file . '/index.php')) {
    return false;                      // folder dengan index.php, misalnya /admin/
}
$GLOBALS['ERROR_CODE'] = 404;
require __DIR__ . '/error.php';
return true;
