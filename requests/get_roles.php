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
    // Check if requesting a single role
    if (isset($_GET['id'])) {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            exit;
        }
        
        $stmt = $pdo->prepare("SELECT * FROM roles WHERE id = ?");
        $stmt->execute([$id]);
        $role = $stmt->fetch();
        
        if (!$role) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Role not found']);
            exit;
        }
        
        // Get role permissions
        $perm_stmt = $pdo->prepare("SELECT p.id, p.name, p.description, p.module 
                                   FROM permissions p 
                                   JOIN role_permissions rp ON p.id = rp.permission_id 
                                   WHERE rp.role_id = ? 
                                   ORDER BY p.module, p.name");
        $perm_stmt->execute([$id]);
        $permissions = $perm_stmt->fetchAll();
        
        $role['permissions'] = $permissions;
        
        echo json_encode([
            'success' => true,
            'role' => $role
        ]);
    } else {
        // Get all roles
        $stmt = $pdo->query("SELECT r.*, COUNT(u.id) as user_count 
                            FROM roles r 
                            LEFT JOIN users u ON r.id = u.role_id 
                            GROUP BY r.id 
                            ORDER BY r.name");
        $roles = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'roles' => $roles
        ]);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Get roles error: ' . $e->getMessage());
}
?>

