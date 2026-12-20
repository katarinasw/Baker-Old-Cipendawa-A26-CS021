<?php
define('DB_HOST', (string)getenv('DB_HOST'));
define('DB_NAME', (string)getenv('DB_NAME'));
define('DB_USER', (string)getenv('DB_USER'));
define('DB_PASS', (string)getenv('DB_PASS'));            // XAMPP default: kosong
define('SITE_NAME', 'Baker Old Cipendawa');
define('BASE_URL', ''); // nama folder di htdocs (tanpa garis miring akhir)
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');
define('LOW_STOCK', 10);          // batas stok menipis
date_default_timezone_set('Asia/Jakarta');
define('WHATSAPP_BOT_URL', (string)getenv('WHATSAPP_BOT_URL'));
define('TELEGRAM_BOT_URL', (string)getenv('TELEGRAM_BOT_URL'));
define('API_KEY', (string)getenv('API_KEY'));
define('CORS_ORIGIN', (string)getenv('CORS_ORIGIN'));
