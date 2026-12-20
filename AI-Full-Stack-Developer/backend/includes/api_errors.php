<?php
/**
 * Pesan error API: teksnya sama persis dengan daftar "## Error".
 *
 *   400  payload tidak valid
 *   401  API key salah/tidak ada
 *   404  produk tidak tersedia di cakupan dataset
 *   503  secret belum diset atau Gemini/layanan pendukung tidak tersedia/kuota
 *   500  kesalahan internal; detail sensitif tidak dikirim ke pengguna
 *
 * Bentuk balasan:
 *   {"error": {"status": 404, "code": "flavor_not_found",
 *              "message": "produk tidak tersedia di cakupan dataset",
 *              "detail": "..."}}          <- detail hanya ada bila ada keterangan tambahan
 *
 * "message" selalu teks di atas. Keterangan yang lebih spesifik (misalnya kolom mana
 * yang salah) ada di "detail". Detail internal (nama tabel, path file, kunci) tidak
 * pernah dikirim; itu hanya masuk ke logs/error.log.
 */
const API_ERROR_MESSAGES = [
    400 => 'payload tidak valid',
    401 => 'API key salah/tidak ada',
    404 => 'produk tidak tersedia di cakupan dataset',
    503 => 'secret belum diset atau Gemini/layanan pendukung tidak tersedia/kuota',
    500 => 'kesalahan internal; detail sensitif tidak dikirim ke pengguna',
];

/** Kirim error 400/401/404/503/500 dengan pesan baku. $detail = keterangan tambahan (opsional). */
function api_fail(string $key, ?string $detail = null, ?string $code = null): never
{
    $map = ['invalid_payload' => [400, 'invalid_payload'], 'unauthorized' => [401, 'unauthorized'],
            'flavor_not_found' => [404, 'flavor_not_found'], 'service_unavailable' => [503, 'service_unavailable'],
            'server_error' => [500, 'server_error']];
    [$status, $defaultCode] = $map[$key] ?? $map['server_error'];
    api_error($status, $code ?? $defaultCode, $detail ?? '');
}
