<?php
// Authentication helpers and PDO database connector
// Usage: require_once __DIR__ . '/auth.php'; then call get_db(), login_user(), require_login(), etc.

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

function get_db()
{
	static $conn = null;
	if ($conn !== null) {
		return $conn;
	}

	$host = '127.0.0.1';
	$user = 'root';
	$pass = '';
	// database created by database.sql is `food_delivery`
	$db   = 'food_delivery';
	$charset = 'utf8mb4';

	$conn = new mysqli($host, $user, $pass, $db);
	if ($conn->connect_errno) {
		http_response_code(500);
		echo json_encode(["status" => "error", "message" => "Database connection failed: " . $conn->connect_error]);
		exit;
	}
	$conn->set_charset($charset);
	return $conn;
}

function find_user_by_email(string $email)
{
	$conn = get_db();
	$stmt = $conn->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
	if (!$stmt) return null;
	$stmt->bind_param('s', $email);
	$stmt->execute();
	$result = $stmt->get_result();
	$user = $result ? $result->fetch_assoc() : null;
	$stmt->close();
	return $user;
}

function register_user(string $name, string $email, string $password, int $is_admin = 0)
{
	$conn = get_db();
	$hashed = password_hash($password, PASSWORD_DEFAULT);
	$stmt = $conn->prepare('INSERT INTO users (name, email, password, is_admin) VALUES (?, ?, ?, ?)');
	if (!$stmt) return false;
	$stmt->bind_param('sssi', $name, $email, $hashed, $is_admin);
	$ok = $stmt->execute();
	if ($ok) {
		$id = $conn->insert_id;
		$stmt->close();
		return $id;
	}
	$stmt->close();
	return false;
}

function verify_user_credentials(string $email, string $password)
{
	$user = find_user_by_email($email);
	if (!$user) return false;
	// Prefer modern password hashing
	if (password_verify($password, $user['password'])) {
		return $user;
	}

	// Handle legacy SHA256 hashed passwords (64 hex chars)
	if (preg_match('/^[0-9a-f]{64}$/i', $user['password'])) {
		if (hash('sha256', $password) === $user['password']) {
			// Rehash to modern algorithm and update DB
			$conn = get_db();
			$newHash = password_hash($password, PASSWORD_DEFAULT);
			$stmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
			if ($stmt) {
				$stmt->bind_param('si', $newHash, $user['id']);
				$stmt->execute();
				$stmt->close();
			}
			// return user after successful match
			return $user;
		}
	}

	return false;
}

function login_user(array $user)
{
	if (session_status() === PHP_SESSION_NONE) session_start();
	$_SESSION['user_id'] = $user['id'];
	$_SESSION['user_name'] = $user['name'] ?? null;
	$_SESSION['user_email'] = $user['email'] ?? null;
	$_SESSION['is_admin'] = $user['is_admin'] ?? 0;
}

function logout_user()
{
	if (session_status() === PHP_SESSION_NONE) session_start();
	$_SESSION = [];
	if (ini_get("session.use_cookies")) {
		$params = session_get_cookie_params();
		setcookie(session_name(), '', time() - 42000,
			$params['path'], $params['domain'], $params['secure'], $params['httponly']);
	}
	session_destroy();
}

function require_login()
{
	if (session_status() === PHP_SESSION_NONE) session_start();
	if (empty($_SESSION['user_id'])) {
		http_response_code(401);
		echo json_encode(["status" => "error", "message" => "Authentication required"]);
		exit;
	}
	return true;
}

function current_user()
{
	if (session_status() === PHP_SESSION_NONE) session_start();
	if (empty($_SESSION['user_id'])) return null;
	return [
		'id' => $_SESSION['user_id'],
		'name' => $_SESSION['user_name'] ?? null,
		'email' => $_SESSION['user_email'] ?? null,
		'is_admin' => $_SESSION['is_admin'] ?? 0,
	];
}

?>

