# Baker Old Cipendawa — Pencatatan Penjualan dan Stok Otomatis

Aplikasi web (PHP + MySQL) untuk toko roti Baker Old Cipendawa. Pelanggan memesan lewat website, pemilik toko
mencatat produksi dan penjualan (toko, GoFood, GrabFood, WhatsApp) di dasbor admin. Setiap penjualan otomatis
mengurangi stok roti dan stok bahan baku sesuai resep, dan stok kembali kalau pesanan dibatalkan.

Tim A26-CS021, Asah 2026. Bagian Full-stack: Mario Cristian Simatupang dan Ghina Dewi Cahyani.

## Kebutuhan
- PHP 8.1 atau lebih baru (ekstensi PDO MySQL, cURL, dan mbstring aktif; tersedia di XAMPP/Laragon)
- MySQL atau MariaDB

## Cara menjalankan (XAMPP / Laragon)
1. Salin folder proyek ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Nyalakan Apache dan MySQL.
3. Di phpMyAdmin, tab **Import**, jalankan **berurutan**:
   1. `database/schema.sql` (tabel dasar, data rasa contoh, akun admin awal)
   2. `database/migrate_minggu3.sql` (bahan baku, resep, produksi, pemakaian bahan, kolom sumber penjualan)
4. Salin `config/config.example.php` menjadi `config/config.php`, lalu sesuaikan user/password database, `BASE_URL`
   (nama folder, atau kosong kalau di root), `API_KEY` (opsional, lihat bagian REST API), dan `CORS_ORIGIN`.
5. Salin `.env.example` menjadi `.env` di folder utama; isi `AI_API_URL` dan `AI_API_KEY` sesuai server FastAPI.
6. Buka `http://localhost/<nama-folder>/`.

Akun admin awal ada di komentar `database/schema.sql`. **Ganti kata sandinya sebelum aplikasi dipakai online.**

## Fitur
**Pelanggan:** daftar/masuk, menu per rasa, keranjang, checkout (ambil/antar; transfer, QRIS, bayar di tempat), lacak pesanan di Riwayat.

**Admin** (`/admin/`):
| Menu | Fungsi |
|---|---|
| Ringkasan | Pesanan dan pendapatan hari ini, produksi hari ini, grafik 7 hari, roti dan bahan yang menipis |
| Pesanan Masuk | Cari, filter (status, sumber), ubah status, cetak. Batal = stok dikembalikan |
| Produksi | Catat roti yang dibuat per rasa; stok roti bertambah |
| Catat Penjualan | Penjualan toko/GoFood/GrabFood/WhatsApp; stok roti dan bahan berkurang otomatis |
| Rasa & Stok | Kelola rasa, harga, foto, stok |
| Bahan Baku | Stok bahan, batas minimal, tambah stok setelah belanja |
| Resep | Takaran bahan per roti untuk tiap rasa |
| Pelanggan, Laporan | Daftar pelanggan; laporan per tanggal dan unduh CSV |
| Panduan | Cara pakai untuk pemilik toko |

## Keandalan dan keamanan
- **Validasi data terpusat** di `includes/validator.php` (aturan per kolom seperti Joi: wajib, tipe, panjang, daftar nilai).
  Dipakai di pendaftaran, checkout, dan catat penjualan. Form lain memeriksa input langsung di filenya.
- **Penanganan kegagalan** di `includes/errors.php`: kalau database mati atau terjadi error tak terduga,
  pengguna melihat halaman pesan yang jelas (bukan layar error PHP); detail masuk ke `logs/error.log`.
- Transaksi database untuk proses yang mengubah banyak tabel (pesanan, pembatalan, produksi).
- Halaman admin dibatasi (`require_admin`), semua form POST dilindungi token CSRF, query memakai prepared statement.
- Tombol berubah menjadi "Memproses..." saat form dikirim; pesan hijau/merah menandai berhasil atau gagal.

## REST API untuk tim Data Science dan AI
`/api/v1/` menyediakan data operasional MySQL dan gateway ke FastAPI AI Baker Old. `GET health` dan `GET menu` bersifat publik; `GET metadata` dan `POST stock/forecast` memakai API Key PHP; `POST intent`, `sentiment`, dan `chat` publik dengan rate limit. Endpoint AI diteruskan ke model Python melalui server-side PHP client. Kontrak dan skema request/response: [`docs/API.md`](docs/API.md).

Koneksi PHP → FastAPI menggunakan `AI_API_URL` dan `AI_API_KEY` di root `.env` server. Kunci tersebut berbeda dari `API_KEY` pada `config/config.php` dan tidak pernah dikirim ke JavaScript.

## Front-end terpisah (folder `../frontend/`)
Halaman **Menu dan Stok Live** dibuat terpisah dari backend PHP: Vite (module bundler) + Axios + Bootstrap 5.
Ia berjalan di alamat sendiri dan hanya terhubung ke backend lewat panggilan jaringan ke `GET /api/v1/menu`.
Cara menjalankan dan isinya ada di [`../frontend/README.md`](../frontend/README.md).

