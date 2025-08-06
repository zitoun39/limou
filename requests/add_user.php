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
$required_fields = ['name', 'email', 'password', 'role_id'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty(trim($input[$field]))) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Field $field is required"]);
        exit;
    }
}

$name = trim($input['name']);
$email = trim($input['email']);
$password = $input['password'];
$role_id = filter_var($input['role_id'], FILTER_VALIDATE_INT);
$phone = isset($input['phone']) ? trim($input['phone']) : null;
$department = isset($input['department']) ? trim($input['department']) : null;
$notes = isset($input['notes']) ? trim($input['notes']) : null;
$active = isset($input['active']) ? intval($input['active']) : 1;

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

// Validate password length
if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters long']);
    exit;
}

// Validate role_id
if (!$role_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid role ID']);
    exit;
}

try {
    // Check if role exists
    $role_stmt = $pdo->prepare("SELECT id FROM roles WHERE id = ?");
    $role_stmt->execute([$role_id]);
    if (!$role_stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Role not found']);
        exit;
    }
    
    // Check if email already exists
    $email_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $email_stmt->execute([$email]);
    if ($email_stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Email already exists']);
        exit;
    }
    
    // Hash password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert new user
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role_id, phone, department, notes, active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $email, $password_hash, $role_id, $phone, $department, $notes, $active]);
    
    $user_id = $pdo->lastInsertId();
    
    // Log the action
    $audit_stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (?, 'CREATE', 'USER', ?, ?, ?)");
    $audit_stmt->execute([
        $_SESSION['user_id'],
        $user_id,
        "Created user: $name ($email)",
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'User created successfully',
        'user_id' => $user_id
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Add user error: ' . $e->getMessage());
}
?>

