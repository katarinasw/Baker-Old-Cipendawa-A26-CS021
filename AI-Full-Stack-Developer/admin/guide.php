<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pageTitle = 'Panduan'; $adminActive = 'guide.php';
require __DIR__ . '/partials/header.php';
?>
<h1 class="serif">Panduan Penggunaan</h1>
<p class="muted">Alur kerja harian toko, dari produksi sampai laporan.</p>

<div class="card" style="margin:16px 0;max-width:820px">
  <h2 style="font-size:20px;margin-bottom:12px">Alur Harian</h2>
  <ol style="margin:0;padding-left:20px;line-height:1.8">
    <li><strong>Pagi: catat produksi.</strong> Buka <a href="<?= url('admin/production.php') ?>">Produksi</a>, isi jumlah roti yang dibuat per rasa. Stok roti jadi bertambah.</li>
    <li><strong>Siang: catat penjualan.</strong> Penjualan di toko, GoFood, GrabFood, atau WhatsApp dicatat di <a href="<?= url('admin/sales.php') ?>">Catat Penjualan</a>. Stok roti dan stok bahan baku berkurang otomatis sesuai resep.</li>
    <li><strong>Pesanan website.</strong> Pantau di <a href="<?= url('admin/orders.php') ?>">Pesanan Masuk</a>. Ubah status sesuai kemajuan pesanan. Pesanan yang dibatalkan mengembalikan stok.</li>
    <li><strong>Belanja bahan.</strong> Setelah belanja, tambahkan stok di <a href="<?= url('admin/ingredients.php') ?>">Bahan Baku</a>.</li>
    <li><strong>Malam: cek dasbor.</strong> <a href="<?= url('admin/index.php') ?>">Ringkasan</a> menampilkan penjualan hari ini, produksi hari ini, roti menipis, dan bahan baku menipis.</li>
  </ol>
</div>

<div class="card" style="margin-bottom:16px;max-width:820px">
  <h2 style="font-size:20px;margin-bottom:12px">Halaman dan Fungsinya</h2>
  <ul style="margin:0;padding-left:20px;line-height:1.8">
    <li><strong><a href="<?= url('admin/flavors.php') ?>">Rasa</a></strong>: tambah atau ubah rasa roti, harga, dan stok roti.</li>
    <li><strong><a href="<?= url('admin/recipes.php') ?>">Resep</a></strong>: takaran bahan untuk satu roti per rasa. Perubahan hanya berlaku untuk penjualan berikutnya.</li>
    <li><strong><a href="<?= url('admin/ingredients.php') ?>">Bahan Baku</a></strong>: tambah stok saat belanja, sesuaikan dengan hitungan fisik, dan atur batas minimal.</li>
    <li><strong><a href="<?= url('admin/reports.php') ?>">Laporan</a></strong>: rekap penjualan dan unduh CSV, lengkap dengan kolom Sumber.</li>
    <li><strong><a href="<?= url('admin/customers.php') ?>">Pelanggan</a></strong>: daftar pelanggan yang terdaftar.</li>
  </ul>
</div>

<div class="card" style="max-width:820px">
  <h2 style="font-size:20px;margin-bottom:12px">Pertanyaan yang Sering Muncul</h2>
  <p style="margin:0 0 10px"><strong>Stok bahan menunjukkan "Minus". Apakah ada yang rusak?</strong><br><span class="muted">Tidak. Artinya penjualan sudah tercatat tetapi stok bahan belum diperbarui setelah belanja. Tambah stok atau sesuaikan dengan hitungan fisik.</span></p>
  <p style="margin:0 0 10px"><strong>Stok di dasbor berbeda dengan stok di rak.</strong><br><span class="muted">Di Bahan Baku, isi kolom Sesuaikan stok dengan angka hitungan fisik, lalu klik Atur.</span></p>
  <p style="margin:0 0 10px"><strong>Bahan tidak bisa dihapus.</strong><br><span class="muted">Bahan yang masih dipakai di resep atau riwayat pesanan sengaja tidak bisa dihapus. Hapus dulu dari resep, atau biarkan saja.</span></p>
  <p style="margin:0"><strong>Roti tidak bisa dijual melebihi stok.</strong><br><span class="muted">Catat produksi dulu supaya stok roti bertambah.</span></p>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
