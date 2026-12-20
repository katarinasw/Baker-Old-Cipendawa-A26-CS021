# Kontrak REST API v1 — Baker Old Cipendawa

API PHP menyediakan data operasional MySQL dan menjadi gateway server-side ke layanan FastAPI AI Baker Old. Semua respons berupa JSON. Endpoint browser hanya memanggil PHP; kunci internal FastAPI tidak pernah dikirim ke JavaScript.

## Arsitektur dan autentikasi

- Browser → PHP: endpoint chat, intent, dan sentiment publik dengan pembatasan laju per IP.
- PHP → FastAPI: `AI_API_URL` dan `AI_API_KEY` dari environment server/root `.env`; key dikirim melalui header `X-API-Key`.
- FastAPI: semua endpoint AI selain `/api/v1/health` memerlukan `X-API-Key`.
- Endpoint internal PHP seperti metadata, forecast, flavors, low stock, dan sales daily menggunakan `API_KEY` di `config/config.php`. Ini berbeda dari `AI_API_KEY`.
- `audience` chatbot diambil oleh PHP dari session. Browser tidak boleh menentukan `owner`.
- Stok aktual diambil dari tabel `flavors` MySQL ketika request. CSV/ChromaDB hanya data historis AI, bukan stok live.

## Endpoint PHP

| Method | Endpoint | Tujuan | Akses |
|---|---|---|---|
| GET | `/api/v1/health` | Status aplikasi PHP dan dependency FastAPI (`ai_backend`) | publik |
| GET | `/api/v1/menu` | Menu + stok publik untuk frontend | publik |
| GET | `/api/v1/metadata` | Metadata MySQL + metadata model FastAPI | `X-API-Key` PHP |
| POST | `/api/v1/stock/forecast` | Prediksi saldo stok H+1 dari model FastAPI | `X-API-Key` PHP |
| POST | `/api/v1/intent` | Intent classifier FastAPI | publik, dibatasi laju |
| POST | `/api/v1/sentiment` | Sentiment classifier FastAPI | publik, dibatasi laju |
| POST | `/api/v1/chat` | Chat gateway PHP → FastAPI | publik, dibatasi laju |
| GET | `/api/v1/flavors`, `/stock/low`, `/sales/daily` | Data operasional MySQL | `X-API-Key` PHP |

### GET `/api/v1/health`

Tidak memerlukan API key PHP. `status: ok` berarti router PHP hidup. Kondisi FastAPI dilaporkan terpisah pada `ai_backend`, sehingga `ai_backend.status: unavailable` tidak boleh dianggap AI sehat.

### GET `/api/v1/menu`

Data katalog dan stok publik. Endpoint ini hanya mengembalikan produk aktif, harga, status stok, warna, dan gambar. Tidak mengandung data pelanggan/penjualan.

### GET `/api/v1/metadata`

Mengambil metadata model yang sebenarnya dari FastAPI `/api/v1/metadata`, lalu menambahkan ringkasan lokal MySQL. Data metadata bukan stok real-time.

### POST `/api/v1/intent`

Request browser:
```json
{ "text": "Apakah stok roti cokelat tersedia?" }
```
PHP meneruskan request ke FastAPI `/api/v1/intent`. Model aktual adalah classifier intent LinearSVC dengan enam kelas:
`cek_ketersediaan`, `di_luar_konteks`, `keluhan`, `pemesanan`, `rekomendasi_produk`, `tanya_produk`.

Contoh response:
```json
{ "data": { "intent": "cek_ketersediaan", "confidence": 0.95 } }
```

### POST `/api/v1/sentiment`

Request:
```json
{ "text": "Pelayanannya ramah dan rotinya enak." }
```
PHP meneruskan teks ke FastAPI `/api/v1/sentiment`. Untuk kompatibilitas pemanggil lama, PHP juga menerima `{ "texts": ["teks 1", "teks 2"] }` hingga 50 teks dan memanggil FastAPI satu per satu.

Contoh response:
```json
{
  "data": {
    "sentiment": "positif",
    "confidence": 0.87,
    "note": "Model demo dilatih menggunakan teks sintetis; validasi ulasan nyata diperlukan."
  }
}
```
Model sentiment menggunakan data sintetis; hasilnya belum boleh dianggap evaluasi final terhadap review riil pelanggan.

### POST `/api/v1/chat`

Request browser hanya perlu mengirim pesan:
```json
{ "message": "Stok Cream Coffee hari ini masih ada?" }
```

