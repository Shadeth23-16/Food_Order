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
        $res = $conn->query('SELECT id, name, email, phone, address, is_admin, created_at FROM users ORDER BY id DESC');
        $out = [];
        while ($r = $res->fetch_assoc()) $out[] = $r;
        echo json_encode(['status'=>'success','users'=>$out]); exit;
    }

    if ($method === 'PUT') {
        $data = read_json();
        $id = isset($data['id']) ? (int)$data['id'] : null;
        if (!$id) { echo json_encode(['status'=>'error','message'=>'id required']); exit; }
        $fields = []; $params = [];$types='';
        if (isset($data['name'])) { $fields[]='name=?'; $params[]=$data['name']; $types.='s'; }
        if (isset($data['email'])) { $fields[]='email=?'; $params[]=$data['email']; $types.='s'; }
        if (isset($data['phone'])) { $fields[]='phone=?'; $params[]=$data['phone']; $types.='s'; }
        if (isset($data['address'])) { $fields[]='address=?'; $params[]=$data['address']; $types.='s'; }
        if (isset($data['is_admin'])) { $fields[]='is_admin=?'; $params[]=(int)$data['is_admin']; $types.='i'; }
        if (empty($fields)) { echo json_encode(['status'=>'error','message'=>'no fields']); exit; }
        $sql = 'UPDATE users SET '.implode(', ',$fields).' WHERE id=?'; $params[]=$id; $types.='i';
        $stmt = $conn->prepare($sql); if (!$stmt) { echo json_encode(['status'=>'error','message'=>$conn->error]); exit; }
        $bind = array_merge([$types], $params);
        $refs = [];
        foreach ($bind as $k => $v) $refs[$k] = &$bind[$k];
        call_user_func_array([$stmt,'bind_param'],$refs);
        if ($stmt->execute()) { echo json_encode(['status'=>'success']); $stmt->close(); exit; }
        $err = $stmt->error; $stmt->close(); echo json_encode(['status'=>'error','message'=>$err]); exit;
    }

    if ($method === 'DELETE') {
        parse_str(file_get_contents('php://input'), $d);
        $id = isset($d['id']) ? (int)$d['id'] : null;
        if (!$id) { echo json_encode(['status'=>'error','message'=>'id required']); exit; }
        $stmt = $conn->prepare('DELETE FROM users WHERE id=?'); $stmt->bind_param('i', $id);
        if ($stmt->execute()) { echo json_encode(['status'=>'success']); $stmt->close(); exit; }
        $err = $stmt->error; $stmt->close(); echo json_encode(['status'=>'error','message'=>$err]); exit;
    }

    http_response_code(405); echo json_encode(['status'=>'error','message'=>'Method not allowed']);
} catch (Exception $e) { http_response_code(500); echo json_encode(['status'=>'error','message'=>$e->getMessage()]); }

?>
