<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$valid = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$d) ? $d : null;
$from = $valid($_GET['from'] ?? null) ?: date('Y-m-01'); $to = $valid($_GET['to'] ?? null) ?: date('Y-m-d');
$st = db()->prepare("SELECT o.code, o.created_at, o.channel, o.customer_name, o.phone, o.method, o.payment, o.status, o.total,
  GROUP_CONCAT(CONCAT(i.flavor_name,' x',i.qty) SEPARATOR ', ') items
  FROM orders o JOIN order_items i ON i.order_id = o.id WHERE DATE(o.created_at) BETWEEN ? AND ? GROUP BY o.id ORDER BY o.id");
$st->execute([$from, $to]);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="laporan-penjualan_' . $from . '_sd_' . $to . '.csv"');
echo "\xEF\xBB\xBF"; // BOM agar Excel membaca UTF-8
$out = fopen('php://output', 'w');
fputcsv($out, ['Kode', 'Tanggal', 'Sumber', 'Pelanggan', 'No. WhatsApp', 'Pengambilan', 'Pembayaran', 'Status', 'Total (Rp)', 'Isi Pesanan'], ';');
foreach ($st as $r) fputcsv($out, [$r['code'], $r['created_at'], CHANNEL[$r['channel']] ?? $r['channel'], $r['customer_name'], $r['phone'], METODE[$r['method']] ?? $r['method'], BAYAR[$r['payment']] ?? $r['payment'], STATUS[$r['status']] ?? $r['status'], $r['total'], $r['items']], ';');
fclose($out);
