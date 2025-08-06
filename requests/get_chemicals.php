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
    // Check if requesting a single chemical
    if (isset($_GET['id'])) {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            exit;
        }
        
        $stmt = $pdo->prepare("SELECT * FROM chemicals WHERE id = ?");
        $stmt->execute([$id]);
        $chemical = $stmt->fetch();
        
        if (!$chemical) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Chemical not found']);
            exit;
        }
        
        echo json_encode([
            'success' => true,
            'chemical' => $chemical
        ]);
    } else {
        // Get all chemicals with optional filters
        $where_conditions = [];
        $params = [];
        
        // Search filter
        if (isset($_GET['search']) && !empty($_GET['search'])) {
            $search = '%' . trim($_GET['search']) . '%';
            $where_conditions[] = "(name LIKE ? OR cas_number LIKE ? OR supplier LIKE ?)";
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }
        
        // Status filter
        if (isset($_GET['status']) && !empty($_GET['status'])) {
            $status = $_GET['status'];
            switch ($status) {
                case 'expired':
                    $where_conditions[] = "expiry_date < CURDATE()";
                    break;
                case 'expiring_soon':
                    $where_conditions[] = "expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
                    break;
                case 'low_stock':
                    $where_conditions[] = "minimum_stock IS NOT NULL AND quantity <= minimum_stock";
                    break;
                case 'available':
                    $where_conditions[] = "(expiry_date IS NULL OR expiry_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY)) AND (minimum_stock IS NULL OR quantity > minimum_stock)";
                    break;
            }
        }
        
        $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
        
        $stmt = $pdo->prepare("SELECT * FROM chemicals $where_clause ORDER BY name");
        $stmt->execute($params);
        $chemicals = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'chemicals' => $chemicals
        ]);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Get chemicals error: ' . $e->getMessage());
}
?>

