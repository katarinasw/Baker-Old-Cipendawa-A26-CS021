# Menjalankan Baker Old AI API

1. Extract seluruh isi folder artefak ke satu direktori server.
2. Gunakan Python sesuai `model_runtime_versions.json` dan install `requirements_ai_api.txt`. Versi scikit-learn harus cocok dengan versi ketika model `.joblib` disimpan.
3. Salin `.env.example` menjadi `.env`, lalu isi `AI_API_KEY` dan `GEMINI_API_KEY` di server. Jangan commit `.env`.
4. Jalankan:
   `uvicorn ai_api_app:app --host 0.0.0.0 --port 8000`
5. Coba health: `GET /api/v1/health`.
6. Swagger: `http://localhost:8000/docs`.
7. PHP backend mengakses API AI secara server-to-server dengan `X-API-Key`.
8. Jangan letakkan API key AI di browser/front-end. Backend PHP menentukan role setelah autentikasi.
9. Sebelum publik, gunakan HTTPS, secret manager/environment variables, rate limiting, logging aman, dan batasi akses endpoint data internal.

Server belum dianggap ter-deploy hanya karena berhasil dijalankan pada localhost.
