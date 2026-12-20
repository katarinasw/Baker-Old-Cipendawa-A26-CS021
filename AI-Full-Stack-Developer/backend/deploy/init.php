<?php
if (PHP_SAPI !== 'cli') exit(1);
$pdo = new PDO('mysql:host='.getenv('DB_HOST').';port='.(int)getenv('DB_PORT').';dbname='.getenv('DB_NAME').';charset=utf8mb4', getenv('DB_USER'), getenv('DB_PASS'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if ($pdo->query("SELECT GET_LOCK('baker_init', 15)")->fetchColumn() != 1) exit(1);
if ($pdo->query('SHOW TABLES')->fetchColumn() === false && getenv('INIT_EMPTY_DB') === 'yes') {
    $sql = file_get_contents(__DIR__.'/railway-init.sql');
    if (!$sql) exit(1);
    $pdo->exec($sql);
}
$pdo->query('SELECT id, name, price, stock, image, is_active FROM flavors LIMIT 0');
