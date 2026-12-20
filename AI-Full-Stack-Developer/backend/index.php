<?php
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Beranda';
$homeHero = true;   // header menumpuk di atas hero (lihat partials/header.php)
$currentUser = user(); // Mengambil informasi role pengguna yang sedang login.
$flavors = db()->query('SELECT * FROM flavors WHERE is_active = 1 ORDER BY id')->fetchAll();
require __DIR__ . '/partials/header.php';
?>
<?php
// Data untuk hero & kartu info (semua dari database, bukan angka karangan)
$bubbles  = array_slice($flavors, 2, 3) ?: array_slice($flavors, 0, 3);
$minPrice = $flavors ? min(array_column($flavors, 'price')) : 0;
$inStock  = count(array_filter($flavors, fn($f) => (int)$f['stock'] > 0));
?>
  <!-- HERO: judul besar di kiri, logo toko di kanan (seperti contoh) -->
  <section class="hx-body">
    <div class="hx-copy">
      <h1>Roti Lembut,<br>Hangat Setiap Hari</h1>
      <p>Baker Old Cipendawa. Pilih rasa favoritmu, pesan online, lalu ambil di toko atau diantar ke rumah.</p>
    </div>
    <div class="hx-art">
      <img class="hx-logo" src="<?= url('assets/img/logo-baker-old.png') ?>" alt="Logo Baker Old: koki berkumis dengan topi koki, bersertifikat Halal Indonesia" width="400" height="400">
      <?php foreach ($bubbles as $i => $b): ?>
        <a class="hx-bubble b<?= $i + 1 ?>" href="<?= url('rasa.php?id=' . $b['id']) ?>" title="Roti <?= e($b['name']) ?>" aria-label="Roti <?= e($b['name']) ?>"><?= flavor_img($b) ?></a>
      <?php endforeach; ?>
    </div>
    <a class="hx-cta" href="<?= url('menu.php') ?>">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 3l7 17 2.5-7.5L21 10z"/></svg>
      Pesan Sekarang
    </a>
  </section>
</div><!-- /hx-shell -->

<main>

<section class="sec">
  <div class="flavor-wrap">
    <div class="fw-l">
      <h2>Pilih Rasa Favorit</h2>
      <p class="muted">Enam rasa roti dari <?= e(SITE_NAME) ?>. Pilih satu untuk melihat detailnya.</p>
      <a class="btn alt" href="<?= url('menu.php') ?>">Lihat semua menu</a>
    </div>
    <div class="flist card">
      <?php foreach ($flavors as $f): ?>
        <a class="frow" href="<?= url('rasa.php?id='.$f['id']) ?>">
          <div class="dot" style="background:<?= e($f['color']) ?>"></div>
          <div class="fi"><strong><?= e($f['name']) ?></strong><span><?= e($f['tagline']) ?></span></div>
          <span class="go" aria-hidden="true">›</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="sec" id="cara-pesan">
  <h2>Cara Pesan</h2>
  <div class="grid">
    <div class="card step"><div class="num">1</div><div><strong>Pilih rasa</strong><p class="muted">Pilih rasa favorit dan tambahkan ke keranjang.</p></div></div>
    <div class="card step"><div class="num">2</div><div><strong>Isi data &amp; bayar</strong><p class="muted">Nama, WhatsApp, metode ambil dan bayar.</p></div></div>
    <div class="card step"><div class="num">3</div><div><strong>Tercatat otomatis</strong><p class="muted">Pesanan masuk ke dasbor, stok berkurang sendiri.</p></div></div>
  </div>
</section>

<section class="sec" id="menu-favorit">
  <h2>Menu Favorit</h2>
  <div class="grid">
    <?php foreach (array_slice($flavors, 0, 4) as $f): ?>
      <article class="card pc">
        <div class="thumb"><?= flavor_img($f) ?></div>
        <span class="pill">Rasa <?= e($f['name']) ?></span>
        <h3><a href="<?= url('rasa.php?id=' . $f['id']) ?>">Roti <?= e($f['name']) ?></a></h3>
        <p class="muted"><?= rupiah($f['price']) ?> · Stok <?= (int)$f['stock'] ?></p>
        <form method="post" action="<?= url('cart.php') ?>"><?= csrf_field() ?>
          <input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><input type="hidden" name="qty" value="1">
          <button class="btn block" <?= $f['stock'] < 1 ? 'disabled' : '' ?>><?= $f['stock'] < 1 ? 'Stok habis' : 'Tambah' ?></button>
        </form>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="sec">
  <h2>Kenapa Pesan Online</h2>
  <div class="grid">
    <div class="card"><strong>Data otomatis</strong><p class="muted">Tidak ada lagi catatan manual di buku.</p></div>
    <div class="card"><strong>Stok real-time</strong><p class="muted">Stok berkurang otomatis tiap pesanan.</p></div>
    <div class="card"><strong>Riwayat pelanggan</strong><p class="muted">Pelanggan bisa melihat dan melacak pesanan.</p></div>
    <div class="card"><strong>Laporan siap unduh</strong><p class="muted">Rekap penjualan bisa diunduh untuk Excel.</p></div>
  </div>
