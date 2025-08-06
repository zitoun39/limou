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
    // Check if requesting a single standard
    if (isset($_GET['id'])) {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            exit;
        }
        
        $stmt = $pdo->prepare("SELECT s.*, wt.name as water_type_name, t.name as test_name 
                              FROM standards s 
                              LEFT JOIN water_types wt ON s.water_type_id = wt.id 
                              LEFT JOIN tests t ON s.test_id = t.id 
                              WHERE s.id = ?");
        $stmt->execute([$id]);
        $standard = $stmt->fetch();
        
        if (!$standard) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Standard not found']);
            exit;
        }
        
        echo json_encode([
            'success' => true,
            'standard' => $standard
        ]);
    } else {
        // Get all standards with optional filters
        $where_conditions = [];
        $params = [];
        
        if (isset($_GET['water_type_id']) && !empty($_GET['water_type_id'])) {
            $water_type_id = filter_var($_GET['water_type_id'], FILTER_VALIDATE_INT);
            if ($water_type_id) {
                $where_conditions[] = "s.water_type_id = ?";
                $params[] = $water_type_id;
            }
        }
        
        if (isset($_GET['test_id']) && !empty($_GET['test_id'])) {
            $test_id = filter_var($_GET['test_id'], FILTER_VALIDATE_INT);
            if ($test_id) {
                $where_conditions[] = "s.test_id = ?";
                $params[] = $test_id;
            }
        }
        
        $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
        
        $stmt = $pdo->prepare("SELECT s.*, wt.name as water_type_name, t.name as test_name 
                              FROM standards s 
                              LEFT JOIN water_types wt ON s.water_type_id = wt.id 
                              LEFT JOIN tests t ON s.test_id = t.id 
                              $where_clause 
                              ORDER BY wt.name, t.name");
        $stmt->execute($params);
        $standards = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'standards' => $standards
        ]);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Get standards error: ' . $e->getMessage());
}
?>

