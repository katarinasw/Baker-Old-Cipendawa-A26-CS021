# Baker Old — AI Inventory Stock Forecasting & Assistant

## 1. Ringkasan dan masalah bisnis
Baker Old Cipendawa mencatat stok produk jadi, bahan isian, dan kemasan. Prototipe AI ini mengeksplorasi prediksi saldo stok hari berikutnya (H+1) per item, klasifikasi maksud pertanyaan pelanggan, klasifikasi sentimen demo, dan asisten berbasis Gemini + RAG. Tujuan bisnisnya adalah membantu pemilik memantau item yang berpotensi menipis. Sistem ini belum menggantikan pencatatan operasional atau menjadi purchase-order otomatis.

## 2. Konfirmasi taksonomi inventaris
Berdasarkan konfirmasi pemilik melalui tim:
- **Roti jadi:** Original New, Cokelat New, Keju New.
- **Bahan isian:** Cream Coffee New, Cream Vanilla New, Cream Pandan New. Cream adalah isian roti, bukan varian roti jadi.
- **Packaging:** Paperbag Satuan New.
- Pisang, Box M, dan Box L tidak ada di CSV DS saat ini sehingga tidak dimodelkan.
Kolom sumber `kategori` tetap dipertahankan. Notebook menambah pemetaan `kategori_persediaan` untuk penjelasan operasional: Roti -> Roti Jadi; Cream -> Bahan Isian; Packaging -> Packaging.

## 3. Dataset dan sumber
- Dataset utama: `stok_harian_clean_long.csv`, disediakan tim Data Science.
- Dataset validasi/agregat: `stok_harian_clean_wide.csv`, disediakan tim Data Science.
- Periode yang tersedia: 2025-03-01 sampai 2026-11-30.
- Jumlah observasi: 4,480 baris long, 640 tanggal wide, 7 item.
- Label `sumber_data`: {'Dummy_Sintetis': 2555, 'Primer_UMKM': 1925}.
- Data sintetis: label `Dummy_Sintetis` (365 hari) harus diperlakukan sebagai data buatan.
- Label `Primer_UMKM`: dipertahankan sesuai penandaan yang diberikan tim DS; rentang label ini dalam file: 2026-03-01 sampai 2026-11-30. Tim perlu menyimpan catatan sumber asli dan memverifikasi definisi data sebelum menyebutnya data primer terverifikasi.
- Tidak ada nama, nomor telepon, alamat, atau data pribadi pelanggan yang digunakan.
- Kedua CSV merupakan representasi data yang sama; jangan menggabungkan long dan wide sebagai dua sampel training karena akan menggandakan observasi.

## 4. Makna target dan keterbatasan data
Kolom `qty` adalah **saldo stok harian**, bukan jumlah penjualan, jumlah produksi, barang masuk, barang rusak, atau demand pelanggan. Target model adalah saldo stok H+1, bukan prediksi penjualan/permintaan.
CSV tidak memiliki stok nol, dan tidak menyediakan riwayat pergerakan yang lengkap, lead time pemasok, maupun minimum stock resmi. Karena itu:
- Forecast tidak dapat mengidentifikasi secara andal pola stockout.
- Alert restock menggunakan kuantil historis P10/P75 hanya sebagai simulasi.
- `qty_tambah_demo` bukan purchase order atau keputusan pembelian resmi.
- Forecast dihasilkan satu hari setelah tanggal terakhir CSV. Upload data yang lebih baru sebelum memakai forecast untuk keputusan terkini.
- Hasil prediksi adalah prototipe eksperimen, bukan sistem operasional.

## 5. Preprocessing dan feature engineering
- Validasi struktur wajib, tipe tanggal/numerik, nilai negatif, duplikat tanggal-item, dan konsistensi long-wide.
- Audit nilai kosong dan jumlah observasi per item/sumber.

