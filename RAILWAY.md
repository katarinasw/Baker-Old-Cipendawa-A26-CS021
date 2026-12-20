# Baker Old di Railway dan Vercel

Basis Git `1163a97690e5b2c27adfccb6d39c195074706cbf`. Jika menggunakan patch, jalankan `git apply --check bakerold.patch` lalu `git apply bakerold.patch` dari root repo. Commit hasilnya ke branch untuk ditinjau. Jangan arahkan deployment Vercel ke versi baru sebelum URL publik PHP disetel.

## Railway

Gunakan satu project dan environment yang sama. Buat dua service dari repo dengan root directory masing-masing. Railway dapat menggunakan Dockerfile di tiap root. Kosongkan override build dan start. Atur healthcheck keduanya ke `/api/v1/health`.

1. **ai** memakai root `/Next-Gen-AI-Engineer`. Set `PORT=8000` dan `AI_API_KEY` acak minimal 32 byte. Simpan sebagai secret Railway. Untuk chat generatif set `GEMINI_API_KEY` dan `GEMINI_MODEL` sesuai akses akun. Layanan model cukup memakai jaringan privat. Model CPU membaca artefak repo tepercaya. Histori owner memakai filter produk/tanggal CSV karena indeks Chroma tidak tersedia. Data sintetis hanya untuk demo.
2. **MySQL** memakai database tujuan yang dipilih. Hanya untuk database baru kosong, impor `AI-Full-Stack-Developer/backend/database/railway-init.sql` sekali. Ini memasukkan menu dan stok contoh tanpa akun admin. Periksa harga dan stok sebelum digunakan. Untuk DB lama periksa skema dan backup sebelum migrasi. Jangan impor ulang.
3. **php** memakai root `/AI-Full-Stack-Developer/backend`. Buat domain HTTPS publik melalui Networking. Gunakan referensi berikut bila nama service sama persis.

```dotenv
PORT=8080
CORS_ORIGIN=https://bakerold.vercel.app
AI_API_URL=http://${{ai.RAILWAY_PRIVATE_DOMAIN}}:8000
AI_API_KEY=${{ai.AI_API_KEY}}
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_NAME=${{MySQL.MYSQLDATABASE}}
DB_USER=${{MySQL.MYSQLUSER}}
DB_PASS=${{MySQL.MYSQLPASSWORD}}
```

Untuk rute internal PHP seperti prediksi stok, set secret API_KEY terpisah di php. Jangan taruh secret di Vite. File upload lokal hilang saat redeploy kecuali diberi penyimpanan persisten. Jika memakai volume, salin dulu gambar bawaan ke volume.

## Vercel bakerold

Root `AI-Full-Stack-Developer/frontend`. Ganti DOMAIN-PHP dengan domain publik tadi. Pada Production set `VITE_API_BASE=https://DOMAIN-PHP/api/v1` dan `VITE_SITE_URL=https://DOMAIN-PHP`. Hapus nilai privat lama VITE_API_URL dari scope yang diganti. Gunakan backend dan CORS yang sesuai untuk Preview. Redeploy setelah perubahan. Frontend Vite menampilkan menu dan fitur klasifikasi. Situs PHP lengkap ada di domain PHP.

## Verifikasi

- GET https://DOMAIN-PHP/api/v1/health harus menunjukkan status ok dan ai_backend.status ok. Health PHP sendiri bisa sukses saat AI mati.
- GET https://DOMAIN-PHP/api/v1/menu harus mengembalikan data MySQL.
- POST /api/v1/sentiment pada PHP dengan JSON `{"text":"roti enak"}` harus mengembalikan hasil model. Uji juga /api/v1/chat dengan JSON `{"message":"Apa saja pilihan rasa?"}` setelah Gemini dan MySQL aktif.
- Di browser cek Network untuk memastikan request ke domain publik PHP dan header CORS sesuai origin Vercel.
- Uji AI lokal dari folder AI dengan Python 3.12, `pip install -r requirements-railway.txt` lalu `python smoke.py`. Uji chat lokal hanya mencakup penolakan topik di luar cakupan.
