<?php
require_once 'vendor/autoload.php';

$db = \Config\Database::connect();

// Check order_tbl
$result = $db->query('SELECT COUNT(*) as cnt FROM order_tbl;')->getRow();
echo "Total orders in database: " . ($result->cnt ?? 0) . "\n";

// Show first 5 orders
$orders = $db->table('order_tbl')->limit(5)->get()->getResultArray();
echo "\nFirst 5 orders:\n";
foreach ($orders as $order) {
    echo json_encode($order) . "\n";
}

// Check order_status_tbl
$statuses = $db->table('order_status_tbl')->get()->getResultArray();
echo "\nOrder statuses available:\n";
foreach ($statuses as $status) {
    echo json_encode($status) . "\n";
}

// Check payment_tbl
$payments = $db->table('payment_tbl')->get()->getResultArray();
echo "\nPayment statuses available:\n";
foreach ($payments as $payment) {
    echo json_encode($payment) . "\n";
}
?>
