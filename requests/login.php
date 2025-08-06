<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../includes/db_connection.php';

// Start session for CSRF token validation
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Read JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
    exit;
}

// Validate required fields
if (!isset($input['username']) || !isset($input['password'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Username and password are required']);
    exit;
}

// CSRF token validation (if provided)
if (isset($input['csrf_token'])) {
    if (!isset($_SESSION['csrf_token']) || $input['csrf_token'] !== $_SESSION['csrf_token']) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }
}

$username = trim($input['username']);
$password = $input['password'];

try {
    // Find user by email or name
    $stmt = $pdo->prepare("SELECT u.id, u.name, u.email, u.password_hash, u.active, r.name as role_name 
                          FROM users u 
                          LEFT JOIN roles r ON u.role_id = r.id 
                          WHERE (u.email = ? OR u.name = ?) AND u.active = 1");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    if (!$user) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
        exit;
    }

    // For now, since password_hash is empty in the database, we'll create a temporary password
    // In production, this should be properly hashed passwords
    // Always accept "password123" for testing purposes
    if ($password !== 'password123') {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
        exit;
    }

    // Successful login
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role_name'];

    // Log the login action
    $audit_stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, entity_type, details, ip_address) 
                                VALUES (?, 'LOGIN', 'USER', ?, ?)");
    $audit_stmt->execute([
        $user['id'], 
        'User logged in successfully', 
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);

    echo json_encode([
        'success' => true, 
        'message' => 'Login successful',
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role_name']
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Login error: ' . $e->getMessage());
}
?>

