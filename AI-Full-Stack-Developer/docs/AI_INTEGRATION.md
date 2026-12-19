# Integrasi AI Baker Old — PHP Full-stack ↔ FastAPI

Dokumen ini melengkapi README proyek. Integrasi mempertahankan website PHP/MySQL dan widget BakerBot; FastAPI AI Baker Old menjadi backend pemrosesan intent, RAG, generation, sentiment, dan forecasting yang tersedia.

## Arsitektur

```text
Browser / Widget BakerBot
        |
        v
PHP REST API / Chat Gateway
        |  - memeriksa session
        |  - memetakan admin -> owner, selain itu customer
        |  - membaca katalog dan stok live dari MySQL
        |  - menyimpan X-API-Key di server
        v
FastAPI AI Baker Old
        |  - intent classifier
        |  - RAG / ChromaDB untuk histori sesuai audience
        |  - Gemini generation
        v
PHP adapter -> response widget
```

## File integrasi

- `includes/ai_api_client.php`: HTTP client cURL untuk request server-side ke FastAPI, header `X-API-Key`, JSON validation, timeout, dan error mapping.
- `includes/ai_chat_gateway.php`: audience dari session, public/live context MySQL, pemanggilan `/api/v1/chat`, dan response adapter.
- `api/v1/index.php`: meneruskan health, metadata, forecasting, intent, sentiment, dan chat ke FastAPI pada endpoint terkait; endpoint data operasional MySQL tetap berjalan.
- `chatbot-api.php`: URL kompatibilitas yang menggunakan chat gateway FastAPI yang sama.
- `assets/js/chatbot.js`: tampilan widget tetap; jalur utama dan kompatibilitas mengarah ke gateway PHP yang sama.

## Konfigurasi lokal

1. Salin `.env.example` menjadi `.env` di root proyek PHP.
2. Isi `AI_API_URL=http://127.0.0.1:8000`.
3. Isi `AI_API_KEY` dengan nilai yang sama seperti `AI_API_KEY` pada `.env` proyek FastAPI. Jangan menyalin key ke browser, JavaScript, README, Git, atau log.
4. Pastikan `AI_API_TIMEOUT_SECONDS=70` atau nilai yang sesuai.
5. Salin `config/config.example.php` menjadi `config/config.php`; isi pengaturan MySQL dan `BASE_URL`. Isi `API_KEY` PHP secara terpisah jika endpoint internal PHP seperti metadata/forecast perlu diaktifkan.
6. Pastikan PHP mengaktifkan ekstensi `curl`, `pdo_mysql`, dan `mbstring`.

FastAPI:
```powershell
python -m uvicorn ai_api_app:app --host 127.0.0.1 --port 8000
```

PHP built-in server (port terpisah):
```powershell
php -S 127.0.0.1:8080 router.php
```
Buka website dari port PHP (`http://127.0.0.1:8080/`). Jangan jalankan PHP dan FastAPI pada port sama.

## Role dan data

PHP tidak membaca `audience` dari request browser. Backend memetakan:
- pengunjung anonim → `customer`
- pengguna `customer` → `customer`
- pengguna login dengan role `admin` → `owner`

Setiap request chat mengambil `flavors` aktif dari MySQL menggunakan query SQL server-side. `public_context` berisi menu, deskripsi, harga, bahan, dan alergen. `live_context` berisi stok saat request dilakukan. Stok MySQL adalah sumber kebenaran untuk stok sekarang.

FastAPI saat ini menggunakan ChromaDB untuk histori. Gateway memasukkan ringkasan live stok ke konteks owner juga karena handler owner FastAPI menggunakan `public_context` dan RAG historisnya sendiri. Customer tidak diberi histori internal.

## Batasan model yang harus dijaga

- Forecasting FastAPI adalah prediksi saldo stok H+1 dari snapshot historis CSV, bukan prediksi penjualan dan bukan stok live.
- Forecasting hanya mendukung nama produk yang terdapat pada dataset. Mapping eksplisit FS saat ini hanya `Original`, `Cokelat`, dan `Keju`.
- Tidak ada padanan tervalidasi untuk semua varian FS; produk tak dikenal ditolak, bukan ditebak.
- `horizon_days` selain 1 dan `planned_production` non-zero ditolak.
- Intent memiliki enam label model AI: `cek_ketersediaan`, `di_luar_konteks`, `keluhan`, `pemesanan`, `rekomendasi_produk`, `tanya_produk`.
- Model sentiment menggunakan data sintetis; perlu validasi dengan review nyata sebelum dipakai sebagai pengukuran bisnis.
- FastAPI ChatRequest saat ini tidak menerima `history`; riwayat widget belum menjadi memori percakapan model. ChatResponse juga tidak menyediakan kartu rekomendasi; `cards` dikembalikan kosong.

## Error handling dan fallback

PHP tidak menampilkan detail internal FastAPI. API key salah, validasi, rate limit, koneksi putus, timeout, JSON invalid, dan HTTP 5xx dipetakan menjadi respons PHP yang aman. Jika FastAPI mati, kedua URL chatbot (`/api/v1/chat` dan `chatbot-api.php`) tetap melalui gateway yang sama dan menampilkan pesan layanan tidak tersedia. Tidak ada fallback diam-diam ke Gemini PHP atau rule-based PHP lama.

## Uji lokal setelah konfigurasi

1. Jalankan MySQL dan import SQL sesuai README.
2. Jalankan FastAPI dan pastikan `GET http://127.0.0.1:8000/api/v1/health` merespons.
3. Jalankan PHP pada port 8080.
4. Buka `http://127.0.0.1:8080/api/v1/health`; pastikan field `ai_backend` menunjukkan status FastAPI.
5. Login sebagai customer dan uji pertanyaan katalog/stok live dari widget.
6. Login sebagai admin dan uji pertanyaan histori yang sesuai data RAG.
7. Uji ketika FastAPI dihentikan; widget harus menampilkan pesan layanan sementara tidak tersedia, bukan fallback ke mesin PHP lama.
8. Uji `POST /api/v1/intent`, `POST /api/v1/sentiment`, dan `POST /api/v1/stock/forecast` sesuai dokumentasi API.

## Batas lokal dan online

`127.0.0.1` hanya dapat dipakai ketika PHP dan FastAPI berjalan pada mesin atau namespace jaringan yang sama. Pada deployment berbeda, atur `AI_API_URL` ke hostname/private network yang dapat dijangkau server PHP; gunakan HTTPS bila melewati jaringan publik. Pastikan model, dataset, ChromaDB, Python dependencies, dan environment tersedia di server AI.

Pengujian lokal belum membuktikan serving online. Main Quest serving online baru dapat dicentang setelah website/backend yang berjalan pada lingkungan target berhasil mengakses FastAPI yang telah di-deploy melalui jaringan dengan autentikasi server-to-server.
