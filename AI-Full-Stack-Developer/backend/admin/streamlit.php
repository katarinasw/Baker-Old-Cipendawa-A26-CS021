<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pageTitle = 'Analitik Stok'; $adminActive = 'streamlit.php';
// Alamat Streamlit; bisa diganti dengan define('STREAMLIT_URL', '...') di config/config.php.
$stUrl = defined('STREAMLIT_URL') ? STREAMLIT_URL : 'http://localhost:8501';
if (!preg_match('#^https?://#i', $stUrl)) $stUrl = 'http://localhost:8501';   // hanya http/https
$embedUrl = $stUrl . (str_contains($stUrl, '?') ? '&' : '?') . 'embed=true';
require __DIR__ . '/partials/header.php';
?>
<div class="head-row">
  <div>
    <h1 class="serif">Analitik Stok</h1>
    <p class="muted">Dasbor pemantauan stok harian (Streamlit): produk teratas, tren kategori, stok rendah, dan segmentasi produk.</p>
  </div>
  <a class="btn alt" href="<?= e($stUrl) ?>" target="_blank" rel="noopener">Buka layar penuh</a>
</div>

<iframe class="st-frame" src="<?= e($embedUrl) ?>" title="Dasbor Streamlit Baker Old" loading="lazy"></iframe>

<div class="card" style="margin-top:16px;max-width:820px">
  <h2 style="font-size:18px;margin-bottom:8px">Kalau kotak di atas kosong atau gagal tersambung</h2>
  <ol style="margin:0;padding-left:20px;line-height:1.8">
    <li>Buka folder <code>streamlit</code> di VS Code, lalu di Terminal jalankan: <code>pip install -r requirements.txt</code> (sekali saja).</li>
    <li>Jalankan: <code>streamlit run app.py</code> dan biarkan terminalnya tetap terbuka.</li>
    <li>Muat ulang halaman ini. Alamat yang dipakai: <code><?= e($stUrl) ?></code></li>
  </ol>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
