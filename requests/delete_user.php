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

// Prevent users from deleting themselves
if ($id == $_SESSION['user_id']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Cannot delete your own account']);
    exit;
}

try {
    // Check if user exists and get details
    $check_stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
    $check_stmt->execute([$id]);
    $user = $check_stmt->fetch();
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    // Check if user has associated records
    $tables_to_check = [
        'samples' => ['collected_by', 'analyst_id'],
        'results' => ['analyst_id'],
        'consumption' => ['user_id'],
        'audit_log' => ['user_id']
    ];
    
    $has_records = false;
    $record_details = [];
    
    foreach ($tables_to_check as $table => $columns) {
        foreach ($columns as $column) {
            $count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM $table WHERE $column = ?");
            $count_stmt->execute([$id]);
            $count = $count_stmt->fetch()['count'];
            
            if ($count > 0) {
                $has_records = true;
                $record_details[] = "$count records in $table";
            }
        }
    }
    
    if ($has_records) {
        http_response_code(400);
        echo json_encode([
            'success' => false, 
            'message' => 'Cannot delete user. User has associated records: ' . implode(', ', $record_details)
        ]);
        exit;
    }
    
    // Delete user
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);
    
    // Log the action
    $audit_stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (?, 'DELETE', 'USER', ?, ?, ?)");
    $audit_stmt->execute([
        $_SESSION['user_id'],
        $id,
        "Deleted user: " . $user['name'] . " (" . $user['email'] . ")",
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'User deleted successfully'
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Delete user error: ' . $e->getMessage());
}
?>

