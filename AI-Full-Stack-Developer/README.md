# Baker Old Cipendawa

Satu repositori berisi tiga bagian yang berdiri sendiri:

| Folder | Isi | Teknologi |
|---|---|---|
| `backend/` | Situs pelanggan, dasbor admin, REST API (`/api/v1`), database SQL, chatbot gateway | PHP + MySQL |
| `frontend/` | Halaman Menu dan Stok Live yang terpisah dari PHP | Vite + Axios + Bootstrap 5 |
| `streamlit/` | Dasbor analitik stok harian | Python + Streamlit |

Dokumentasi lengkap backend ada di [`backend/README.md`](backend/README.md), API di [`backend/docs/API.md`](backend/docs/API.md).

## Menjalankan (tiga terminal)

**1. Backend**
```bash
cd backend
cp config/config.example.php config/config.php   # lewati jika sudah ada, lalu isi DB dan API_KEY
cp .env.example .env                             # lewati jika sudah ada
php -S 127.0.0.1:8080 router.php
```
Impor `backend/database/schema.sql` ke MySQL terlebih dahulu. Jika memakai XAMPP, arahkan document root (atau folder di `htdocs`) ke folder `backend/`.

**2. Frontend**
```bash
cd frontend
npm install
cp .env.example .env        # VITE_API_BASE dan VITE_SITE_URL menunjuk ke backend
npm run dev                 # http://localhost:5173
```
Pastikan `CORS_ORIGIN` di `backend/config/config.php` berisi `http://localhost:5173`.

**3. Streamlit (opsional)**
```bash
cd streamlit
pip install -r requirements.txt
streamlit run app.py
```

## Catatan
- `backend/config/config.php` dan `backend/.env` berisi kredensial dan sudah masuk `.gitignore`; jangan di-commit.
- Frontend dan backend hanya terhubung lewat REST API, jadi keduanya bisa di-deploy di tempat berbeda.
