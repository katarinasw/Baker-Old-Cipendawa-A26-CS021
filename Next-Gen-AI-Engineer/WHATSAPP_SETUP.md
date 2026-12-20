# Setup WhatsApp Cloud API — Baker Old

Dokumen ini menyiapkan webhook WhatsApp pada FastAPI yang sama dengan Gemini/RAG. Telegram tetap tersedia sebagai adapter alternatif. Keduanya memakai backend AI yang sama.

## A. Yang perlu disiapkan
1. Akun Meta for Developers dan Meta Business Portfolio.
2. Meta App dengan use case/produk WhatsApp.
3. WhatsApp Business Account (WABA) dan test phone number yang disediakan Meta untuk uji awal.
4. Nomor penerima pengujian yang ditambahkan/diizinkan pada API Setup Meta.
5. `WA_PHONE_NUMBER_ID`, `WA_ACCESS_TOKEN`, dan `WA_APP_SECRET` dari konfigurasi Meta.
6. String rahasia buatan sendiri untuk `WA_VERIFY_TOKEN` (harus sama saat memasang webhook di Meta).
7. URL HTTPS publik untuk webhook. Meta tidak dapat menghubungi `localhost` secara langsung.

## B. Konfigurasi environment
Salin `.env.example` menjadi `.env`, lalu isi di server lokal/hosting:
- `WA_ACCESS_TOKEN`: access token dari Meta. Token sementara cocok untuk smoke test; gunakan system-user/permanent token sesuai panduan Meta untuk deployment.
- `WA_PHONE_NUMBER_ID`: ID nomor pengirim yang tampil pada WhatsApp API Setup.
- `WA_VERIFY_TOKEN`: string rahasia pilihan tim; masukkan nilai yang sama ke konfigurasi webhook Meta.
- `WA_APP_SECRET`: App Secret dari Meta App Settings > Basic; dipakai untuk verifikasi tanda tangan POST.
- `WA_GRAPH_API_VERSION`: versi Graph API yang didukung akun/aplikasi saat setup. Default notebook `v27.0`; ubah mengikuti versi yang tampil/tersedia pada dokumentasi Meta.
- `WA_PUBLIC_CONTEXT`: opsional, hanya katalog/FAQ yang boleh dilihat pelanggan dan sudah diverifikasi UMKM. Jangan isi histori stok internal.

Jangan pernah mengirim token atau App Secret melalui chat, commit `.env`, atau menaruh secret di frontend.

## C. Menjalankan lokal
1. Ekstrak artefak AI ke satu folder, pastikan file model, CSV, `chroma_db/`, `ai_api_app.py`, dan `.env` berada dalam folder yang sama.
2. Install `requirements_ai_api.txt` dengan versi kompatibel dengan model `.joblib`.
3. Jalankan `uvicorn ai_api_app:app --host 0.0.0.0 --port 8000`.
4. Untuk callback Meta saat pengembangan lokal, buat tunnel HTTPS ke port 8000 (contoh: `ngrok http 8000`). Gunakan URL HTTPS hasil tunnel.
5. Callback URL: `https://<public-host>/webhooks/whatsapp`.
6. Verify Token: nilai `WA_VERIFY_TOKEN` yang sama dengan `.env`.
7. Subscribe/aktifkan field webhook `messages` pada aplikasi WhatsApp di Meta.
8. Uji dari nomor penerima yang diizinkan Meta ke test number.

## D. Perilaku dan batasan saat ini
- Webhook GET menangani verifikasi Meta.
- Webhook POST memeriksa `X-Hub-Signature-256` memakai HMAC-SHA256 dan `WA_APP_SECRET`.
- Event status pesan diabaikan; hanya pesan masuk teks yang diproses. Media/voice belum diolah.
- Pesan di luar teks menerima jawaban bahwa bot saat ini mendukung teks.
- Webhook menggunakan backend AI yang sama, dengan `audience=customer`.
- Histori stok internal dari RAG tidak diberikan kepada pelanggan.
- Ketersediaan stok live hanya dapat dijawab setelah Full-stack memasok context stok terkini dari database. Tanpa context live, bot harus menyatakan tidak bisa memastikan stok saat ini.
- Pesan balasan ke pengguna yang memulai percakapan mengikuti jendela layanan WhatsApp. Pesan proaktif di luar jendela memerlukan template yang disetujui Meta.
- Deduplication message ID pada source ini bersifat in-memory untuk prototipe; deployment produksi sebaiknya memakai penyimpanan idempotensi persisten.

## E. Nomor test vs nomor UMKM
Mulai dari test number Meta dan nomor penerima yang sudah diverifikasi. Jangan menggunakan nomor pribadi anggota sebagai nomor bot produksi. Untuk nomor resmi Baker Old, minta persetujuan pemilik dan pastikan kelayakan nomor/akun bisnis sebelum migrasi atau aktivasi. Periksa opsi coexistence jika pemilik ingin memakai aplikasi WhatsApp Business dan platform API bersamaan.

## Referensi resmi
- Meta WhatsApp Business Platform: https://developers.facebook.com/documentation/business-messaging/whatsapp/overview
- Meta Webhooks: https://developers.facebook.com/docs/graph-api/webhooks/getting-started
- Gemini API: https://ai.google.dev/gemini-api/docs
