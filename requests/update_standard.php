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
$required_fields = ['id', 'water_type_id', 'test_id'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty($input[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Field $field is required"]);
        exit;
    }
}

$id = filter_var($input['id'], FILTER_VALIDATE_INT);
$water_type_id = filter_var($input['water_type_id'], FILTER_VALIDATE_INT);
$test_id = filter_var($input['test_id'], FILTER_VALIDATE_INT);
$min_value = isset($input['min_value']) && $input['min_value'] !== '' ? floatval($input['min_value']) : null;
$max_value = isset($input['max_value']) && $input['max_value'] !== '' ? floatval($input['max_value']) : null;
$unit = isset($input['unit']) ? trim($input['unit']) : null;
$issuing_body = isset($input['issuing_body']) ? trim($input['issuing_body']) : null;
$version = isset($input['version']) ? trim($input['version']) : null;
$issue_date = isset($input['issue_date']) && !empty($input['issue_date']) ? $input['issue_date'] : null;
$notes = isset($input['notes']) ? trim($input['notes']) : null;
$active = isset($input['active']) ? intval($input['active']) : 1;

if (!$id || !$water_type_id || !$test_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid ID, water type ID, or test ID']);
    exit;
}

try {
    // Check if standard exists
    $check_standard = $pdo->prepare("SELECT id FROM standards WHERE id = ?");
    $check_standard->execute([$id]);
    if (!$check_standard->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Standard not found']);
        exit;
    }
    
    // Check if water type and test exist
    $check_water_type = $pdo->prepare("SELECT id FROM water_types WHERE id = ?");
    $check_water_type->execute([$water_type_id]);
    if (!$check_water_type->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Water type not found']);
        exit;
    }
    
    $check_test = $pdo->prepare("SELECT id FROM tests WHERE id = ?");
    $check_test->execute([$test_id]);
    if (!$check_test->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Test not found']);
        exit;
    }
    
    // Check if another standard exists for this water type and test combination (excluding current record)
    $check_existing = $pdo->prepare("SELECT id FROM standards WHERE water_type_id = ? AND test_id = ? AND id != ?");
    $check_existing->execute([$water_type_id, $test_id, $id]);
    if ($check_existing->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Another standard already exists for this water type and test combination']);
        exit;
    }
    
    // Update standard
    $stmt = $pdo->prepare("UPDATE standards SET water_type_id = ?, test_id = ?, min_value = ?, max_value = ?, unit = ?, issuing_body = ?, version = ?, issue_date = ?, notes = ?, active = ? WHERE id = ?");
    $stmt->execute([$water_type_id, $test_id, $min_value, $max_value, $unit, $issuing_body, $version, $issue_date, $notes, $active, $id]);
    
    // Log the action
    $audit_stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (?, 'UPDATE', 'STANDARD', ?, ?, ?)");
    $audit_stmt->execute([
        $_SESSION['user_id'],
        $id,
        "Updated standard for water type $water_type_id, test $test_id",
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Standard updated successfully'
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Update standard error: ' . $e->getMessage());
}
?>

