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
    // Check if requesting a single test
    if (isset($_GET['id'])) {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            exit;
        }
        
        $stmt = $pdo->prepare("SELECT * FROM tests WHERE id = ?");
        $stmt->execute([$id]);
        $test = $stmt->fetch();
        
        if (!$test) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Test not found']);
            exit;
        }
        
        echo json_encode([
            'success' => true,
            'test' => $test
        ]);
    } else {
        // Get all tests
        $active_only = isset($_GET['active_only']) && $_GET['active_only'] === '1';
        $where_clause = $active_only ? 'WHERE active = 1' : '';
        
        $stmt = $pdo->query("SELECT * FROM tests $where_clause ORDER BY name");
        $tests = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'tests' => $tests
        ]);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Get tests error: ' . $e->getMessage());
}
?>