### Audit keseimbangan jumlah data antarkelas dari tim Data Science
Kelas pada audit ini didefinisikan sebagai **produk/SKU** pada CSV stok. Jumlah data dan cakupan tanggal setiap produk diperiksa terhadap seluruh rentang tanggal dataset.

Status audit: **SEIMBANG**. Jumlah tanggal yang diharapkan per produk: 640.

| Kelas produk/SKU | Jumlah data | Jumlah tanggal | Coverage |
|---|---:|---:|---:|
| Cokelat New | 640 | 640 | 100.00% |
| Cream Coffee New | 640 | 640 | 100.00% |
| Cream Pandan New | 640 | 640 | 100.00% |
| Cream Vanilla New | 640 | 640 | 100.00% |
| Keju New | 640 | 640 | 100.00% |
| Original New | 640 | 640 | 100.00% |
| Paperbag Satuan New | 640 | 640 | 100.00% |

Penanganan: Seluruh kelas produk memiliki jumlah data dan cakupan tanggal yang sama. Karena tidak ditemukan ketidakseimbangan, oversampling/undersampling tidak diperlukan.

Bukti audit disimpan pada `audit_keseimbangan_produk.csv` dan pasangan tanggal-produk yang belum ditemukan (bila ada) pada `audit_tanggal_produk_belum_lengkap.csv`. Audit produk/SKU ini adalah pemeriksaan pemerataan kelompok data inventaris; target model stok tetap berupa angka `qty` dan merupakan tugas regresi, bukan klasifikasi. Karena itu SMOTE atau duplikasi acak tidak diterapkan pada deret waktu stok. Jika kelak ditemukan catatan kurang, validasi dan pulihkan hanya data asli dari sumber DS/UMKM sebelum modeling.
- Fitur lag 1, 2, 7, 14 hari.
- Rolling mean/std 7 dan 14 hari menggunakan histori sebelum tanggal target.
- Fitur kalender: hari, minggu, bulan, akhir pekan, sin/cos day-of-year, tren.
- `sumber_data` dan `selisih_harian` tidak digunakan sebagai fitur model untuk menghindari shortcut/provenance dan kebocoran target.
- Train/test split kronologis pada tanggal utuh (80:20). Seluruh item pada tanggal yang sama tetap berada pada partisi yang sama.
- Tuning menggunakan TimeSeriesSplit yang dibangun dari tanggal unik.

## 6. Forecasting: model dan perbandingan
Kandidat model utama yang dibandingkan:
1. Random Forest Regressor.
2. XGBoost Regressor.
Baseline pembanding: prediksi stok besok = stok hari terakhir (`qty_lag_1`).

Metrik regresi:
- MAE (pcs): rata-rata kesalahan absolut.
- RMSE (pcs): memberi penalti lebih besar pada kesalahan besar.
- WAPE (%): jumlah kesalahan absolut dibagi total nilai aktual absolut.
- R²: proporsi variasi target yang dijelaskan model.

                model  MAE_pcs  RMSE_pcs  WAPE_pct    R2
       Baseline lag-1    6.552    12.539     2.697 0.998
        XGBoost tuned   18.188    29.902     7.486 0.991
      XGBoost default   18.458    30.872     7.597 0.990
  Random Forest tuned   19.268    34.336     7.930 0.988
Random Forest default   20.708    37.637     8.523 0.986

Kandidat ML terbaik berdasarkan MAE cross-validation: **XGBoost tuned**.
MAE test kandidat ML: 18.188 pcs.
MAE test baseline: 6.552 pcs.
WAPE bukan accuracy klasifikasi; jangan menyebut 100%-WAPE sebagai accuracy model. Jika baseline lebih baik, hasil itu harus ditulis apa adanya. Tabel per item tersedia di `stock_model_metrics_by_product.csv`.

## 7. Intent classification
Model pendukung intent menggunakan word/character TF-IDF dan calibrated LinearSVC. Intent yang didukung:
- `tanya_produk`
- `cek_ketersediaan`
- `rekomendasi_produk`
- `pemesanan`
- `keluhan`
- `di_luar_konteks`

