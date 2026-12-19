<?php
/**
 * Internal PHP HTTP client for the Baker Old AI FastAPI service.
 * AI_API_KEY is read only from server environment/root .env and never sent to browser.
 */
require_once __DIR__ . '/errors.php';

class AiApiException extends RuntimeException
{
    public int $httpStatus;
    public string $safeCode;

    public function __construct(string $message, int $httpStatus = 503, string $safeCode = 'service_unavailable')
    {
        parent::__construct($message);
        $this->httpStatus = $httpStatus;
        $this->safeCode = $safeCode;
    }
}

/** Minimal .env reader; supports KEY=value and quoted values, no output of values. */
function ai_api_env_values(): array
{
    static $values = null;
    if ($values !== null) return $values;
    $values = [];
    $file = dirname(__DIR__) . '/.env';
    if (is_readable($file)) {
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            if (preg_match('/^[A-Z0-9_]+$/i', $key)) $values[$key] = trim($value, "\"'");
        }
    }
    return $values;
}

function ai_api_setting(string $key, string $default = ''): string
{
    $processValue = getenv($key);
    if ($processValue !== false && trim((string)$processValue) !== '') return trim((string)$processValue);
    $values = ai_api_env_values();
    return trim((string)($values[$key] ?? $default));
}

/**
 * @return array<string,mixed>
 * @throws AiApiException
 */
function ai_api_request(string $method, string $path, ?array $payload = null, bool $authenticated = true, ?int $timeout = null): array
{
    if (!function_exists('curl_init')) {
        throw new AiApiException('PHP cURL extension is not available.', 503, 'service_unavailable');
    }

    $baseUrl = rtrim(ai_api_setting('AI_API_URL'), '/');
    if ($baseUrl === '' || !preg_match('#^https?://#i', $baseUrl)) {
        throw new AiApiException('AI_API_URL is missing or invalid.', 503, 'service_unavailable');
    }

    $apiKey = ai_api_setting('AI_API_KEY');
    $normalizedKey = strtolower($apiKey);
    if ($authenticated && (
        $apiKey === '' ||
        in_array($apiKey, ['secret_internal', 'ganti-dengan-secret', 'CHANGE_ME'], true) ||
        str_contains($normalizedKey, 'isi-dengan') ||
        str_contains($normalizedKey, 'placeholder') ||
        str_contains($normalizedKey, 'change-me')
    )) {
        throw new AiApiException('AI_API_KEY is not configured.', 503, 'service_unavailable');
    }

    if ($path === '' || $path[0] !== '/' || strpos($path, "\n") !== false) {
        throw new AiApiException('Invalid upstream path.', 500, 'server_error');
    }

    $timeout = $timeout ?? (int)ai_api_setting('AI_API_TIMEOUT_SECONDS', '60');
    $timeout = max(3, min($timeout, 120));
    $method = strtoupper($method);
    $headers = ['Accept: application/json'];
    if ($authenticated) $headers[] = 'X-API-Key: ' . $apiKey;

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CONNECTTIMEOUT => min(10, $timeout),
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_NOSIGNAL => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];

    if ($method !== 'GET') {
        $jsonPayload = $payload ?? [];
        if ($jsonPayload === []) $jsonPayload = (object)[];
        $json = json_encode($jsonPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) throw new AiApiException('Could not encode request.', 400, 'invalid_input');
        $options[CURLOPT_POSTFIELDS] = $json;
        $headers[] = 'Content-Type: application/json';
        $options[CURLOPT_HTTPHEADER] = $headers;
    }

    $ch = curl_init($baseUrl . $path);
    if ($ch === false) throw new AiApiException('Could not initialize HTTP client.', 503, 'service_unavailable');
    curl_setopt_array($ch, $options);
    $raw = curl_exec($ch);
    $curlError = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $curlError !== '') {
        app_log('AI upstream connection failure: ' . substr($curlError, 0, 180));
        throw new AiApiException('AI service cannot be reached.', 503, 'service_unavailable');
    }

    $decoded = json_decode((string)$raw, true);
    if (!is_array($decoded)) {
        app_log('AI upstream returned non-JSON response; HTTP ' . $status);
        throw new AiApiException('AI service returned invalid JSON.', 503, 'service_unavailable');
    }

    if ($status < 200 || $status >= 300) {
        $safeCode = 'service_unavailable';
        $safeStatus = 503;
        if ($status === 401) { $safeCode = 'unauthorized'; $safeStatus = 401; }
        elseif ($status === 404) { $safeCode = str_contains($path, '/stock/forecast') ? 'flavor_not_found' : 'not_found'; $safeStatus = 404; }
        elseif ($status === 422 || $status === 400) { $safeCode = 'invalid_input'; $safeStatus = 400; }
        elseif ($status === 429) { $safeCode = 'rate_limited'; $safeStatus = 429; }
        elseif ($status === 500) { $safeCode = 'server_error'; $safeStatus = 500; }
        app_log('AI upstream returned HTTP ' . $status . ' for ' . $method . ' ' . $path);
        throw new AiApiException('AI service request failed.', $safeStatus, $safeCode);
    }

    return $decoded;
}

/** Convert private upstream exceptions to the existing public PHP API error format. */
function ai_api_emit_error(AiApiException $exception): never
{
    if (function_exists('api_fail')) {
        if ($exception->safeCode === 'unauthorized') api_fail('unauthorized');
        if ($exception->safeCode === 'flavor_not_found') api_fail('flavor_not_found');
        if ($exception->safeCode === 'not_found') api_error(404, 'not_found', 'Resource layanan AI tidak ditemukan.');
        if ($exception->safeCode === 'invalid_input') api_error(400, 'invalid_input', 'Permintaan tidak sesuai dengan skema layanan AI.');
        if ($exception->safeCode === 'rate_limited') api_error(429, 'rate_limited', 'Kuota atau batas penggunaan AI tercapai. Periksa kuota/billing Gemini, lalu coba lagi setelah kuota tersedia.');
        if ($exception->safeCode === 'server_error') api_fail('server_error');
        api_fail('service_unavailable');
    }

    http_response_code($exception->httpStatus);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Layanan AI sedang tidak tersedia. Silakan coba lagi nanti.'], JSON_UNESCAPED_UNICODE);
    exit;
}
