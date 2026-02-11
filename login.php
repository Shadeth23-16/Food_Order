<?php
session_start();
header("Content-Type: application/json");

require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../utils/validation.php';

$email = sanitize($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

$errors = validate_required(['email' => $email, 'password' => $password]);
if ($errors) {
    echo json_encode(["status" => "error", "errors" => $errors]);
    exit;
}

if (!is_valid_email($email)) {
    echo json_encode(["status" => "error", "message" => "Invalid email format."]);
    exit;
}

$user = verify_user_credentials($email, $password);
if ($user) {
    login_user($user);
    echo json_encode(["status" => "success", "user" => ["name" => $user['name'], "email" => $user['email']]]);
} else {
    echo json_encode(["status" => "error", "message" => "Invalid credentials"]);
}
?>