## Chatbot BakerBot (widget Full-stack + FastAPI AI)
Gelembung chat tetap berada di `index.php` dan desain widget menggunakan `assets/js/chatbot.js`.
Alur integrasi sekarang:
1. Widget mengirim pesan ke PHP `/api/v1/chat`.
2. PHP menentukan `audience` berdasarkan session (`admin` terautentikasi menjadi `owner`; pengunjung/pelanggan menjadi `customer`).
3. PHP membaca katalog dan stok aktual dari MySQL pada saat request.
4. PHP memanggil FastAPI AI Baker Old melalui `X-API-Key` yang hanya disimpan server-side.
5. FastAPI memproses intent, RAG/ChromaDB sesuai audience, dan generation Gemini.
6. PHP mengadaptasi response FastAPI menjadi `data.reply` untuk widget. `cards` saat ini kosong karena response FastAPI belum menyediakan kartu produk.

FastAPI saat ini tidak menerima `history`; riwayat percakapan tetap disimpan widget untuk tampilan tetapi belum menjadi memori model. Jika FastAPI tidak tersedia, pengguna menerima pesan layanan sementara tidak tersedia; tidak ada fallback diam-diam ke AI PHP lama.

## Struktur folder
| Folder / file | Isi |
|---|---|
| `index.php, menu.php, rasa.php, cart.php, checkout.php, riwayat.php` | Halaman pelanggan |
| `login.php, register.php, logout.php` | Akun |
| `admin/` | Dasbor admin |
| `api/v1/` | REST API |
| `../frontend/` | Front-end terpisah (Vite + Axios + Bootstrap), berada di luar folder `backend/` |
| `includes/ai_api_client.php` | HTTP client server-side PHP → FastAPI dengan X-API-Key dan timeout |
| `includes/ai_chat_gateway.php` | Penentuan audience dari session, konteks MySQL, dan adapter response chat |
| `includes/ai_service.php` | Mesin AI PHP lama; tidak lagi menjadi jalur utama endpoint AI setelah integrasi |
| `chatbot-api.php` | Endpoint kompatibilitas chatbot yang memakai gateway FastAPI yang sama |
| `includes/bakerbot.php` | Mesin pemahaman bahasa PHP lama; dipertahankan tetapi bukan pemroses chatbot utama |
| `includes/` | Koneksi database, fungsi bersama, validator, penanganan error, keamanan |
| `partials/` | Header dan footer yang dipakai ulang |
| `assets/` | CSS, JavaScript, foto tim |
| `uploads/` | Foto roti |
| `database/` | `schema.sql`, `migrate_minggu3.sql` |
| `docs/API.md` | Kontrak REST API PHP dan FastAPI |
| `docs/API_CONTRACT_AI_DRAFT.md` | Draft kontrak endpoint FastAPI dari tim AI; perlu persetujuan final tim terkait |
| `docs/AI_INTEGRATION.md` | Panduan konfigurasi dan integrasi PHP–FastAPI |
| `docs/DESAIN.md` | Keputusan desain antarmuka dan hasil uji tampilan HP |

## Mengelola kode dengan Git dan GitHub
```bash
cd baker-old-cipendawa
git init
git add .
git commit -m "Versi awal aplikasi Baker Old Cipendawa"
git branch -M main
git remote add origin https://github.com/<akun>/<repo>.git
git push -u origin main
```
`config/config.php` sengaja ada di `.gitignore` supaya password database dan API key tidak ikut terunggah.
Teman satu tim memakai `config/config.example.php` sebagai contoh.

## Deploy online (hosting PHP + MySQL gratis)
1. Daftar layanan hosting PHP + MySQL (paket gratis), buat database lewat panel hosting.
2. Import `database/schema.sql` lalu `database/migrate_minggu3.sql` lewat phpMyAdmin hosting. Hapus baris
   `CREATE DATABASE` dan `USE` di bagian atas `schema.sql` kalau hosting tidak mengizinkannya.
3. Unggah semua file lewat File Manager atau FTP ke folder `htdocs` / `public_html`.
4. Buat `config/config.php` di hosting: isi host, nama database, user, password dari panel, `BASE_URL` sesuai folder,
   dan `API_KEY`.
5. Ganti kata sandi admin, lalu uji dari HP dan laptop. Tulis tautan aplikasinya di Project Brief.

## Catatan
- Harga, stok, dan resep di SQL hanya data contoh; ubah lewat dasbor admin.
- Pembayaran belum terhubung ke payment gateway: status pembayaran diubah admin secara manual.
- Stok bahan baku boleh minus; itu tanda stok bahan belum diperbarui setelah belanja.


## Integrasi FastAPI AI Baker Old
1. Jalankan MySQL dan website PHP.
2. Salin `.env.example` menjadi `.env` di root proyek PHP, lalu isi `AI_API_URL=http://127.0.0.1:8000` untuk lokal dan `AI_API_KEY` yang sama dengan `.env` FastAPI.
3. Pastikan FastAPI memiliki model, CSV historis, ChromaDB, `GEMINI_API_KEY`, dan dependency yang diperlukan. Jalankan dari folder AI:
   `python -m uvicorn ai_api_app:app --host 127.0.0.1 --port 8000`
4. Jalankan PHP di port berbeda, misalnya:
   `php -S 127.0.0.1:8080 router.php`
5. Buka website melalui port PHP, misalnya `http://127.0.0.1:8080/`, bukan port FastAPI.
6. Uji `/api/v1/health` dan percakapan melalui widget.

**Penting:** `127.0.0.1` hanya cocok jika PHP dan FastAPI berada pada mesin/namespace jaringan yang sama. Untuk deployment, ganti `AI_API_URL` ke alamat FastAPI yang dapat dijangkau server PHP. Pengujian lokal belum memenuhi syarat serving online Asah.

Panduan lengkap: [`docs/AI_INTEGRATION.md`](docs/AI_INTEGRATION.md).
