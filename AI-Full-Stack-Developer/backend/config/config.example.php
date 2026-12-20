
<?php
// ====== PENGATURAN — sesuaikan dengan komputer Anda ======
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'baker_old_cipendawa');
define('DB_USER', 'root');
define('DB_PASS', '');            // XAMPP default: kosong
define('SITE_NAME', 'Baker Old Cipendawa');
define('BASE_URL', ''); // nama folder di htdocs (tanpa garis miring akhir)

define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');
define('LOW_STOCK', 10);          // batas stok menipis
date_default_timezone_set('Asia/Jakarta');

// URL kanal komunikasi BakerBot.
// Isi setelah WhatsApp Bot dan Telegram Bot aktif.
define('WHATSAPP_BOT_URL', '');
define('TELEGRAM_BOT_URL', '');

// Kunci untuk REST API (api/v1). Kosongkan = API mati. Isi dengan teks acak panjang,
// misalnya hasil perintah:  php -r "echo bin2hex(random_bytes(24));"
define('API_KEY', '');

// Alamat front-end terpisah yang boleh memanggil API (CORS). Gunakan origin spesifik,
// misalnya 'http://localhost:5173'; jangan gunakan wildcard pada deployment.
define('CORS_ORIGIN', 'http://localhost:5173');

// (Opsional) Alamat dasbor Streamlit untuk Admin > Analitik Stok. Bawaan: http://localhost:8501
// define('STREAMLIT_URL', 'http://localhost:8501');
