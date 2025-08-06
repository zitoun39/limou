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
    // Get consumption records with optional filters
    $where_conditions = [];
    $params = [];
    
    if (isset($_GET['chemical_id']) && !empty($_GET['chemical_id'])) {
        $chemical_id = filter_var($_GET['chemical_id'], FILTER_VALIDATE_INT);
        if ($chemical_id) {
            $where_conditions[] = "c.chemical_id = ?";
            $params[] = $chemical_id;
        }
    }
    
    if (isset($_GET['sample_id']) && !empty($_GET['sample_id'])) {
        $sample_id = filter_var($_GET['sample_id'], FILTER_VALIDATE_INT);
        if ($sample_id) {
            $where_conditions[] = "c.sample_id = ?";
            $params[] = $sample_id;
        }
    }
    
    if (isset($_GET['date_from']) && !empty($_GET['date_from'])) {
        $where_conditions[] = "DATE(c.consumption_date) >= ?";
        $params[] = $_GET['date_from'];
    }
    
    if (isset($_GET['date_to']) && !empty($_GET['date_to'])) {
        $where_conditions[] = "DATE(c.consumption_date) <= ?";
        $params[] = $_GET['date_to'];
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    $stmt = $pdo->prepare("SELECT c.*, 
                                  ch.name as chemical_name, 
                                  ch.unit as chemical_unit,
                                  s.sample_code,
                                  u.name as user_name
                           FROM consumption c
                           LEFT JOIN chemicals ch ON c.chemical_id = ch.id
                           LEFT JOIN samples s ON c.sample_id = s.id
                           LEFT JOIN users u ON c.user_id = u.id
                           $where_clause
                           ORDER BY c.consumption_date DESC
                           LIMIT 100");
    $stmt->execute($params);
    $consumption = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'consumption' => $consumption
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Get consumption error: ' . $e->getMessage());
}
?>

