<?php
/**
 * Halaman pesan error untuk pengunjung website (400, 403, 404, 405, 500, 503).
 *
 * Dipanggil otomatis oleh:
 *   - Apache  : lewat ErrorDocument di .htaccess
 *   - php -S  : lewat router.php
 * Bisa juga dicoba langsung:  /error.php?code=404
 *
 * Sengaja berdiri sendiri (tanpa database/session) supaya tetap tampil
 * walaupun database sedang mati.
 */
if (!defined('BASE_URL') && is_file(__DIR__ . '/config/config.php')) require_once __DIR__ . '/config/config.php';
$base = defined('BASE_URL') ? BASE_URL : '';
$site = defined('SITE_NAME') ? SITE_NAME : 'Baker Old Cipendawa';

$pesan = [
    400 => 'payload tidak valid',
    401 => 'API key salah/tidak ada',
    403 => 'akses ditolak',
    404 => 'produk tidak tersedia di cakupan dataset',
    405 => 'metode permintaan tidak diizinkan',
    500 => 'kesalahan internal; detail sensitif tidak dikirim ke pengguna',
    503 => 'secret belum diset atau Gemini/layanan pendukung tidak tersedia/kuota',
];

// Kode berasal dari ?code=..., dari router.php ($ERROR_CODE), atau dari Apache (REDIRECT_STATUS)
$kode = (int)($GLOBALS['ERROR_CODE'] ?? $_GET['code'] ?? $_SERVER['REDIRECT_STATUS'] ?? 404);
if (!isset($pesan[$kode])) $kode = 404;
$isi = $judul = $pesan[$kode];

if (!headers_sent()) {
    http_response_code($kode);
    header('X-Robots-Tag: noindex');
}

// Permintaan ke /api/ dijawab JSON, bukan halaman HTML
if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: ' . (defined('CORS_ORIGIN') ? CORS_ORIGIN : '*'));
    }
    $kodeApi = [400 => 'invalid_payload', 401 => 'unauthorized', 403 => 'forbidden', 404 => 'not_found', 405 => 'method_not_allowed', 500 => 'server_error', 503 => 'service_unavailable'];
    echo json_encode(['error' => ['status' => $kode, 'code' => $kodeApi[$kode], 'message' => $isi]], JSON_UNESCAPED_UNICODE);
    exit;
}

$e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= $kode ?> <?= $e($judul) ?></title>
<style>body{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;margin:0;padding:40px 24px;color:#2B1D14;background:#fff}h1{font-size:64px;margin:0 0 8px}p{font-size:18px;margin:0 0 6px}</style>
</head>
<body>
<h1><?= $kode ?></h1>
<p><?= $e($isi) ?></p>
</body>
</html>
