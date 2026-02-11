<?php
require '../data.php';
session_start();
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') { die("Unauthorized"); }

$res = $conn->query("SELECT id AS category_id, name FROM categories");
if (!$res) { echo "DB error"; exit; }

echo "<h3>Categories</h3><ul>";
while ($c = $res->fetch_assoc()) {
    echo "<li>{$c['name']}</li>";
}
echo "</ul>";
?>