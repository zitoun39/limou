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
$required_fields = ['chemical_id', 'quantity_used'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty($input[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Field $field is required"]);
        exit;
    }
}

$chemical_id = filter_var($input['chemical_id'], FILTER_VALIDATE_INT);
$quantity_used = floatval($input['quantity_used']);
$sample_id = isset($input['sample_id']) && !empty($input['sample_id']) ? 
             filter_var($input['sample_id'], FILTER_VALIDATE_INT) : null;

if (!$chemical_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid chemical ID']);
    exit;
}

if ($quantity_used <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Quantity used must be greater than 0']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Check if chemical exists and get current quantity
    $chemical_stmt = $pdo->prepare("SELECT id, name, quantity, unit FROM chemicals WHERE id = ?");
    $chemical_stmt->execute([$chemical_id]);
    $chemical = $chemical_stmt->fetch();
    
    if (!$chemical) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Chemical not found']);
        exit;
    }
    
    // Check if there's enough quantity
    if ($chemical['quantity'] < $quantity_used) {
        $pdo->rollBack();
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Insufficient quantity available']);
        exit;
    }
    
    // Check if sample exists (if provided)
    if ($sample_id) {
        $sample_stmt = $pdo->prepare("SELECT id FROM samples WHERE id = ?");
        $sample_stmt->execute([$sample_id]);
        if (!$sample_stmt->fetch()) {
            $pdo->rollBack();
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Sample not found']);
            exit;
        }
    }
    
    // Insert consumption record
    $consumption_stmt = $pdo->prepare("INSERT INTO consumption (sample_id, chemical_id, quantity_used, user_id, consumption_date) VALUES (?, ?, ?, ?, NOW())");
    $consumption_stmt->execute([$sample_id, $chemical_id, $quantity_used, $_SESSION['user_id']]);
    
    $consumption_id = $pdo->lastInsertId();
    
    // Update chemical quantity
    $new_quantity = $chemical['quantity'] - $quantity_used;
    $update_stmt = $pdo->prepare("UPDATE chemicals SET quantity = ? WHERE id = ?");
    $update_stmt->execute([$new_quantity, $chemical_id]);
    
    // Log the action
    $audit_stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (?, 'CREATE', 'CONSUMPTION', ?, ?, ?)");
    $audit_stmt->execute([
        $_SESSION['user_id'],
        $consumption_id,
        "Consumed $quantity_used {$chemical['unit']} of {$chemical['name']}" . ($sample_id ? " for sample ID $sample_id" : ""),
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Consumption recorded successfully',
        'consumption_id' => $consumption_id,
        'remaining_quantity' => $new_quantity
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Add consumption error: ' . $e->getMessage());
}
?>

