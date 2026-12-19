
<?php
/**
 * Shared PHP -> FastAPI chat gateway.
 * Used by both chat routes.
 *
 * FastAPI tetap menjadi mesin utama untuk:
 * - Intent classification
 * - RAG
 * - Gemini generation
 *
 * PHP menyediakan konteks database dan kartu produk
 * menggunakan algoritma rekomendasi BakerBot yang sudah tersedia.
 */

require_once __DIR__ . '/ai_api_client.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/bakerbot.php';


/**
 * Memulai session jika belum aktif.
 */
function ai_chat_start_session_if_needed(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $secure = (
        !empty($_SERVER['HTTPS']) &&
        strtolower((string)$_SERVER['HTTPS']) !== 'off'
    );

    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $secure
    ]);

    @session_start();
}


/**
 * Browser tidak boleh menentukan audience secara langsung.
 * Role ditentukan dari session PHP.
 */
function ai_chat_resolve_audience(): string
{
    ai_chat_start_session_if_needed();

    $current = function_exists('user')
        ? user()
        : ($_SESSION['user'] ?? null);

    $audience = (
        is_array($current) &&
        ($current['role'] ?? '') === 'admin'
    ) ? 'owner' : 'customer';

    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_write_close();
    }

    return $audience;
}


/**
 * Mengambil katalog, stok terbaru, dan data produk dari MySQL.
 */
function ai_chat_load_context(): array
{
    $sql = 'SELECT id, name, tagline, description, price, stock,
                   ingredients, allergen
            FROM flavors
            WHERE is_active = 1
            ORDER BY id';

    $rows = db()->query($sql)->fetchAll();

    $publicLines = [];
    $liveLines = [];

    foreach ($rows as $row) {
        $name = trim((string)$row['name']);
        $tagline = trim((string)($row['tagline'] ?? ''));
        $description = trim((string)($row['description'] ?? ''));
        $ingredients = trim((string)($row['ingredients'] ?? ''));
        $allergen = trim((string)($row['allergen'] ?? ''));

        $price = (int)$row['price'];
        $stock = (int)$row['stock'];

        $publicLines[] =
            '- ' . $name .
            ' | Harga: Rp ' . number_format($price, 0, ',', '.') .
            ($tagline !== '' ? ' | ' . $tagline : '') .
            ($description !== '' ? ' | ' . $description : '') .
            ($ingredients !== '' ? ' | Bahan: ' . $ingredients : '') .
            ($allergen !== '' ? ' | Alergen: ' . $allergen : '');

        $threshold = defined('LOW_STOCK')
            ? (int)LOW_STOCK
            : 10;

        $status = $stock <= 0
            ? 'habis'
            : ($stock <= $threshold ? 'menipis' : 'tersedia');

        $liveLines[] =
            '- ' . $name .
            ': ' . $stock . ' pcs (' . $status . ')';
    }

    $public = "KATALOG PUBLIK BAKER OLD (dibaca dari MySQL saat request):\n"
        . ($publicLines
            ? implode("\n", $publicLines)
            : 'Belum ada produk aktif.');

    $live = "STOK LIVE BAKER OLD (dibaca dari MySQL saat request, bukan data historis atau prediksi):\n"
        . ($liveLines
            ? implode("\n", $liveLines)
            : 'Data stok belum tersedia.');

    return [
        'public_context' => mb_substr($public, 0, 5000),
        'live_context' => mb_substr($live, 0, 3000),

        'owner_context' =>
            mb_substr($public, 0, 3500) .
            "\n\n" .
            mb_substr($live, 0, 1400),

        'flavors' => $rows,
    ];
}


/**
 * Mencari seluruh produk yang disebut langsung oleh pengguna.
 *
 * Berbeda dari bb_understand(), fungsi ini:
 * - Menangani tanda baca koma dan titik.
 * - Mendeteksi beberapa produk sekaligus.
 * - Mengutamakan nama produk yang lebih panjang.
 * - Menghindari duplikasi kecocokan nama produk.
 *
 * Fungsi ini hanya membantu pemilihan kartu.
 * Algoritma pemahaman dan rekomendasi BakerBot tidak diubah.
 */
