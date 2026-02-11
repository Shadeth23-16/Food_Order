<?php
require_once __DIR__ . '/../utils/auth.php';
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) session_start();
$user = current_user();
if ($user) {
    echo json_encode(['status' => 'success', 'user' => $user]);
} else {
    echo json_encode(['status' => 'guest']);
}
exit;
?>
