<?php
/**
 * Penanganan kegagalan aplikasi: kalau terjadi error yang tidak terduga
 * (misalnya database mati), pengguna melihat pesan yang jelas, bukan layar error PHP.
 * Detail error disimpan di logs/error.log untuk tim.
 */
function app_log(string $msg): void
{
    $dir = __DIR__ . '/../logs';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    @file_put_contents($dir . '/error.log', '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL, FILE_APPEND);
}

function app_fail(Throwable $e): void
{
    app_log(get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    $db = $e instanceof PDOException;
    $kode = $db ? 503 : 500;
    $text = $kode === 503
        ? 'secret belum diset atau Gemini/layanan pendukung tidak tersedia/kuota'
        : 'kesalahan internal; detail sensitif tidak dikirim ke pengguna';
    $json = str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/');
    if (!headers_sent()) http_response_code($db ? 503 : 500);
    if ($json) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            header('Access-Control-Allow-Origin: ' . (defined('CORS_ORIGIN') ? CORS_ORIGIN : '*'));   // supaya front-end terpisah bisa membaca pesan error
        }
        echo json_encode(['error' => ['status' => $kode, 'code' => $db ? 'service_unavailable' : 'server_error', 'message' => $text]], JSON_UNESCAPED_UNICODE);
        return;
    }
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>' . $kode . ' ' . htmlspecialchars($text) . '</title>'
       . '<style>body{font-family:system-ui,sans-serif;margin:0;padding:40px 24px;color:#2B1D14}h1{font-size:64px;margin:0 0 8px}p{font-size:18px;margin:0}</style></head>'
       . '<body><h1>' . $kode . '</h1><p>' . htmlspecialchars($text) . '</p></body></html>';
}
set_exception_handler('app_fail');

/**
 * Error fatal PHP (fungsi tidak ada, kehabisan memori, dsb.) tidak bisa ditangkap
 * oleh set_exception_handler di atas. Bagian ini menangkapnya di akhir eksekusi,
 * mencatatnya ke logs/error.log, dan menampilkan halaman error 500 yang rapi.
 */
ini_set('display_errors', '0');   // jangan bocorkan detail error ke pengunjung
ini_set('log_errors', '1');
register_shutdown_function(function () {
    $err = error_get_last();
    if (!$err || !in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) return;
    app_log('FATAL: ' . $err['message'] . ' @ ' . $err['file'] . ':' . $err['line']);
    if (headers_sent()) return;
    while (ob_get_level() > 0) @ob_end_clean();
    $GLOBALS['ERROR_CODE'] = 500;
    $halaman = dirname(__DIR__) . '/error.php';
    if (is_file($halaman)) require $halaman;
});