function ai_chat_find_mentioned_flavor_ids(
    string $message,
    array $flavors
): array {

    // Normalisasi pesan pengguna.
    $normalizedMessage = bb_normalize($message);

    $normalizedMessage = preg_replace(
        '/[^\p{L}\p{N}\s]/u',
        ' ',
        $normalizedMessage
    );

    $normalizedMessage = trim(
        preg_replace('/\s+/u', ' ', $normalizedMessage)
    );

    if ($normalizedMessage === '') {
        return [];
    }

    $candidates = [];

    foreach ($flavors as $flavor) {

        $name = bb_normalize(
            (string)($flavor['name'] ?? '')
        );

        $name = preg_replace(
            '/[^\p{L}\p{N}\s]/u',
            ' ',
            $name
        );

        $name = trim(
            preg_replace('/\s+/u', ' ', $name)
        );

        if ($name === '') {
            continue;
        }

        // Nama lengkap menjadi prioritas.
        $aliases = [$name];

        // Mendukung produk yang memiliki akhiran "New".
        $baseName = preg_replace('/\s+new$/u', '', $name);

        if ($baseName !== $name && $baseName !== '') {
            $aliases[] = $baseName;
        }

        foreach (array_unique($aliases) as $alias) {

            $pattern = '/(?<![\p{L}\p{N}])'
                . preg_quote($alias, '/')
                . '(?![\p{L}\p{N}])/u';

            if (!preg_match_all(
                $pattern,
                $normalizedMessage,
                $matches,
                PREG_OFFSET_CAPTURE
            )) {
                continue;
            }

            foreach ($matches[0] as $match) {

                $matchedText = $match[0];
                $start = $match[1];

                $candidates[] = [
                    'id' => $flavor['id'],
                    'start' => $start,
                    'end' => $start + strlen($matchedText),
                    'length' => strlen($matchedText),
                ];
            }
        }
    }

    if (!$candidates) {
        return [];
    }

    // Nama terpanjang diperiksa terlebih dahulu.
    // Contoh: "Pandan Cokelat" didahulukan dari "Cokelat".
    usort(
        $candidates,
        static function ($a, $b) {
            return ($b['length'] <=> $a['length'])
                ?: ($a['start'] <=> $b['start']);
        }
    );

    $accepted = [];

    foreach ($candidates as $candidate) {

        $overlap = false;

        foreach ($accepted as $existing) {

            if (
                $candidate['start'] < $existing['end'] &&
                $candidate['end'] > $existing['start']
            ) {
                $overlap = true;
                break;
            }
        }

        if (!$overlap) {
            $accepted[] = $candidate;
        }
    }

    // Kembalikan berdasarkan urutan penyebutan pengguna.
    usort(
        $accepted,
        static fn($a, $b) => $a['start'] <=> $b['start']
    );

    $result = [];
    $seen = [];

    foreach ($accepted as $item) {

        $key = (string)$item['id'];

        if (!isset($seen[$key])) {
            $seen[$key] = true;
            $result[] = $item['id'];
        }
    }

    return $result;
}


/**
 * Menentukan apakah pengguna meminta seluruh daftar menu.
 */
function ai_chat_is_menu_request(
    string $message,
    array $understanding
): bool {

    if (($understanding['intent'] ?? '') === 'menu') {
        return true;
    }

    $text = mb_strtolower($message, 'UTF-8');

    $menuPattern = '/\b(
        menu
        |menunya
        |daftar
        |semua\s+(?:rasa|varian|produk)
        |seluruh\s+(?:rasa|varian|produk)
        |apa\s+saja\s+(?:menu|produk|roti|varian|rasa)
        |produk\s+apa\s+saja
        |roti\s+apa\s+saja
        |varian\s+apa\s+saja
        |rasa\s+apa\s+saja
    )\b/ux';

    return preg_match($menuPattern, $text) === 1;
}


/**
 * Membuat kartu produk berdasarkan pesan pengguna
 * dan jawaban FastAPI.
 *
 * Aturan:
 * 1. Menu lengkap: semua produk.
 * 2. Produk disebut spesifik: semua produk yang disebut.
 * 3. Rekomendasi umum: maksimal tiga produk.
 *
 * Tidak mengubah algoritma rekomendasi BakerBot.
 */
