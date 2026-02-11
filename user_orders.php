<?php
require_once __DIR__ . '/../utils/auth.php';
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) session_start();

// Require login
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Authentication required']);
    exit;
}

$user = current_user();
$user_id = $user['id'];
$conn = get_db();
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        // Get all orders for current user
        $stmt = $conn->prepare('SELECT id, total_amount, status, created_at, delivery_address, phone FROM orders WHERE user_id = ? ORDER BY id DESC');
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $res = $stmt->get_result();
        
        $orders = [];
        while ($row = $res->fetch_assoc()) {
            $orders[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['status' => 'success', 'orders' => $orders]);
        exit;
    }
    
    if ($method === 'GET' && isset($_GET['id'])) {
        // Get order details with items
        $order_id = (int)$_GET['id'];
        
        $stmt = $conn->prepare('SELECT id, total_amount, status, created_at, delivery_address, phone FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->bind_param('ii', $order_id, $user_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $order = $res->fetch_assoc();
        $stmt->close();
        
        if (!$order) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Order not found']);
            exit;
        }
        
        // Get order items
        $stmt = $conn->prepare('SELECT oi.menu_item_id, oi.quantity, oi.price, m.name FROM order_items oi JOIN menu_items m ON oi.menu_item_id = m.id WHERE oi.order_id = ?');
        $stmt->bind_param('i', $order_id);
        $stmt->execute();
        $res = $stmt->get_result();
        
        $items = [];
        while ($row = $res->fetch_assoc()) {
            $items[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['status' => 'success', 'order' => $order, 'items' => $items]);
        exit;
    }
    
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

?>
