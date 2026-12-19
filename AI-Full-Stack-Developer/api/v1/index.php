<?php
/**
 * REST API Baker Old Cipendawa v1; data operasional MySQL dan layanan AI FastAPI.
 * Dipakai tim AI dan Data Science untuk mengambil data penjualan dan stok.
 * Kontrak lengkap (endpoint, format respons, kode error): lihat docs/API.md
 *
 *   GET /api/v1/health
 *   GET /api/v1/menu                (publik, tanpa API key: daftar rasa + status stok untuk front-end)
 *   GET /api/v1/flavors
 *   GET /api/v1/stock/low
 *   GET /api/v1/sales/daily?from=YYYY-MM-DD&to=YYYY-MM-DD
 *   GET  /api/v1/metadata           (API key: cakupan data & model, internal)
 *   POST /api/v1/stock/forecast     (API key: prediksi saldo stok H+1)
 *   POST /api/v1/intent             (publik, dibatasi laju: klasifikasi niat)
 *   POST /api/v1/sentiment          (publik, dibatasi laju: demo sentimen)
 *   POST /api/v1/chat               (publik, dibatasi laju: PHP gateway -> FastAPI)
 *
 * Endpoint internal PHP memakai API_KEY; koneksi PHP -> FastAPI memakai AI_API_KEY dari root .env.
 */
// Peringatan/deprecated PHP tidak boleh tercetak ke badan JSON (merusak parsing di browser).
ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/errors.php';
require_once __DIR__ . '/../../includes/ai_api_client.php';
require_once __DIR__ . '/../../includes/ai_chat_gateway.php';