function ai_chat_build_product_cards(
    string $message,
    string $answer,
    string $intent,
    array $flavors
): array {

    if (empty($flavors)) {
        return [];
    }

    $allowedIntents = [
        'tanya_produk',
        'rekomendasi_produk',
        'cek_ketersediaan',
        'pemesanan'
    ];

    if (!in_array($intent, $allowedIntents, true)) {
        return [];
    }

    try {

        // Analisis preferensi menggunakan algoritma BakerBot.
        $understanding = bb_understand(
            $message,
            $flavors
        );

        // Perbaikan khusus pemilihan produk yang disebut pengguna.
        // Tidak mengubah classifier atau algoritma rekomendasi.
        $mentionedIds = ai_chat_find_mentioned_flavor_ids(
            $message,
            $flavors
        );

        // Ranking tetap menggunakan algoritma asli BakerBot.
        $ranked = bb_recommend(
            $flavors,
            $understanding['prefs'],
            $mentionedIds
        );


        // -------------------------------------------------
        // 1. PERTANYAAN SELURUH MENU
        // -------------------------------------------------

        if (ai_chat_is_menu_request($message, $understanding)) {

            $allProducts = array_map(
                static function ($flavor) {
                    return [
                        'flavor' => $flavor,
                        'score' => 0,
                        'reasons' => [],
                        'excluded' => null
                    ];
                },
                $flavors
            );

            return bb_cards($allProducts);
        }


        // -------------------------------------------------
        // 2. PERTANYAAN PRODUK SPESIFIK
        // -------------------------------------------------

        if (!empty($mentionedIds)) {

            // Indeks hasil ranking berdasarkan ID produk.
            $rankedById = [];

            foreach ($ranked as $item) {

                $productId = (string)$item['flavor']['id'];

                $rankedById[$productId] = $item;
            }

            $selectedProducts = [];

            // Urutan kartu mengikuti urutan katalog database.
            foreach ($flavors as $flavor) {

                $productId = (string)$flavor['id'];

                if (!in_array(
                    $productId,
                    array_map('strval', $mentionedIds),
                    true
                )) {
                    continue;
                }

                if (isset($rankedById[$productId])) {

                    // Produk tetap ditampilkan walaupun mempunyai
                    // status excluded pada ranking, karena pengguna
                    // sedang meminta informasi produk tersebut.
                    $selectedProducts[] = $rankedById[$productId];

                } else {

                    $selectedProducts[] = [
                        'flavor' => $flavor,
                        'score' => 0,
                        'reasons' => [],
                        'excluded' => null
                    ];
                }
            }

            return bb_cards($selectedProducts);
        }


        // -------------------------------------------------
        // 3. REKOMENDASI UMUM
        // -------------------------------------------------

        $eligibleRanked = array_values(
            array_filter(
                $ranked,
                static function ($item) {
                    return ($item['excluded'] ?? null) === null;
                }
            )
        );

        return bb_cards_from_text(
            $answer,
            $flavors,
            $eligibleRanked
        );

    } catch (Throwable $exc) {

        // Kegagalan kartu tidak boleh menggagalkan jawaban AI.
        app_log(
            'BakerBot product card generation failed: ' .
            get_class($exc)
        );

        return [];
    }
}


/**
 * Mengirim pertanyaan ke FastAPI dan mengembalikan
 * jawaban beserta kartu produk untuk widget website.
 */
function ai_chat_via_fastapi(string $message): array
{
    $message = trim($message);

    if ($message === '') {
        throw new InvalidArgumentException(
            'Pesan tidak boleh kosong.'
        );
    }

    if (mb_strlen($message) > 500) {
        throw new InvalidArgumentException(
            'Pesan maksimal 500 karakter.'
        );
    }

    // Menentukan customer atau owner dari session PHP.
    $audience = ai_chat_resolve_audience();

    // Mengambil katalog dan stok terbaru dari MySQL.
    $context = ai_chat_load_context();

    $payload = [
        'message' => $message,

        'audience' => $audience,

        'public_context' => $audience === 'owner'
            ? $context['owner_context']
            : $context['public_context'],

        'live_context' => $context['live_context'],
    ];

    $chatTimeout = (int)ai_api_setting(
        'AI_API_TIMEOUT_SECONDS',
        '70'
    );

    // FastAPI tetap menjadi mesin utama pemrosesan AI.
    $result = ai_api_request(
        'POST',
        '/api/v1/chat',
        $payload,
        true,
        $chatTimeout
    );

    $answer = trim(
        (string)($result['answer'] ?? '')
    );

    $intent = trim(
        (string)($result['intent'] ?? '')
    );

    if ($answer === '' || $intent === '') {

        app_log(
            'AI chat response missing required fields.'
        );

        throw new AiApiException(
            'AI response incomplete.',
            503,
            'service_unavailable'
        );
    }

    // Menyusun kartu berdasarkan pesan pengguna,
    // intent FastAPI, dan katalog MySQL.
    $cards = ai_chat_build_product_cards(
        $message,
        $answer,
        $intent,
        $context['flavors']
    );

    return [
        'reply' => $answer,

        'cards' => $cards,

        'provider' => trim(
            (string)($result['model'] ?? 'FastAPI AI Baker Old')
        ),

        'intent' => [
            'intent' => $intent,
            'confidence' => (float)($result['confidence'] ?? 0)
        ],

        'audience' => $audience,
    ];
}