Dataset intent memiliki 600 contoh training dan 60 contoh holdout sintetis.
Holdout accuracy: 0.950; macro-F1: 0.950.
Angka tersebut hanya hasil pada holdout sintetis yang terpisah, bukan akurasi percakapan nyata. Validasi dengan pertanyaan pelanggan berlabel diperlukan.

**Integrasi classifier intent ke aplikasi AI:** artefak `intent_classifier.joblib` disimpan dari proses training dan dimuat oleh FastAPI sebagai `INTENT_MODEL`. Fungsi `predict_intent()` menggunakan model tersebut untuk memprediksi salah satu dari enam intent beserta confidence. Prediksi tersedia melalui endpoint `POST /api/v1/intent`; endpoint `POST /api/v1/chat` juga memanggil `predict_intent()` untuk menentukan alur percakapan (misalnya konteks publik/stok live, histori RAG untuk owner, atau penolakan pertanyaan di luar konteks). Dengan demikian, classifier intent bukan hanya eksperimen notebook, tetapi sudah diintegrasikan ke source FastAPI sebagai komponen routing chatbot.

**Pembedaan model dan klarifikasi mentor:** classifier intent menggunakan calibrated LinearSVC sebagai model klasifikasi NLP yang terpisah. Random Forest Regressor dan XGBoost Regressor pada Main Quest tetap memprediksi angka saldo stok H+1; keduanya tidak digunakan untuk mengklasifikasikan teks karena jenis targetnya berbeda. Implementasi ini menggabungkan model forecasting stok dengan classifier intent enam kelas yang terintegrasi pada FastAPI. Berdasarkan klarifikasi kepada mentor Asah pada 14 Desember 2026, mentor menyatakan bahwa implementasi yang dijelaskan tersebut sudah masuk sebagai implementasi Main Quest sebagaimana dipaparkan. Dengan demikian, penggunaan classifier intent terpisah telah diklarifikasi kepada mentor; model regresi forecasting tidak diklaim berubah menjadi classifier.

## 8. Sentiment classification
Model tambahan Logistic Regression (word + char TF-IDF) membedakan `positif` dan `negatif`.
Dataset training: 200 ulasan sintetis; holdout: 30 ulasan sintetis.
Holdout accuracy: 0.867; macro-F1: 0.866.
Dataset bukan ulasan pelanggan asli; hasil tidak boleh dianggap sebagai performa pada data pelanggan nyata.

## 9. Guardrail dan prompt
- Prompt system membatasi ruang lingkup pada Baker Old dan melarang fabrikasi harga, bahan, jam buka, alergen, serta jumlah stok.
- Few-shot memberi contoh perbedaan histori stok dan stok live, serta taksonomi cream sebagai bahan isian.
- Guardrail menguji 10 pertanyaan di luar konteks; hasil ditolak: 10/10.
- Uji 10 contoh tersebut adalah pemeriksaan skenario dasar, bukan jaminan penolakan semua prompt injection atau parafrasa.
- Hasil tersimpan pada `uji_10_pertanyaan_luar_konteks.csv`.

