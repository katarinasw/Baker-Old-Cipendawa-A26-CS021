# Draft Kontrak API Baker Old AI

Base URL lokal: `http://localhost:8000`
Semua endpoint selain `/api/v1/health` memerlukan header internal `X-API-Key`.
API key hanya disimpan di server PHP dan server AI. Jangan menaruh key di JavaScript/frontend.

## Endpoint
- `GET /api/v1/health` — health check.
- `GET /api/v1/metadata` — daftar item/cakupan dataset (internal).
- `POST /api/v1/stock/forecast` — prediksi saldo stok H+1.
- `POST /api/v1/intent` — intent classifier.
- `POST /api/v1/sentiment` — model sentiment demo.
- `POST /api/v1/chat` — classifier + RAG + Gemini.

## Request contoh
`POST /api/v1/stock/forecast`
```json
{"produk":"Cokelat New"}
```

`POST /api/v1/chat`
```json
{
  "message":"Stok Cream Coffee hari ini masih ada?",
  "audience":"customer",
  "public_context":"Menu publik yang sudah divalidasi...",
  "live_context":"Cream Coffee: tersedia (dibaca dari database saat request)."
}
```

**Penting:** `audience` tidak boleh dipercaya dari browser. Backend PHP menentukan `owner` setelah memeriksa sesi/login, kemudian memanggil API AI secara server-to-server. Pelanggan tidak boleh menerima data stok historis internal. Stok live harus dibaca dari database aplikasi, bukan RAG/CSV.

## Error
- `400`: payload tidak valid (validasi Pydantic/FastAPI).
- `401`: API key salah/tidak ada.
- `404`: produk tidak tersedia di cakupan dataset.
- `503`: secret belum diset atau Gemini/layanan pendukung tidak tersedia/kuota.
- `500`: kesalahan internal; detail sensitif tidak dikirim ke pengguna.

## WhatsApp Cloud API webhook
- `GET /webhooks/whatsapp` — verifikasi callback menggunakan `WA_VERIFY_TOKEN`.
- `POST /webhooks/whatsapp` — menerima event; signature `X-Hub-Signature-256` diverifikasi dengan `WA_APP_SECRET`.
- Pengiriman pesan menggunakan `WA_ACCESS_TOKEN`, `WA_PHONE_NUMBER_ID`, dan `WA_GRAPH_API_VERSION`.
- WhatsApp webhook tidak memakai `X-API-Key` dari PHP; autentikasinya menggunakan mekanisme verify token dan HMAC signature Meta.
- Pesan masuk teks diproses sebagai `audience=customer`. Histori stok internal tidak boleh dikirim ke pelanggan.
- Untuk informasi menu publik, isi `WA_PUBLIC_CONTEXT` hanya dengan fakta yang telah diverifikasi; untuk stok live diperlukan integrasi context dari database Full-stack.
- Balasan otomatis mengikuti jendela layanan percakapan WhatsApp; pesan proaktif di luar jendela memerlukan template yang disetujui Meta.

## Status
Draft ini harus dikonfirmasi oleh tim Full-stack sebelum integrasi dan deployment.