PHP mengabaikan field `audience` dari browser. Audience ditentukan berdasarkan session:
- Pengunjung dan akun `customer` → `customer`.
- Akun `admin` terautentikasi → `owner`.

PHP kemudian membaca katalog/stok aktif dari MySQL, lalu mengirim request server-to-server:
```json
{
  "message": "Stok Cream Coffee hari ini masih ada?",
  "audience": "customer",
  "public_context": "Katalog publik dari MySQL...",
  "live_context": "Stok live dari MySQL saat request..."
}
```

FastAPI response:
```json
{
  "intent": "cek_ketersediaan",
  "confidence": 0.91,
  "answer": "Jawaban berdasarkan konteks...",
  "model": "gemini-3.5-flash-lite-flash"
}
```

PHP adapter mengubahnya ke format widget lama:
```json
{
  "data": {
    "reply": "Jawaban berdasarkan konteks...",
    "cards": [],
    "provider": "gemini-3.5-flash-lite-flash",
    "intent": { "intent": "cek_ketersediaan", "confidence": 0.91 }
  },
  "updated_at": "2026-12-17T20:00:00+07:00"
}
```

FastAPI ChatRequest belum menerima `history`, jadi riwayat yang disimpan oleh widget hanya untuk tampilan dan belum menjadi memori model. FastAPI ChatResponse belum mengembalikan kartu produk; `cards` saat ini berupa array kosong. UI kartu tetap dipertahankan.

`chatbot-api.php` adalah URL kompatibilitas yang memakai gateway FastAPI yang sama. Jika FastAPI gagal, tidak ada fallback diam-diam ke Gemini/rule-based PHP lama.

### POST `/api/v1/stock/forecast`

Request yang diteruskan:
```json
{ "produk": "Cokelat New" }
```
Model FastAPI hanya memprediksi saldo stok H+1 dari snapshot historis CSV. Ini bukan prediksi penjualan dan bukan stok aktual MySQL.

Dataset hanya mencakup:
- `Cokelat New`
- `Cream Coffee New`
- `Cream Pandan New`
- `Cream Vanilla New`
- `Keju New`
- `Original New`
- `Paperbag Satuan New`

Mapping database yang disetujui eksplisit:
- `Original` → `Original New`
- `Cokelat` → `Cokelat New`
- `Keju` → `Keju New`

Rasa lain tidak dipetakan karena tidak ada padanan yang tervalidasi. Request `horizon_days` selain 1 atau `planned_production` non-zero ditolak. Hasil respons FastAPI mencakup `tanggal_data_terakhir`, `tanggal_prediksi`, `stok_saat_ini`, `prediksi_stok_h1`, dan status demo. Perhatikan tanggal snapshot; jangan menampilkan hasil usang sebagai kondisi aktual.

## Error handling

| Kondisi upstream | HTTP gateway PHP |
|---|---:|
| API key FastAPI salah | 401 |
| Validasi FastAPI 400/422 | 400 |
| Produk forecast tidak ada | 404 |
| Rate limit upstream | 429 |
| FastAPI tidak tersedia / timeout jaringan | 503 |
| Gemini timeout/kuota/provider tidak tersedia (FastAPI) | 503 |
| Kesalahan internal FastAPI | 500 atau 503 sesuai status upstream |
| Respons JSON upstream tidak valid | 503 |

Pesan browser tidak berisi API key, stack trace, SQL detail, path server, atau isi log. Log diagnostik tidak menyimpan API key maupun isi pesan pengguna.

## Konfigurasi server

Salin root `.env.example` menjadi `.env`, kemudian isi:
```env
AI_API_URL=http://127.0.0.1:8000
AI_API_KEY=nilai-yang-sama-dengan-AI_API_KEY-di-server-FastAPI
AI_API_TIMEOUT_SECONDS=70
```
`AI_API_KEY` harus sama dengan key FastAPI; jangan gunakan `API_KEY` PHP sebagai gantinya.

Endpoint internal PHP menggunakan `API_KEY` pada `config/config.php`. Biarkan kosong apabila endpoint internal tersebut tidak digunakan; buat nilai acak sendiri bila perlu mengaktifkannya.

## Catatan deployment

`127.0.0.1` hanya benar jika PHP dan FastAPI berjalan di mesin/namespace jaringan yang sama. Untuk server berbeda, gunakan alamat yang dapat dijangkau backend PHP (private network atau HTTPS). Localhost bukan bukti serving online.