## 10. RAG dan Gemini
- Embedding: `sentence-transformers/all-MiniLM-L6-v2`.
- Vector database: ChromaDB.
- Generation: Gemini API melalui SDK resmi `google-genai`.
- Model default: `gemini-3.5-flash-lite` (dapat diubah melalui environment `GEMINI_MODEL`).
- Interactions API dipanggil dengan `store=False`.
- Status uji generation pada runtime notebook: `SUCCESS` (detail di `gemini_generation_test.json`).
- RAG memuat 4.480 catatan stok historis dari CSV long.
- Retrieval mengutamakan exact metadata `produk` + `tanggal` jika keduanya disebutkan dalam pertanyaan; nama dasar seperti `Cream Coffee` dipetakan ke nama dataset `Cream Coffee New`.
- Jika hanya produk atau tanggal yang disebut, pencarian semantik dibatasi dengan metadata yang terdeteksi. Jika produk dan tanggal lengkap tetapi kombinasinya tidak ditemukan, sistem mengembalikan hasil kosong dan tidak mengambil catatan item/tanggal lain.
- Uji end-to-end menggunakan pertanyaan `Stok historis Cream Coffee tanggal 18 April 2026 berapa?`. Produk terdeteksi: `Cream Coffee New`; tanggal terdeteksi: `2026-04-18`; exact retrieval: `True`; saldo dataset: `46` pcs; status uji: `SUCCESS`.
- Status `SUCCESS` hanya diberikan jika exact retrieval cocok dan jawaban Gemini memuat saldo historis yang diharapkan. Lihat `gemini_generation_test.json` untuk detail.
- RAG hanya untuk histori yang boleh diakses pemilik/pengguna internal.
- Stok pelanggan live harus dikirim oleh backend dari database operasional, tidak diambil dari CSV/ChromaDB.
- Gemini API key tidak boleh disimpan di notebook, README, Git, atau frontend. Set sebagai Colab Secret/server environment variable.

## 11. REST API dan kontrak Full-stack
Source: `ai_api_app.py`.
Endpoint:
- `GET /api/v1/health`
- `GET /api/v1/metadata`
- `POST /api/v1/stock/forecast`
- `POST /api/v1/intent`
- `POST /api/v1/sentiment`
- `POST /api/v1/chat`

Endpoint selain health memerlukan `X-API-Key`. PHP backend menyimpan API key dan melakukan server-to-server call. Jangan menaruh secret di JavaScript/frontend. Role `owner` ditentukan backend setelah autentikasi pengguna; jangan mempercayai role yang dikirim browser.
Swagger/OpenAPI tersedia pada `/docs` setelah FastAPI benar-benar dijalankan. Draft kontrak tersedia di `API_CONTRACT_DRAFT.md` dan perlu disetujui tim Full-stack.

## 12. Kanal tambahan: Telegram dan WhatsApp
- `telegram_bot.py` adalah adapter Telegram opsional yang menggunakan backend AI yang sama. Isi `TELEGRAM_BOT_TOKEN`, `AI_API_URL`, `AI_API_KEY`, dan whitelist `TELEGRAM_ALLOWED_OWNER_IDS` di environment server. Bot belum live sampai backend online dan token diset.
- WhatsApp Cloud API memakai webhook FastAPI di `/webhooks/whatsapp`; isi `WA_ACCESS_TOKEN`, `WA_PHONE_NUMBER_ID`, `WA_VERIFY_TOKEN`, `WA_APP_SECRET`, dan `WA_GRAPH_API_VERSION` di environment server.
- Kedua kanal bersifat pilihan tambahan; checklist Asah hanya meminta Telegram atau WhatsApp. Notebook menyiapkan keduanya, tetapi aktivasi salah satu saja sudah cukup untuk butir kanal.
- WhatsApp perlu HTTPS publik, Meta App/WABA, test number untuk pengembangan, dan subscription webhook `messages`. Nomor UMKM hanya diaktifkan setelah persetujuan pemilik.
- Pesan masuk WhatsApp saat ini mendukung teks. Histori internal tidak pernah diberikan kepada pelanggan; stok live perlu context database dari Full-stack.
- Detail langkah setup ada di `WHATSAPP_SETUP.md`. Token dan App Secret tidak boleh dimasukkan ke README atau Git.

