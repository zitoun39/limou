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
    // Check if requesting a single water type
    if (isset($_GET['id'])) {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            exit;
        }
        
        $stmt = $pdo->prepare("SELECT wt.*, st.name as sample_type_name 
                              FROM water_types wt 
                              LEFT JOIN sample_types st ON wt.sample_type_id = st.id 
                              WHERE wt.id = ?");
        $stmt->execute([$id]);
        $water_type = $stmt->fetch();
        
        if (!$water_type) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Water type not found']);
            exit;
        }
        
        echo json_encode([
            'success' => true,
            'water_type' => $water_type
        ]);
    } else {
        // Get all water types
        $stmt = $pdo->query("SELECT wt.*, st.name as sample_type_name 
                            FROM water_types wt 
                            LEFT JOIN sample_types st ON wt.sample_type_id = st.id 
                            ORDER BY wt.name");
        $water_types = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'water_types' => $water_types
        ]);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Get water types error: ' . $e->getMessage());
}
?>