</section>

<section class="sec" id="tentang">
  <h2 style="text-align:center">Tentang Kami</h2>
  <p class="muted" style="text-align:center;font-size:20px;margin-top:-8px">Anggota Kelompok</p>
  <div class="grid" style="margin-top:24px;grid-template-columns:repeat(auto-fit,minmax(300px,1fr))">
    <?php
    // Ubah nama, peran, NIM, tugas di sini. Foto ada di assets/img/team/
    $team = [
      ['name' => 'Mario Cristian Simatupang', 'role' => 'Anggota', 'nim' => 'FS009B6Y0964', 'task' => 'AI Full-Stack Developer', 'photo' => 'mario.jpg', 'pos' => '22%'],
      ['name' => 'Ghina Dewi Cahyani', 'role' => 'Anggota', 'nim' => 'FS009B6X0667', 'task' => 'AI Full-Stack Developer', 'photo' => 'ghina.jpg', 'pos' => '56%'],
      ['name' => 'Katarina Susi Wulandari', 'role' => 'Anggota', 'nim' => 'AE009B6X0867', 'task' => 'Next-Gen AI Engineer', 'photo' => 'katarina.jpg', 'pos' => '22%'],
      ['name' => 'Najla Putri Kaliandra Sabilillah', 'role' => 'Anggota', 'nim' => 'AE009B6X1949', 'task' => 'Next-Gen AI Engineer', 'photo' => 'najla.jpg', 'pos' => '30%'],
      ['name' => 'Tiara Christiani Sinaga', 'role' => 'Anggota', 'nim' => 'DS009B6X1724', 'task' => 'Data Science Specialist', 'photo' => 'tiara.jpg', 'pos' => '76%'],
      ['name' => 'I Komang Pasek Adiantara', 'role' => 'Anggota', 'nim' => 'DS014B6Y0753', 'task' => 'Data Science Specialist', 'photo' => 'komang.jpg', 'pos' => '42%'],
    ];
    foreach ($team as $m):
      $hasPhoto = is_file(__DIR__ . '/assets/img/team/' . $m['photo']);
    ?>
      <article class="card member">
        <div class="ph"><?php if ($hasPhoto): ?><img src="<?= url('assets/img/team/' . $m['photo']) ?>" alt="Foto <?= e($m['name']) ?>" style="object-position:center <?= e($m['pos']) ?>" loading="lazy"><?php else: ?>[Foto <?= e($m['name']) ?>]<?php endif; ?></div>
        <div class="in"><h3 style="font-size:20px"><?= e($m['name']) ?></h3>
          <p style="color:var(--acc);font-weight:700;margin:6px 0"><?= e($m['role']) ?></p>
          <p class="muted" style="margin:0"><?= e($m['nim']) ?><br><?= e($m['task']) ?></p></div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="sec"><div class="cta"><h2 style="margin:0">Siap pesan roti hari ini?</h2><a class="btn alt" href="<?= url('menu.php') ?>">Mulai Pesan</a></div></section>

<!-- MULAI CHATBOT -->

<button id="chatbot-toggle" class="chatbot-toggle" aria-label="Buka chatbot">
  💬
</button>

<div
  id="chatbot-box"
  class="chatbot-box"
  data-user-role="<?= e($currentUser['role'] ?? 'guest') ?>"
  data-whatsapp-bot-url="<?= e(defined('WHATSAPP_BOT_URL') ? WHATSAPP_BOT_URL : '') ?>"
  data-telegram-bot-url="<?= e(defined('TELEGRAM_BOT_URL') ? TELEGRAM_BOT_URL : '') ?>"
>
  <div class="chatbot-header">
    <div>
      <strong>BakerBot</strong>
      <small>Asisten Baker Old Cipendawa</small>
    </div>

    <button id="chatbot-close" class="chatbot-close" aria-label="Tutup chatbot">
      &times;
    </button>
  </div>

  <!-- Area percakapan: pesan dan blok kanal berada dalam area scroll -->
  <div id="chatbot-messages" class="chatbot-messages">
    <div class="bot-message">
      Halo! 👋 Saya BakerBot. Ceritakan roti seperti apa yang kamu suka (manis, gurih, budget, atau untuk siapa), nanti saya rekomendasikan yang paling cocok. 🍞
    </div>

    <!-- Wadah kanal selalu menjadi elemen paling akhir di area percakapan -->
    <div id="chatbot-channels" class="chatbot-channels"></div>
  </div>

  <!-- Input tetap berada di luar area percakapan -->
  <div class="chatbot-input">
    <input
      type="text"
      id="chatbot-input"
      placeholder="Tulis pesan..."
      autocomplete="off"
    >

    <button id="chatbot-send" type="button">
      Kirim
    </button>
  </div>
</div>

<script src="<?= url('assets/js/chatbot.js') ?>"></script>

<!-- SELESAI CHATBOT -->
<?php require __DIR__ . '/partials/footer.php'; ?>
