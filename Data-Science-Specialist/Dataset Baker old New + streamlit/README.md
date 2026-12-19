# Dokumentasi Dataset Proyek Bakerold (Data Science)

Dokumen ini menjelaskan struktur, sumber data, kamus data (*data dictionary*), serta batasan penggunaan dataset yang telah dibersihkan untuk kebutuhan pemodelan AI (Gen AI) dan pengembangan aplikasi/dasbor (Full-Stack).

---

## 1. Ringkasan Sumber Data & Keterbatasan (Data Dummy)

### A. Dataset Tabular Stok Harian (`stok_harian_clean_wide.csv` & `stok_harian_clean_long.csv`)
* **Periode Data:** 1 Maret 2025 – 30 November 2026 (Total **640 hari** operasional, **4.480 baris** pada format *long*).
* **Komposisi Sumber Data:**
  * **Data Primer Asli UMKM (`1 Maret 2026 – 30 November 2026` | 275 hari):** Catatan rekap stok harian riil dari toko UMKM Bakerold.
  * **Data Sintetis / Dummy (`1 Maret 2025 – 28 Februari 2026` | 365 hari):** Data tambahan yang dibangkitkan berdasarkan parameter statistik (rata-rata, standar deviasi, dan batas minimum-maksimum) dari data primer UMKM untuk memenuhi kecukupan histori deret waktu (*time series*).
* **Keterbatasan Penggunaan:**
  * Pola pada 365 hari pertama bersifat fluktuasi statistik acak (*synthetic augmentation*), sehingga pola musiman alami dan lonjakan akhir pekan lebih dominan terlihat pada periode data primer (Maret–November 2026).
  * Untuk evaluasi model prediksi (*forecasting*), disarankan menggunakan **data primer pada periode akhir (tahun 2026)** sebagai data uji (*test set*) agar akurasi mencerminkan kondisi operasional nyata.

### B. Dataset Gambar Produk Roti (`dataset_roti_split/`)
* **Sumber Data:** Dokumentasi foto produk asli UMKM Bakerold yang telah diaudit kualitasnya dan dibagi ke dalam folder `train`, `val`, dan `test`.
* **Kelas Produk (6 Varian):** `Original`, `Cokelat`, `Keju`, `Cream Coffee`, `Cream Vanilla`, dan `Cream Pandan`.

---

## 2. Kamus Data (*Data Dictionary*)

### File 1: `stok_harian_clean_wide.csv` (Format *Wide* — 640 Baris)
Digunakan untuk analisis tren agregat, dasbor KPI harian, dan pemodelan *time series* multivariat.

| Nama Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `tanggal` | `date` (`YYYY-MM-DD`) | Tanggal pencatatan stok harian (`2025-03-01` s.d. `2026-11-30`). |
| `hari` | `string` | Nama hari dalam bahasa Indonesia (`Senin` – `Minggu`). |
| `nama_bulan` | `string` | Nama bulan dalam bahasa Indonesia (`Januari` – `Desember`). |
| `hari_ke` | `integer` | Indeks urutan hari dari hari pertama pencatatan (`1` s.d. `640`). |
| `Original New` | `integer` | Jumlah stok harian varian Roti Original (satuan: pcs). |
| `Cokelat New` | `integer` | Jumlah stok harian varian Roti Cokelat (satuan: pcs). |
| `Keju New` | `integer` | Jumlah stok harian varian Roti Keju (satuan: pcs). |
| `Cream Coffee New` | `integer` | Jumlah stok harian isian/produk Cream Coffee (satuan: pcs). |
| `Cream Vanilla New` | `integer` | Jumlah stok harian isian/produk Cream Vanilla (satuan: pcs). |
| `Cream Pandan New` | `integer` | Jumlah stok harian isian/produk Cream Pandan (satuan: pcs). |
| `Paperbag Satuan New` | `integer` | Jumlah stok harian kemasan Paperbag Satuan (satuan: pcs). |
| `total_qty` | `integer` | Total keseluruhan kuantitas seluruh item pada tanggal tersebut. |

### File 2: `stok_harian_clean_long.csv` (Format *Long* — 4.480 Baris)
Digunakan untuk visualisasi *grouping* per produk/kategori, *heatmap*, analisis volatilitas, dan filter aplikasi/dasbor.

| Nama Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `tanggal` | `date` (`YYYY-MM-DD`) | Tanggal pencatatan stok harian. |
| `hari` | `string` | Nama hari (`Senin` – `Minggu`). |
| `nama_bulan` | `string` | Nama bulan (`Januari` – `Desember`). |
| `hari_ke` | `integer` | Indeks urutan hari (`1` s.d. `640`). |
| `produk` | `string` | Nama item produk (7 item). |
| `kategori` | `string` | Kelompok kategori produk: `Roti`, `Cream`, atau `Packaging`. |
| `qty` | `integer` | Jumlah kuantitas stok produk pada hari tersebut. |
| `selisih_harian` | `float` | Selisih perubahan `qty` dibanding hari sebelumnya (`qty_t - qty_{t-1}`). |

---

## 3. Panduan Penggunaan untuk Anggota Tim
* **Tim Gen AI:** Dapat menggunakan `stok_harian_clean_long.csv` sebagai basis pengetahuan (*knowledge base* / RAG) untuk menjawab pertanyaan seputar status stok, tren produk, dan peringatan stok rendah (*ambang batas persentil ke-10 per produk*), serta folder `dataset_roti_split/` jika mengintegrasikan pengenalan gambar.
* **Tim Full-Stack:** Dapat membaca `stok_harian_clean_wide.csv` untuk grafik tren agregat dan `stok_harian_clean_long.csv` untuk tampilan filter produk/kategori di antarmuka web.