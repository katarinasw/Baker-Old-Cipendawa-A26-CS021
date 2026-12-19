# Pesan error API

## Format respons error PHP
```json
{
  "error": {
    "status": 503,
    "code": "service_unavailable",
    "message": "secret belum diset atau Gemini/layanan pendukung tidak tersedia/kuota"
  }
}
```

`detail` opsional dapat berisi keterangan validasi yang aman. Stack trace, SQL error, path file, API key, token, serta data internal tidak pernah dikirim ke browser.

## Kegagalan koneksi PHP → FastAPI

| Kondisi | HTTP PHP | Perilaku |
|---|---:|---|
| AI_API_URL kosong/tidak valid | 503 | Konfigurasi layanan AI belum siap |
| PHP cURL tidak tersedia | 503 | Dependency server belum lengkap |
| AI_API_KEY kosong/placeholder | 503 | Secret server belum dikonfigurasi |
| API key FastAPI salah | 401 | Permintaan upstream ditolak |
| Validasi FastAPI 400/422 | 400 | Payload tidak sesuai skema |
| Produk forecasting tidak tersedia | 404 | Produk tidak tercakup dataset AI |
| FastAPI rate limit | 429 | Minta coba lagi |
| FastAPI mati/koneksi gagal/timeout | 503 | Layanan sementara tidak tersedia |
| Gemini timeout/kuota/provider gagal | 503 | Pesan aman agar pengguna mencoba lagi |
| JSON upstream rusak/tidak lengkap | 503 | Respons AI tidak dapat dipakai |
| Internal error | 500/503 | Detail teknis hanya masuk log server |

Chatbot utama `/api/v1/chat` dan jalur kompatibilitas `chatbot-api.php` menggunakan `includes/ai_chat_gateway.php` yang sama. Jika FastAPI gagal, aplikasi tidak fallback diam-diam ke Gemini atau rule-based PHP lama.

## Catatan konfigurasi

Koneksi PHP → FastAPI membutuhkan ekstensi PHP cURL. Query katalog/stok membutuhkan PDO MySQL; validasi teks UTF-8 menggunakan mbstring. Pastikan ketiganya aktif pada PHP XAMPP/Laragon.
