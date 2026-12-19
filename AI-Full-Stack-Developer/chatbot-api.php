<?php
/**
 * Backward-compatible chatbot URL. Both this route and /api/v1/chat use FastAPI.
 * There is intentionally no fallback to the legacy PHP Gemini/rule-based chatbot.
 */
ini_set('display_errors', '0');
error_reporting(E_ALL);
ob_start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/errors.php';
require_once __DIR__ . '/includes/api_errors.php';
require_once __DIR__ . '/includes/ai_chat_gateway.php';

function chatbot_json(int $status, array $body): never
{
    while (ob_get_level() > 0) @ob_end_clean();
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    chatbot_json(405, ['success' => false, 'error' => 'Endpoint chatbot hanya menerima POST.']);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $secure]);
    @session_start();
}
$now = time();
$_SESSION['bb_hits'] = array_values(array_filter($_SESSION['bb_hits'] ?? [], fn($time) => $time > $now - 60));
if (count($_SESSION['bb_hits']) >= 15) {
    chatbot_json(429, ['success' => false, 'error' => 'Pesannya terlalu cepat, tunggu sebentar ya.']);
}
$_SESSION['bb_hits'][] = $now;

$input = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($input)) chatbot_json(400, ['success' => false, 'error' => 'Format pesan tidak valid.']);
$message = trim((string)($input['message'] ?? ''));
if ($message === '') chatbot_json(400, ['success' => false, 'error' => 'Pesan tidak boleh kosong.']);
if (mb_strlen($message) > 500) chatbot_json(400, ['success' => false, 'error' => 'Pesan maksimal 500 karakter.']);

try {
    $result = ai_chat_via_fastapi($message);
    chatbot_json(200, [
        'success' => true,
        'reply' => $result['reply'],
        'cards' => $result['cards'],
        'source' => $result['provider'],
        'intent' => $result['intent'],
    ]);
} catch (AiApiException $exception) {
    app_log('Chatbot FastAPI upstream error; HTTP ' . $exception->httpStatus . '.');
    $status = in_array($exception->httpStatus, [400, 401, 404, 429], true) ? $exception->httpStatus : 503;
    chatbot_json($status, ['success' => false, 'error' => 'Layanan AI sedang tidak tersedia. Silakan coba lagi nanti.']);
} catch (InvalidArgumentException $exception) {
    chatbot_json(400, ['success' => false, 'error' => $exception->getMessage()]);
} catch (Throwable $exception) {
    app_log('Chatbot gateway failed: ' . get_class($exception) . ' (details withheld).');
    chatbot_json(503, ['success' => false, 'error' => 'Layanan AI sedang tidak tersedia. Silakan coba lagi nanti.']);
}
