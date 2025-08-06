<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../includes/db_connection.php';

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Check if requesting a single user
    if (isset($_GET['id'])) {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            exit;
        }
        
        $stmt = $pdo->prepare("SELECT u.*, r.name as role_name 
                              FROM users u 
                              LEFT JOIN roles r ON u.role_id = r.id 
                              WHERE u.id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'User not found']);
            exit;
        }
        
        // Remove password hash from response
        unset($user['password_hash']);
        
        echo json_encode([
            'success' => true,
            'user' => $user
        ]);
    } else {
        // Get all users with optional filters
        $where_conditions = [];
        $params = [];
        
        // Search filter
        if (isset($_GET['search']) && !empty($_GET['search'])) {
            $search = '%' . trim($_GET['search']) . '%';
            $where_conditions[] = "(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }
        
        // Role filter
        if (isset($_GET['role_id']) && !empty($_GET['role_id'])) {
            $role_id = filter_var($_GET['role_id'], FILTER_VALIDATE_INT);
            if ($role_id) {
                $where_conditions[] = "u.role_id = ?";
                $params[] = $role_id;
            }
        }
        
        // Active status filter
        if (isset($_GET['active']) && $_GET['active'] !== '') {
            $active = filter_var($_GET['active'], FILTER_VALIDATE_INT);
            $where_conditions[] = "u.active = ?";
            $params[] = $active;
        }
        
        $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
        
        $stmt = $pdo->prepare("SELECT u.id, u.name, u.email, u.phone, u.department, u.active, u.created_at, u.updated_at, r.name as role_name 
                              FROM users u 
                              LEFT JOIN roles r ON u.role_id = r.id 
                              $where_clause 
                              ORDER BY u.name");
        $stmt->execute($params);
        $users = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'users' => $users
        ]);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Get users error: ' . $e->getMessage());
}
?>