function api_cors(): void
{
    // Front-end terpisah (folder frontend/) berjalan di alamat lain, jadi API perlu izin CORS.
    // Atur CORS_ORIGIN di config/config.php ke origin front-end yang benar.
    header('Access-Control-Allow-Origin: ' . (defined('CORS_ORIGIN') ? CORS_ORIGIN : 'http://localhost:5173'));
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: X-API-Key, Content-Type');
}
function api_out(int $status, array $body): never
{
    api_cors();
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function api_error(int $status, string $code, string $message = ''): never
{
    // Kode 400/401/404/503/500 memakai teks baku (includes/api_errors.php); kalimat spesifik masuk ke "detail".
    $err = ['status' => $status, 'code' => $code, 'message' => API_ERROR_MESSAGES[$status] ?? $message];
    if ($message !== '' && $message !== $err['message']) $err['detail'] = $message;
    api_out($status, ['error' => $err]);
}
require_once __DIR__ . '/../../includes/api_errors.php';   // katalog 400/401/404/503/500 + api_fail()

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {   // preflight CORS dari browser
    api_cors();
    http_response_code(204);
    exit;
}

// Ambil bagian jalur setelah /api/v1/
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$pos  = strpos($path, '/api/v1');
$route = $pos === false ? '' : substr($path, $pos + strlen('/api/v1'));
$route = trim(preg_replace('#^/?index\.php#', '', $route), '/');
if ($route === '' && isset($_GET['r'])) $route = trim((string)$_GET['r'], '/');   // cadangan: ?r=flavors

// ---- Metode yang diizinkan per endpoint ----
const API_POST_ROUTES = ['stock/forecast', 'intent', 'sentiment', 'chat'];
const API_PUBLIC_POST = ['intent', 'sentiment', 'chat'];     // tanpa API key, tapi dibatasi laju per IP
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$needPost = in_array($route, API_POST_ROUTES, true);
if ($needPost && $method !== 'POST') { header('Allow: POST'); api_error(405, 'method_not_allowed', 'Endpoint ini hanya menerima POST.'); }
if (!$needPost && $method !== 'GET')  { header('Allow: GET');  api_error(405, 'method_not_allowed', 'Endpoint ini hanya menerima GET.'); }

function api_has_valid_key(): bool
{
    $given = $_SERVER['HTTP_X_API_KEY'] ?? '';
    return defined('API_KEY') && API_KEY !== '' && $given !== '' && hash_equals(API_KEY, $given);
}
/** Batas laju sederhana per IP (berkas di folder temp). Pemegang API key tidak dibatasi. */
function api_rate_limit(string $bucket, int $max, int $window = 60): void
{
    if (api_has_valid_key()) return;
    $file = sys_get_temp_dir() . '/boc_rl_' . md5($bucket . '|' . ($_SERVER['REMOTE_ADDR'] ?? '0')) . '.json';
    $fh = @fopen($file, 'c+');
    if (!$fh) return;                                     // gagal membuat berkas: jangan blokir pengguna
    flock($fh, LOCK_EX);
    $hits = json_decode((string)stream_get_contents($fh), true) ?: [];
    $now = time();
    $hits = array_values(array_filter($hits, fn($t) => $t > $now - $window));
    if (count($hits) >= $max) {
        flock($fh, LOCK_UN); fclose($fh);
        header('Retry-After: ' . $window);
        api_error(429, 'rate_limited', 'Terlalu banyak permintaan. Coba lagi sebentar lagi.');
    }
    $hits[] = $now;
    ftruncate($fh, 0); rewind($fh); fwrite($fh, json_encode($hits));
    flock($fh, LOCK_UN); fclose($fh);
}
/** Baca badan JSON (objek). Salah format = 400. */
function api_body(): array
{
    $raw = file_get_contents('php://input');
    if (strlen($raw) > 20000) api_error(413, 'payload_too_large', 'Badan permintaan maksimal 20 KB.');
    $d = json_decode($raw, true);
    if (!is_array($d) || array_is_list($d) && $d !== []) api_error(400, 'invalid_json', 'Badan permintaan harus berupa objek JSON. Kirim dengan header Content-Type: application/json.');
    return $d;
}
function api_active_flavors(): array
{
    $rows = db()->query('SELECT id, name, tagline, description, price, stock, ingredients, allergen FROM flavors WHERE is_active = 1 ORDER BY id')->fetchAll();
    foreach ($rows as &$r) { $r['id'] = (int)$r['id']; $r['price'] = (int)$r['price']; $r['stock'] = (int)$r['stock']; }
    return $rows;
}

// ---- Browser-facing AI POST routes: PHP forwards model work to FastAPI. ----
if (in_array($route, API_PUBLIC_POST, true)) {
    api_rate_limit($route, $route === 'chat' ? 20 : 60);
    $in = api_body();

    if ($route === 'sentiment') {
        $texts = $in['texts'] ?? (isset($in['text']) ? [$in['text']] : null);
        if (!is_array($texts) || !$texts || count($texts) > 50) {
            api_error(400, 'invalid_input', 'Kirim "text" (string) atau "texts" (maksimal 50 string).');
        }
        $out = [];
        foreach ($texts as $textItem) {
            if (!is_string($textItem) || trim($textItem) === '' || mb_strlen($textItem) > 500) {
                api_error(400, 'invalid_input', 'Setiap teks harus string tidak kosong, maksimal 500 karakter.');
            }
            try {
                $remote = ai_api_request('POST', '/api/v1/sentiment', ['text' => trim($textItem)], true, 30);
            } catch (AiApiException $exception) {
                ai_api_emit_error($exception);
            }
            $out[] = ['text' => $textItem] + $remote;
        }
        api_out(200, isset($in['text']) && !isset($in['texts']) ? ['data' => $out[0]] : ['data' => $out]);
    }

    $text = $route === 'chat' ? ($in['message'] ?? null) : ($in['text'] ?? null);
    if (!is_string($text) || trim($text) === '') {
        api_error(400, 'invalid_input', $route === 'chat' ? 'Kirim "message" (string tidak kosong).' : 'Kirim "text" (string tidak kosong).');
    }
    $text = trim($text);
    if (mb_strlen($text) > 500) api_error(400, 'invalid_input', 'Teks maksimal 500 karakter.');

    if ($route === 'intent') {
        try {
            $remote = ai_api_request('POST', '/api/v1/intent', ['text' => $text], true, 30);
        } catch (AiApiException $exception) {
            ai_api_emit_error($exception);
        }
        api_out(200, ['data' => $remote]);
    }

    try {
        // audience and context are resolved inside the server-side gateway, never trusted from JS.
        $chat = ai_chat_via_fastapi($text);
    } catch (InvalidArgumentException $exception) {
        api_error(400, 'invalid_input', $exception->getMessage());
    } catch (AiApiException $exception) {
        ai_api_emit_error($exception);
    } catch (Throwable $exception) {
        app_log('Chat gateway failed: ' . get_class($exception) . ' (details withheld).');
        api_fail('service_unavailable');
    }

    api_out(200, [
        'data' => [
            'reply' => $chat['reply'],
            'cards' => $chat['cards'],
            'provider' => $chat['provider'],
            'intent' => $chat['intent'],
        ],
        'updated_at' => date('c'),
    ]);
}

if ($route === 'health') {
    $aiHealth = ['status' => 'unavailable'];
    try {
        $aiHealth = ai_api_request('GET', '/api/v1/health', null, false, 5);
    } catch (AiApiException $exception) {
        app_log('AI health probe failed: ' . $exception->safeCode);
    }
    api_out(200, [
        'status' => 'ok',
        'service' => SITE_NAME,
        'version' => 'v1',
        'time' => date('c'),
        'ai_backend' => $aiHealth,
    ]);
}

// ---- Publik: menu dan status stok roti (tidak berisi data pelanggan atau penjualan) ----
if ($route === 'menu') {
    $rows = db()->query('SELECT id, name, tagline, price, stock, color, image FROM flavors WHERE is_active = 1 ORDER BY id')->fetchAll();
    $data = array_map(function ($r) {
        $stock = (int)$r['stock'];
        return ['id' => (int)$r['id'], 'name' => $r['name'], 'tagline' => $r['tagline'], 'price' => (int)$r['price'],
                'stock' => $stock, 'status' => $stock <= 0 ? 'habis' : ($stock <= LOW_STOCK ? 'menipis' : 'tersedia'),
                'color' => $r['color'], 'image' => $r['image'] ? 'uploads/' . $r['image'] : null];
    }, $rows);
    api_out(200, ['data' => $data, 'updated_at' => date('c')]);
}

// ---- Autentikasi API key ----
if (!defined('API_KEY') || API_KEY === '') {
    api_error(503, 'api_disabled', 'API belum diaktifkan. Isi API_KEY di config/config.php.');
}
$given = $_SERVER['HTTP_X_API_KEY'] ?? '';
if ($given === '' || !hash_equals(API_KEY, $given)) {
    api_fail('unauthorized');
}

switch ($route) {
    case 'flavors':
        $rows = db()->query('SELECT id, name, price, stock FROM flavors WHERE is_active = 1 ORDER BY id')->fetchAll();
        foreach ($rows as &$r) { $r = ['id' => (int)$r['id'], 'name' => $r['name'], 'price' => (int)$r['price'], 'stock' => (int)$r['stock']]; }
        api_out(200, ['data' => $rows]);

    case 'stock/low':
        $f = db()->prepare('SELECT id, name, stock FROM flavors WHERE is_active = 1 AND stock <= ? ORDER BY stock, name');
        $f->bindValue(1, (int)LOW_STOCK, PDO::PARAM_INT);
        $f->execute();
        $flavors = array_map(fn($r) => ['id' => (int)$r['id'], 'name' => $r['name'], 'stock' => (int)$r['stock']], $f->fetchAll());
        $ings = array_map(fn($r) => ['id' => (int)$r['id'], 'name' => $r['name'], 'stock' => (float)$r['stock'], 'min_stock' => (float)$r['min_stock']], low_ingredients());
        api_out(200, ['data' => ['threshold' => LOW_STOCK, 'flavors' => $flavors, 'ingredients' => $ings]]);

    case 'sales/daily':
        $isDate = fn($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false && date('Y-m-d', strtotime($d)) === $d;
        $to   = $_GET['to']   ?? date('Y-m-d');
        $from = $_GET['from'] ?? date('Y-m-d', strtotime($to . ' -29 days'));
        if (!$isDate($from) || !$isDate($to)) api_error(400, 'invalid_date', 'Format tanggal harus YYYY-MM-DD, misalnya 2026-11-30.');
        if ($from > $to) api_error(400, 'invalid_range', 'Tanggal from tidak boleh setelah tanggal to.');
        if ((strtotime($to) - strtotime($from)) / 86400 > 366) api_error(400, 'range_too_long', 'Rentang tanggal maksimal 366 hari.');
        $st = db()->prepare(
            "SELECT DATE(o.created_at) AS tanggal, i.flavor_id, i.flavor_name, SUM(i.qty) AS qty, SUM(i.subtotal) AS revenue
               FROM order_items i JOIN orders o ON o.id = i.order_id
              WHERE o.status <> 'batal' AND DATE(o.created_at) BETWEEN ? AND ?
              GROUP BY DATE(o.created_at), i.flavor_id, i.flavor_name
              ORDER BY tanggal, i.flavor_id");
        $st->execute([$from, $to]);
        $rows = array_map(fn($r) => ['date' => $r['tanggal'], 'flavor_id' => (int)$r['flavor_id'], 'flavor' => $r['flavor_name'],
                                      'qty' => (int)$r['qty'], 'revenue' => (int)$r['revenue']], $st->fetchAll());
        api_out(200, ['from' => $from, 'to' => $to, 'data' => $rows]);

    case 'metadata':
        try {
            $remoteMetadata = ai_api_request('GET', '/api/v1/metadata', null, true, 20);
        } catch (AiApiException $exception) {
            ai_api_emit_error($exception);
        }
        $db = db();
        $fl = api_active_flavors();
        $tot = (int)$db->query('SELECT COUNT(*) FROM flavors')->fetchColumn();
        $sales = $db->query(
            "SELECT MIN(DATE(o.created_at)) AS first_d, MAX(DATE(o.created_at)) AS last_d,
                    COUNT(DISTINCT DATE(o.created_at)) AS days, COALESCE(SUM(i.qty),0) AS qty
               FROM order_items i JOIN orders o ON o.id = i.order_id
              WHERE o.status <> 'batal'"
        )->fetch();

        api_out(200, ['data' => [
            'service' => SITE_NAME,
            'version' => 'v1',
            'generated_at' => date('c'),
            'items' => [
                'flavors_total' => $tot,
                'flavors_active' => count($fl),
                'low_stock_threshold' => (int)LOW_STOCK,
            ],
            'sales_history' => [
                'first_date' => $sales['first_d'],
                'last_date' => $sales['last_d'],
                'days_with_sales' => (int)$sales['days'],
                'total_qty' => (int)$sales['qty'],
            ],
            'ai_backend' => $remoteMetadata,
        ]]);

    case 'stock/forecast':
        $in = api_body();
        $horizon = $in['horizon_days'] ?? 1;
        if (!is_int($horizon) || $horizon !== 1) {
            api_error(400, 'invalid_input', 'Model AI Baker Old hanya mendukung prediksi saldo stok H+1.');
        }
        $planned = $in['planned_production'] ?? [];
        $plannedValues = is_array($planned) ? array_values($planned) : [$planned];
        foreach ($plannedValues as $value) {
            if ((is_int($value) || is_float($value)) && (float)$value === 0.0) continue;
            api_error(400, 'invalid_input', 'Model AI Baker Old tidak menerima planned_production. Gunakan prediksi H+1 tanpa penyesuaian produksi.');
        }

        $request = [];
        if (isset($in['flavor_id'])) {
            if (!is_int($in['flavor_id'])) api_error(400, 'invalid_input', '"flavor_id" harus bilangan bulat.');
            $statement = db()->prepare('SELECT name FROM flavors WHERE id = ? AND is_active = 1 LIMIT 1');
            $statement->execute([$in['flavor_id']]);
            $flavorName = $statement->fetchColumn();
            if (!$flavorName) api_fail('flavor_not_found');

            // Explicitly validated mappings only; different products must not be conflated.
            $aliases = ['original' => 'Original New', 'cokelat' => 'Cokelat New', 'keju' => 'Keju New'];
            $datasetProduct = $aliases[mb_strtolower(trim((string)$flavorName))] ?? null;
            if ($datasetProduct === null) {
                api_error(404, 'flavor_not_found', 'Rasa ini tidak memiliki pasangan yang tervalidasi pada dataset forecasting AI.');
            }
            $request['produk'] = $datasetProduct;
        } elseif (isset($in['produk'])) {
            if (!is_string($in['produk']) || trim($in['produk']) === '') {
                api_error(400, 'invalid_input', '"produk" harus berupa nama produk dataset yang valid.');
            }
            $request['produk'] = trim($in['produk']);
        }

        try {
            $forecast = ai_api_request('POST', '/api/v1/stock/forecast', $request, true, 45);
        } catch (AiApiException $exception) {
            ai_api_emit_error($exception);
        }
        $forecast['source_note'] = 'Prediksi saldo stok H+1 dari snapshot historis AI. Bukan stok aktual MySQL dan bukan prediksi penjualan.';
        api_out(200, $forecast);

    default:
        api_error(404, 'not_found', 'Endpoint tidak ditemukan. Lihat docs/API.md.');
}
