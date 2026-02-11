<?php
require_once __DIR__ . '/../utils/auth.php';
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['status'=>'error','message'=>'Authentication required']); exit; }
$user = current_user(); if (empty($user['is_admin'])) { http_response_code(403); echo json_encode(['status'=>'error','message'=>'Admin required']); exit; }

$conn = get_db();
$method = $_SERVER['REQUEST_METHOD'];

function read_json() { $b = file_get_contents('php://input'); $d = json_decode($b, true); return $d ?: []; }

try {
    if ($method === 'GET') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
        if ($id) {
            // Get order with user details
            $stmt = $conn->prepare('SELECT o.*, u.name as user_name, u.email FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.id = ? LIMIT 1');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $res = $stmt->get_result();
            $order = $res->fetch_assoc();
            $stmt->close();
            
            if (!$order) { http_response_code(404); echo json_encode(['status'=>'error','message'=>'Order not found']); exit; }
            
            // Get order items
            $stmt = $conn->prepare('SELECT oi.*, m.name as menu_name FROM order_items oi LEFT JOIN menu_items m ON oi.menu_item_id = m.id WHERE oi.order_id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $res = $stmt->get_result();
            $items = [];
            while ($item = $res->fetch_assoc()) $items[] = $item;
            $stmt->close();
            
            echo json_encode(['status'=>'success','order'=>$order,'items'=>$items]); exit;
        }
        
        $res = $conn->query('SELECT o.id, o.user_id, u.name as user_name, o.total_amount, o.status, o.created_at FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.id DESC');
        $out = [];
        while ($r = $res->fetch_assoc()) $out[] = $r;
        echo json_encode(['status'=>'success','orders'=>$out]); exit;
    }

    if ($method === 'PUT') {
        $data = read_json();
        $id = isset($data['id']) ? (int)$data['id'] : null;
        if (!$id) { echo json_encode(['status'=>'error','message'=>'id required']); exit; }
        $fields = []; $params=[]; $types='';
        if (isset($data['status'])) { $fields[]='status=?'; $params[]=$data['status']; $types.='s'; }
        if (isset($data['delivery_address'])) { $fields[]='delivery_address=?'; $params[]=$data['delivery_address']; $types.='s'; }
        if (isset($data['phone'])) { $fields[]='phone=?'; $params[]=$data['phone']; $types.='s'; }
        if (empty($fields)) { echo json_encode(['status'=>'error','message'=>'no fields']); exit; }
        $fields[]='updated_at=NOW()';
        $sql='UPDATE orders SET '.implode(', ',$fields).' WHERE id=?'; $params[]=$id; $types.='i';
        $stmt=$conn->prepare($sql); if(!$stmt) { echo json_encode(['status'=>'error','message'=>$conn->error]); exit; }
        $bind=array_merge([$types],$params); $refs=[]; foreach($bind as $k=>$v) $refs[$k]=&$bind[$k]; call_user_func_array([$stmt,'bind_param'],$refs);
        if($stmt->execute()) { echo json_encode(['status'=>'success']); $stmt->close(); exit; }
        $err=$stmt->error; $stmt->close(); echo json_encode(['status'=>'error','message'=>$err]); exit;
    }

    if ($method === 'DELETE') {
        parse_str(file_get_contents('php://input'), $d);
        $id = isset($d['id']) ? (int)$d['id'] : null;
        if (!$id) { echo json_encode(['status'=>'error','message'=>'id required']); exit; }
        $stmt = $conn->prepare('DELETE FROM orders WHERE id=?'); $stmt->bind_param('i', $id);
        if ($stmt->execute()) { echo json_encode(['status'=>'success']); $stmt->close(); exit; }
        $err = $stmt->error; $stmt->close(); echo json_encode(['status'=>'error','message'=>$err]); exit;
    }

    http_response_code(405); echo json_encode(['status'=>'error','message'=>'Method not allowed']);
} catch (Exception $e) { http_response_code(500); echo json_encode(['status'=>'error','message'=>$e->getMessage()]); }

?>
