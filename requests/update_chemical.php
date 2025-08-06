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
$required_fields = ['id', 'name', 'quantity', 'unit', 'date_received'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty(trim($input[$field]))) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Field $field is required"]);
        exit;
    }
}

$id = filter_var($input['id'], FILTER_VALIDATE_INT);
$name = trim($input['name']);
$cas_number = isset($input['cas_number']) ? trim($input['cas_number']) : null;
$quantity = floatval($input['quantity']);
$unit = trim($input['unit']);
$minimum_stock = isset($input['minimum_stock']) && $input['minimum_stock'] !== '' ? floatval($input['minimum_stock']) : null;
$date_received = $input['date_received'];
$expiry_date = isset($input['expiry_date']) && !empty($input['expiry_date']) ? $input['expiry_date'] : null;
$supplier = isset($input['supplier']) ? trim($input['supplier']) : null;
$batch_number = isset($input['batch_number']) ? trim($input['batch_number']) : null;
$storage_location = isset($input['storage_location']) ? trim($input['storage_location']) : null;
$safety_notes = isset($input['safety_notes']) ? trim($input['safety_notes']) : null;
$description = isset($input['description']) ? trim($input['description']) : null;

if (!$id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    exit;
}

// Validate quantity
if ($quantity <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Quantity must be greater than 0']);
    exit;
}

// Validate dates
if (!DateTime::createFromFormat('Y-m-d', $date_received)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid date received format']);
    exit;
}

if ($expiry_date && !DateTime::createFromFormat('Y-m-d', $expiry_date)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid expiry date format']);
    exit;
}

try {
    // Check if chemical exists
    $check_stmt = $pdo->prepare("SELECT id FROM chemicals WHERE id = ?");
    $check_stmt->execute([$id]);
    if (!$check_stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Chemical not found']);
        exit;
    }
    
    // Update chemical
    $stmt = $pdo->prepare("UPDATE chemicals SET name = ?, cas_number = ?, quantity = ?, unit = ?, minimum_stock = ?, date_received = ?, expiry_date = ?, supplier = ?, batch_number = ?, storage_location = ?, safety_notes = ?, description = ? WHERE id = ?");
    $stmt->execute([$name, $cas_number, $quantity, $unit, $minimum_stock, $date_received, $expiry_date, $supplier, $batch_number, $storage_location, $safety_notes, $description, $id]);
    
    // Log the action
    $audit_stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (?, 'UPDATE', 'CHEMICAL', ?, ?, ?)");
    $audit_stmt->execute([
        $_SESSION['user_id'],
        $id,
        "Updated chemical: $name ($quantity $unit)",
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Chemical updated successfully'
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Update chemical error: ' . $e->getMessage());
}
?>

