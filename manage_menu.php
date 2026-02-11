<?php
require '../data.php';
session_start();
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') { die("Unauthorized"); }

$res = $conn->query("SELECT id AS item_id, name, price FROM menu_items");
if (!$res) { echo "DB error"; exit; }

echo "<h3>Menu Items</h3><ul>";
while ($i = $res->fetch_assoc()) {
    echo "<li>{$i['name']} - $ {$i['price']}</li>";
}
echo "</ul>";
?>