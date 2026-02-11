<?php
header("Content-Type: application/json");

require_once __DIR__ . '/data.php';

// Optional filters: category_id, q (search), limit, offset
$category = isset($_GET['category_id']) ? (int)$_GET['category_id'] : null;
$q = isset($_GET['q']) ? trim($_GET['q']) : null;
$limit = isset($_GET['limit']) ? max(1, (int)$_GET['limit']) : 50;
$offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0;

$sql = "SELECT id, name, price, description, image FROM menu_items WHERE is_available = 1";
$types = '';
$params = [];

if ($category) {
    $sql .= " AND category_id = ?";
    $types .= 'i';
    $params[] = $category;
}

if ($q !== null && $q !== '') {
    $sql .= " AND (name LIKE ? OR description LIKE ?)";
    $types .= 'ss';
    $like = "%" . $q . "%";
    $params[] = $like;
    $params[] = $like;
}

$sql .= " LIMIT ? OFFSET ?";
$types .= 'ii';
$params[] = $limit;
$params[] = $offset;

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(["status" => "error", "message" => "Prepare failed: " . $conn->error]);
    exit;
}

// bind params dynamically
if (!empty($params)) {
    // mysqli requires references for bind_param
    $bind_names[] = $types;
    for ($i = 0; $i < count($params); $i++) {
        $bind_name = 'bind' . $i;
        $$bind_name = $params[$i];
        $bind_names[] = &$$bind_name;
    }
    call_user_func_array(array($stmt, 'bind_param'), $bind_names);
}

if (!$stmt->execute()) {
    echo json_encode(["status" => "error", "message" => "Execute failed: " . $stmt->error]);
    $stmt->close();
    exit;
}

$res = $stmt->get_result();
$menu = [];
while ($row = $res->fetch_assoc()) {
    if (isset($row['image'])) $row['image_url'] = $row['image'];
    $menu[] = $row;
}

$stmt->close();
$conn->close();

echo json_encode([
    "status" => "success",
    "menu" => $menu,
    "meta" => ["limit" => $limit, "offset" => $offset, "count" => count($menu)]
]);

?>