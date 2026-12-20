# Keputusan Desain Antarmuka — Baker Old Cipendawa

Dokumen ini menjelaskan alasan di balik tampilan aplikasi. Semua poin di bawah bisa dicek di
`assets/css/style.css` dan `partials/`.

## Pengguna dan konteks
- **Pelanggan** memesan dari HP, jadi halaman dirancang mulai dari layar kecil, lalu melebar di layar besar.
- **Pemilik toko** memakai dasbor admin sambil bekerja, sering dari HP atau laptop di dapur. Karena itu aksi utama
  (produksi, catat penjualan) dibuat singkat dan tombolnya besar.

## Keputusan desain
| Keputusan | Alasan |
|---|---|
| Warna hangat: latar krem `#FBF6EE`, teks cokelat tua `#2B1D14`, aksen cokelat bata `#9A4318` | Mengikuti suasana roti dan toko, bukan warna biru bawaan template umum. Kontras teks ke latar tinggi supaya mudah dibaca. |
| Huruf judul Fraunces (serif), isi DM Sans | Judul terasa seperti toko roti, isi tetap jelas dibaca di layar kecil. |
| Tombol dan kolom isian tinggi minimal 44px | Mudah ditekan dengan jari. |
| Setiap kolom isian punya label yang terlihat (bukan hanya placeholder) | Pemilik toko tidak perlu menebak isi kolom. |
| Status dan stok memakai badge berwarna **dan teks** (Baru, Diproses, Menipis, Minus) | Arti tidak hanya bergantung pada warna. |
| Pesan hijau (berhasil) dan merah (gagal) di atas halaman, tombol "Memproses..." saat dikirim | Pengguna selalu tahu hasil aksinya. |
| Aksi yang tidak bisa dibatalkan (hapus) meminta konfirmasi | Mencegah salah klik. |
| Foto roti memakai warna rasa sebagai cadangan kalau belum ada foto | Kartu menu tetap rapi tanpa gambar. |
| Menu admin di HP menjadi satu baris yang bisa digeser, bukan menumpuk ke bawah | Isi halaman langsung terlihat tanpa menggulir melewati 10 menu. |
| Animasi dimatikan untuk pengguna yang memilih `prefers-reduced-motion` | Nyaman untuk pengguna yang sensitif terhadap gerakan. |
| Tampilan cetak (print) menyembunyikan menu dan footer | Daftar pesanan bisa dicetak bersih. |

## Pengujian tampilan responsif
Halaman beranda, menu, detail rasa, masuk, daftar, dan keranjang dicoba pada lebar 360px, 390px (HP), dan 768px (tablet)
dengan browser otomatis. Hasilnya tidak ada halaman yang bergeser ke samping (tidak ada scroll horizontal).
Halaman admin (Panduan) dicoba pada lebar 390px dengan hasil yang sama.
Halaman admin lain belum dicoba satu per satu di HP.
