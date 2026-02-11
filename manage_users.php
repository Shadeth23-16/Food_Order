<?php
require '../data.php';
session_start();
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') { die("Unauthorized"); }

$res = $conn->query("SELECT id AS user_id, name AS username, email, is_admin FROM users");
if (!$res) { echo "DB error"; exit; }

echo "<h3>Users</h3><ul>";
while ($u = $res->fetch_assoc()) {
    $role = $u['is_admin'] ? 'admin' : 'user';
    echo "<li>{$u['username']} ({$u['email']}) - Role: {$role}</li>";
}
echo "</ul>";
?>