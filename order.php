<?php
require_once __DIR__ . '/data.php';
header('Content-Type: application/json');

// session may be started in utils/auth.php but ensure it's available
if (session_status() === PHP_SESSION_NONE) session_start();

$data = json_decode(file_get_contents("php://input"), true);
$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    echo json_encode(["success" => false, "error" => "Not logged in"]);
    exit;
}

if (empty($data) || !isset($data['items']) || !is_array($data['items'])) {
    echo json_encode(["success" => false, "error" => "Invalid order payload"]);
    exit;
}

$conn->begin_transaction();
try {
    // Create order with placeholder total_amount = 0.00
    $stmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, status, delivery_address, phone) VALUES (?, 0.00, 'pending', ?, ?)");
    if (!$stmt) throw new Exception('Prepare failed: ' . $conn->error);
    $delivery = $data['delivery_address'] ?? null;
    $phone = $data['phone'] ?? null;
    $stmt->bind_param('iss', $userId, $delivery, $phone);
    if (!$stmt->execute()) throw new Exception('Execute failed: ' . $stmt->error);
    $orderId = $conn->insert_id;
    $stmt->close();

    $total = 0.00;
    foreach ($data['items'] as $item) {
        $menuItemId = $item['menu_item_id'] ?? $item['id'] ?? null;
        $quantity = (int)($item['quantity'] ?? 1);
        if (!$menuItemId) continue;

        $s = $conn->prepare('SELECT price FROM menu_items WHERE id = ? LIMIT 1');
        if (!$s) throw new Exception('Prepare failed: ' . $conn->error);
        $s->bind_param('i', $menuItemId);
        if (!$s->execute()) { $err = $s->error; $s->close(); throw new Exception('Execute failed: ' . $err); }
        $res = $s->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $s->close();
        if (!$row) continue;
        $price = (float)$row['price'];
        $subtotal = $price * $quantity;
        $total += $subtotal;
        $ins = $conn->prepare('INSERT INTO order_items (order_id, menu_item_id, quantity, price) VALUES (?, ?, ?, ?)');
        if (!$ins) throw new Exception('Prepare failed: ' . $conn->error);
        $ins->bind_param('iiid', $orderId, $menuItemId, $quantity, $price);
        if (!$ins->execute()) { $err = $ins->error; $ins->close(); throw new Exception('Execute failed: ' . $err); }
        $ins->close();
    }

    // Update order total
    $u = $conn->prepare('UPDATE orders SET total_amount = ? WHERE id = ?');
    if (!$u) throw new Exception('Prepare failed: ' . $conn->error);
    $u->bind_param('di', $total, $orderId);
    if (!$u->execute()) { $err = $u->error; $u->close(); throw new Exception('Execute failed: ' . $err); }
    $u->close();

    $conn->commit();
    echo json_encode(["success" => true, "order_id" => $orderId]);
} catch (Exception $e) {
    $conn->rollback();
    // Include error message for debugging
    echo json_encode(["success" => false, "error" => "Order failed", "detail" => $e->getMessage()]);
}
?>