## 13. Instalasi dan sumber library/API
- Gemini API / Google AI Studio: https://aistudio.google.com/api-keys
- Google Gen AI Python SDK: https://googleapis.github.io/python-genai/
- Gemini API docs: https://ai.google.dev/gemini-api/docs
- Sentence Transformers embedding: https://huggingface.co/sentence-transformers/all-MiniLM-L6-v2
- ChromaDB: https://docs.trychroma.com/
- scikit-learn: https://scikit-learn.org/
- XGBoost: https://xgboost.readthedocs.io/
- FastAPI: https://fastapi.tiangolo.com/
- python-telegram-bot: https://docs.python-telegram-bot.org/
- Dataset: CSV dari tim Data Science Team Uyeuyeee; label sintetis/primer dipertahankan sesuai sumber. Tidak menggunakan data pelanggan pribadi.

## 14. Keterbatasan dan pekerjaan lanjutan
- Model ML belum boleh diklaim lebih baik dari baseline jika metrik test menunjukkan sebaliknya.
- Data penjualan, produksi, barang masuk, barang rusak, lead time dan reorder point resmi belum tersedia.
- Ambang stok dan target restock harus dikonfirmasi dengan pemilik.
- Item Pisang, Box M, Box L tidak terdapat dalam CSV; tidak dibuatkan prediksi.
- Intent/sentiment masih berbasis data sintetis; perlu validasi eksternal yang sah.
- API generation, serving, Telegram, WhatsApp, deployment, dan integrasi PHP harus diuji di lingkungan server dengan secret valid.
- Versi runtime Python, NumPy, pandas, scikit-learn, XGBoost, joblib, ChromaDB, dan Sentence Transformers dicatat di model_runtime_versions.json. Versi dependency serving dipatok di requirements_ai_api.txt. Versi scikit-learn saat serving harus sesuai dengan versi saat training agar artefak joblib kompatibel.

## 15. Bukti checklist Asah
Status harus diperbarui setelah pengujian nyata:
- Main Quest: preprocessing, dua model pembanding, README, Gemini generation, dan REST API.
- Audit keseimbangan jumlah data antarkelas produk/SKU dari dataset DS: **SEIMBANG**; bukti tabel dan metode penanganan tercantum pada Bagian 5.
- Side Quest: tuning, test set, sentiment, RAG, classifier intent enam kelas yang terintegrasi pada FastAPI `/api/v1/chat`, prompt, 10 out-of-context tests, error handling, Telegram/WhatsApp, dan Swagger.
- Klarifikasi checklist intent: LinearSVC merupakan classifier NLP enam kelas yang terintegrasi ke FastAPI `/api/v1/chat`, sedangkan Random Forest/XGBoost tetap menjadi model regresi forecasting stok. Berdasarkan jawaban mentor Asah pada 14 Desember 2026, implementasi yang dijelaskan tersebut telah dikonfirmasi sebagai implementasi yang sesuai dengan penjelasan Main Quest.
- Deployment online dan integrasi ke website tidak dianggap selesai hanya karena notebook berjalan di Colab.

## 16. Penyimpanan model XGBoost untuk serving lintas platform

Artefak pipeline XGBoost lama dalam format Joblib tetap dipertahankan sebagai bukti eksperimen dan fallback.

Untuk serving FastAPI lintas platform, notebook juga mengekspor:
- `best_stock_forecast.ubj`: Booster XGBoost untuk model serving yang telah di-fit pada seluruh histori.
- `best_stock_forecast_preprocessor.joblib`: preprocessor untuk Booster serving tersebut.
- `xgboost_tuned.ubj`: Booster XGBoost tuned pada train split.
- `xgboost_tuned_preprocessor.joblib`: preprocessor untuk model tuned.

Ekspor berasal dari model yang sudah dilatih, tanpa mengulang training. Notebook membandingkan prediksi artefak portable dengan prediksi Pipeline asli sebelum menyatakan ekspor berhasil.

FastAPI memprioritaskan pasangan `best_stock_forecast.ubj` dan `best_stock_forecast_preprocessor.joblib`. Jika keduanya tidak tersedia, source menyediakan fallback ke `best_stock_forecast.joblib`.

Booster menggunakan format native UBJSON. Preprocessor tetap disimpan dengan Joblib dan memerlukan versi scikit-learn yang sesuai dengan runtime training.
