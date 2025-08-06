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
$required_fields = ['id', 'name', 'email', 'role_id'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty(trim($input[$field]))) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Field $field is required"]);
        exit;
    }
}

$id = filter_var($input['id'], FILTER_VALIDATE_INT);
$name = trim($input['name']);
$email = trim($input['email']);
$password = isset($input['password']) && !empty($input['password']) ? $input['password'] : null;
$role_id = filter_var($input['role_id'], FILTER_VALIDATE_INT);
$phone = isset($input['phone']) ? trim($input['phone']) : null;
$department = isset($input['department']) ? trim($input['department']) : null;
$notes = isset($input['notes']) ? trim($input['notes']) : null;
$active = isset($input['active']) ? intval($input['active']) : 1;

// Validate IDs
if (!$id || !$role_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid user ID or role ID']);
    exit;
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

// Validate password length if provided
if ($password && strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters long']);
    exit;
}

try {
    // Check if user exists
    $user_stmt = $pdo->prepare("SELECT id, email FROM users WHERE id = ?");
    $user_stmt->execute([$id]);
    $existing_user = $user_stmt->fetch();
    
    if (!$existing_user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    // Check if role exists
    $role_stmt = $pdo->prepare("SELECT id FROM roles WHERE id = ?");
    $role_stmt->execute([$role_id]);
    if (!$role_stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Role not found']);
        exit;
    }
    
    // Check if email already exists (excluding current user)
    $email_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $email_stmt->execute([$email, $id]);
    if ($email_stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Email already exists']);
        exit;
    }
    
    // Prepare update query
    if ($password) {
        // Update with new password
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, password_hash = ?, role_id = ?, phone = ?, department = ?, notes = ?, active = ? WHERE id = ?");
        $stmt->execute([$name, $email, $password_hash, $role_id, $phone, $department, $notes, $active, $id]);
    } else {
        // Update without changing password
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, role_id = ?, phone = ?, department = ?, notes = ?, active = ? WHERE id = ?");
        $stmt->execute([$name, $email, $role_id, $phone, $department, $notes, $active, $id]);
    }
    
    // Log the action
    $audit_stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (?, 'UPDATE', 'USER', ?, ?, ?)");
    $audit_stmt->execute([
        $_SESSION['user_id'],
        $id,
        "Updated user: $name ($email)" . ($password ? " (password changed)" : ""),
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'User updated successfully'
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Update user error: ' . $e->getMessage());
}
?>

