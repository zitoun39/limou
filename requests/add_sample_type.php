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
$required_fields = ['name', 'code_prefix'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty(trim($input[$field]))) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Field $field is required"]);
        exit;
    }
}

$name = trim($input['name']);
$description = isset($input['description']) ? trim($input['description']) : null;
$code_prefix = trim($input['code_prefix']);

// Validate code_prefix length
if (strlen($code_prefix) > 10) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Code prefix must be 10 characters or less']);
    exit;
}

try {
    // Check if name or code_prefix already exists
    $check_stmt = $pdo->prepare("SELECT id FROM sample_types WHERE name = ? OR code_prefix = ?");
    $check_stmt->execute([$name, $code_prefix]);
    if ($check_stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Sample type name or code prefix already exists']);
        exit;
    }
    
    // Insert new sample type
    $stmt = $pdo->prepare("INSERT INTO sample_types (name, description, code_prefix) VALUES (?, ?, ?)");
    $stmt->execute([$name, $description, $code_prefix]);
    
    $sample_type_id = $pdo->lastInsertId();
    
    // Log the action
    $audit_stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (?, 'CREATE', 'SAMPLE_TYPE', ?, ?, ?)");
    $audit_stmt->execute([
        $_SESSION['user_id'],
        $sample_type_id,
        "Created sample type: $name ($code_prefix)",
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Sample type created successfully',
        'sample_type_id' => $sample_type_id
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Add sample type error: ' . $e->getMessage());
}
?>

