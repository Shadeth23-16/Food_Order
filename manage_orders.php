<?php
require '../data.php';
session_start();
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') { die("Unauthorized"); }

$res = $conn->query("SELECT id AS order_id, user_id, status, total_amount FROM orders");
if (!$res) { echo "DB error"; exit; }

echo "<h3>Orders</h3><ul>";
while ($o = $res->fetch_assoc()) {
    echo "<li>Order #{$o['order_id']} by User {$o['user_id']} - status: {$o['status']} - Total: $ {$o['total_amount']}</li>";
}
echo "</ul>";
?>