<?php
header("Content-Type: application/json");
require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../utils/validation.php';

// Get form data and sanitize
$name     = sanitize($_POST['name'] ?? '');
$email    = sanitize($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

$errors = validate_required(['name' => $name, 'email' => $email, 'password' => $password]);
if ($errors) {
    echo json_encode(["status" => "error", "errors" => $errors]);
    exit;
}

if (!is_valid_email($email)) {
    echo json_encode(["status" => "error", "message" => "Invalid email format."]);
    exit;
}

// Check if email already exists
if (find_user_by_email($email)) {
    echo json_encode(["status" => "error", "message" => "Email already registered."]);
    exit;
}

$id = register_user($name, $email, $password);
if ($id) {
    echo json_encode([
        "status" => "success",
        "user" => ["id" => $id, "name" => $name, "email" => $email]
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Registration failed. Please try again."]);
}

?>