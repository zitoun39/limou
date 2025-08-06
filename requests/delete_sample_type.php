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
if (!isset($input['id']) || empty($input['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID is required']);
    exit;
}

$id = filter_var($input['id'], FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    exit;
}

try {
    // Check if sample type exists and get its name
    $check_stmt = $pdo->prepare("SELECT name FROM sample_types WHERE id = ?");
    $check_stmt->execute([$id]);
    $sample_type = $check_stmt->fetch();
    
    if (!$sample_type) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Sample type not found']);
        exit;
    }
    
    // Check if sample type is used in samples
    $usage_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM samples WHERE sample_type_id = ?");
    $usage_stmt->execute([$id]);
    $usage_count = $usage_stmt->fetch()['count'];
    
    if ($usage_count > 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Cannot delete sample type. It is used in $usage_count sample(s)."]);
        exit;
    }
    
    // Delete sample type
    $stmt = $pdo->prepare("DELETE FROM sample_types WHERE id = ?");
    $stmt->execute([$id]);
    
    // Log the action
    $audit_stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (?, 'DELETE', 'SAMPLE_TYPE', ?, ?, ?)");
    $audit_stmt->execute([
        $_SESSION['user_id'],
        $id,
        "Deleted sample type: " . $sample_type['name'],
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Sample type deleted successfully'
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Delete sample type error: ' . $e->getMessage());
}
?>

