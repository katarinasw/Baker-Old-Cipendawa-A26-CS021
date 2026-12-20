# Front-end Menu dan Stok Live (terpisah dari backend PHP)

Aplikasi Vite + Axios + Bootstrap 5 yang menampilkan menu dan stok roti dengan memanggil REST API PHP
(`/api/v1/menu`) lewat jaringan. Front-end dan back-end berjalan di alamat berbeda dan hanya terhubung lewat API.

## Menjalankan
```bash
cd frontend
npm install
cp .env.example .env     # sesuaikan VITE_API_BASE dan VITE_SITE_URL
npm run dev              # buka http://localhost:5173
npm run build            # hasil di folder dist/ (bisa diunggah ke hosting statis)
```
Syarat: Node.js 18 atau lebih baru, dan aplikasi PHP sudah jalan (lihat [`../backend/README.md`](../backend/README.md)).
Di `backend/config/config.php` aplikasi PHP, atur `CORS_ORIGIN` ke alamat front-end (misal `http://localhost:5173`) atau biarkan `'*'`.

## Isi
| File | Fungsi |
|---|---|
| `src/api.js` | Instance Axios, pemanggilan `GET /menu`, dan pesan error yang jelas |
| `src/main.js` | Tampilan: kartu menu, filter stok, pencarian, detail (modal), muat ulang otomatis 30 detik |
| `src/style.css` | Tema warna di atas Bootstrap |
| `vite.config.js` | Konfigurasi Vite (module bundler) |
