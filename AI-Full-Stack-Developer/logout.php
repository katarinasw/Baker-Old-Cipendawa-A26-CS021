<?php
require __DIR__ . '/includes/bootstrap.php';
$_SESSION = [];
session_destroy();
session_start();
flash('ok', 'Anda sudah keluar.');
redirect('index.php');
