<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../includes/db_connection.php';

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Read input data
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
    exit;
}

// CSRF token validation
if (!isset($input['csrf_token']) || $input['csrf_token'] !== $_SESSION['csrf_token']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

// Validate required fields
$required_fields = ['id', 'name', 'code_prefix'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty(trim($input[$field]))) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Field $field is required"]);
        exit;
    }
}

$id = filter_var($input['id'], FILTER_VALIDATE_INT);
$name = trim($input['name']);
$description = isset($input['description']) ? trim($input['description']) : null;
$code_prefix = trim($input['code_prefix']);

if (!$id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    exit;
}

// Validate code_prefix length
if (strlen($code_prefix) > 10) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Code prefix must be 10 characters or less']);
    exit;
}

try {
    // Check if sample type exists
    $check_stmt = $pdo->prepare("SELECT id FROM sample_types WHERE id = ?");
    $check_stmt->execute([$id]);
    if (!$check_stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Sample type not found']);
        exit;
    }
    
    // Check if name or code_prefix already exists (excluding current record)
    $duplicate_stmt = $pdo->prepare("SELECT id FROM sample_types WHERE (name = ? OR code_prefix = ?) AND id != ?");
    $duplicate_stmt->execute([$name, $code_prefix, $id]);
    if ($duplicate_stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Sample type name or code prefix already exists']);
        exit;
    }
    
    // Update sample type
    $stmt = $pdo->prepare("UPDATE sample_types SET name = ?, description = ?, code_prefix = ? WHERE id = ?");
    $stmt->execute([$name, $description, $code_prefix, $id]);
    
    // Log the action
    $audit_stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (?, 'UPDATE', 'SAMPLE_TYPE', ?, ?, ?)");
    $audit_stmt->execute([
        $_SESSION['user_id'],
        $id,
        "Updated sample type: $name ($code_prefix)",
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Sample type updated successfully'
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Update sample type error: ' . $e->getMessage());
}
?>

