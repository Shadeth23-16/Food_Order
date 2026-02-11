<?php
// backend/api/payment.php
header('Content-Type: application/json');
session_start();
require_once '../utils/data.php'; // your DB connection file
require_once '../utils/auth.php'; // session validation helper

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit;
}

$userId = $_SESSION['user_id'];

// Parse JSON body
$input = json_decode(file_get_contents('php://input'), true);
$orderId = isset($input['order_id']) ? intval($input['order_id']) : 0;
$method  = isset($input['method']) ? trim($input['method']) : '';

if (!$orderId || !$method) {
    echo json_encode(['status' => 'error', 'message' => 'Missing order ID or payment method']);
    exit;
}

// Validate order ownership
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    echo json_encode(['status' => 'error', 'message' => 'Order not found or not yours']);
    exit;
}

// Handle payment method
$statusUpdate = '';
switch ($method) {
    case 'mobile_money':
        // Here you’d integrate with M-Pesa/TigoPesa/Airtel APIs
        // For now, simulate success
        $statusUpdate = 'paid';
        break;
    case 'card':
        // Integrate with Stripe/PayPal/etc.
        $statusUpdate = 'paid';
        break;
    case 'cod':
        // Cash on delivery: mark as pending payment
        $statusUpdate = 'pending_cod';
        break;
    default:
        echo json_encode(['status' => 'error', 'message' => 'Invalid payment method']);
        exit;
}

// Update order status
$updateStmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
$updateStmt->execute([$statusUpdate, $orderId]);

echo json_encode([
    'status' => 'success',
    'message' => 'Payment processed',
    'order_id' => $orderId,
    'new_status' => $statusUpdate
]);