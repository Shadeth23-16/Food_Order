<?php
require_once __DIR__ . '/../utils/auth.php';
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) session_start();
// require authentication
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Authentication required']);
    exit;
}

$user = current_user();
if (empty($user['is_admin'])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Admin privileges required']);
    exit;
}

$conn = get_db();
$method = $_SERVER['REQUEST_METHOD'];

// Helper to read JSON body
function read_json_body() {
    $body = file_get_contents('php://input');
    $data = json_decode($body, true);
    return $data ?: [];
}

try {
    if ($method === 'GET') {
        // optional id
        $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
        if ($id) {
            $stmt = $conn->prepare('SELECT m.*, c.name as category_name FROM menu_items m LEFT JOIN categories c ON m.category_id = c.id WHERE m.id = ? LIMIT 1');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $res = $stmt->get_result();
            $item = $res->fetch_assoc();
            $stmt->close();
            echo json_encode(['status' => 'success', 'item' => $item]);
            exit;
        }
        $sql = 'SELECT m.*, c.name as category_name FROM menu_items m LEFT JOIN categories c ON m.category_id = c.id ORDER BY m.id DESC';
        $res = $conn->query($sql);
        $items = [];
        while ($row = $res->fetch_assoc()) $items[] = $row;
        
        // Also return categories for dropdown
        $catRes = $conn->query('SELECT id, name FROM categories ORDER BY name');
        $categories = [];
        while ($cat = $catRes->fetch_assoc()) $categories[] = $cat;
        
        echo json_encode(['status' => 'success', 'menu' => $items, 'categories' => $categories]);
        exit;
    }

    if ($method === 'POST') {
        // create new item
        $name = $_POST['name'] ?? null;
        $category_id = isset($_POST['category_id']) && $_POST['category_id'] !== '' ? (int)$_POST['category_id'] : null;
        $price = isset($_POST['price']) ? (float)$_POST['price'] : 0.0;
        $description = $_POST['description'] ?? null;
        $image = $_POST['image'] ?? null;

        if (!$name) {
            echo json_encode(['status' => 'error', 'message' => 'Name required']);
            exit;
        }

        $stmt = $conn->prepare('INSERT INTO menu_items (category_id, name, description, price, image) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('issds', $category_id, $name, $description, $price, $image);
        if ($stmt->execute()) {
            $id = $conn->insert_id;
            $stmt->close();
            echo json_encode(['status' => 'success', 'id' => $id]);
            exit;
        }
        $err = $stmt->error;
        $stmt->close();
        echo json_encode(['status' => 'error', 'message' => $err]);
        exit;
    }

    if ($method === 'PUT') {
        $data = read_json_body();
        $id = isset($data['id']) ? (int)$data['id'] : null;
        if (!$id) { echo json_encode(['status' => 'error', 'message' => 'id required']); exit; }
        $fields = [];
        $params = [];
        $types = '';
        if (isset($data['name'])) { $fields[] = 'name = ?'; $params[] = $data['name']; $types .= 's'; }
        if (array_key_exists('category_id', $data)) { $fields[] = 'category_id = ?'; $params[] = $data['category_id']; $types .= 'i'; }
        if (isset($data['price'])) { $fields[] = 'price = ?'; $params[] = $data['price']; $types .= 'd'; }
        if (isset($data['description'])) { $fields[] = 'description = ?'; $params[] = $data['description']; $types .= 's'; }
        if (isset($data['image'])) { $fields[] = 'image = ?'; $params[] = $data['image']; $types .= 's'; }

        if (empty($fields)) { echo json_encode(['status' => 'error', 'message' => 'no fields to update']); exit; }

        $sql = 'UPDATE menu_items SET ' . implode(', ', $fields) . ' WHERE id = ?';
        $params[] = $id; $types .= 'i';
        $stmt = $conn->prepare($sql);
        if (!$stmt) { echo json_encode(['status' => 'error', 'message' => $conn->error]); exit; }
        // bind params dynamically
        $bind_names = [];
        $bind_names[] = $types;
        for ($i = 0; $i < count($params); $i++) { $bind_name = 'p'.$i; $$bind_name = $params[$i]; $bind_names[] = &$$bind_name; }
        call_user_func_array([$stmt, 'bind_param'], $bind_names);
        if ($stmt->execute()) { echo json_encode(['status' => 'success']); $stmt->close(); exit; }
        $err = $stmt->error; $stmt->close(); echo json_encode(['status' => 'error', 'message' => $err]); exit;
    }

    if ($method === 'DELETE') {
        parse_str(file_get_contents('php://input'), $d);
        $id = isset($d['id']) ? (int)$d['id'] : null;
        if (!$id) { echo json_encode(['status' => 'error', 'message' => 'id required']); exit; }
        $stmt = $conn->prepare('DELETE FROM menu_items WHERE id = ?');
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) { echo json_encode(['status'=>'success']); $stmt->close(); exit; }
        $err = $stmt->error; $stmt->close(); echo json_encode(['status'=>'error','message'=>$err]); exit;
    }

    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

?>
