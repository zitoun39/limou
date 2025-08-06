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
    // Get parameters
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = 10; // Items per page
    $offset = ($page - 1) * $limit;
    
    $search = trim($_GET['search'] ?? '');
    $status = trim($_GET['status'] ?? '');
    $priority = trim($_GET['priority'] ?? '');
    
    // Build WHERE clause
    $where_conditions = [];
    $params = [];
    
    if (!empty($search)) {
        $where_conditions[] = "(s.sample_code LIKE ? OR s.location LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($status)) {
        $where_conditions[] = "s.status = ?";
        $params[] = $status;
    }
    
    if (!empty($priority)) {
        $where_conditions[] = "s.priority = ?";
        $params[] = $priority;
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // Get total count
    $count_sql = "SELECT COUNT(*) as total 
                  FROM samples s 
                  LEFT JOIN sample_types st ON s.sample_type_id = st.id 
                  LEFT JOIN water_types wt ON s.water_type_id = wt.id 
                  $where_clause";
    
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);
    $total_records = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_records / $limit);
    
    // Get samples
    $sql = "SELECT s.*, 
                   st.name as sample_type_name, 
                   wt.name as water_type_name,
                   u1.name as collected_by_name,
                   u2.name as analyst_name
            FROM samples s 
            LEFT JOIN sample_types st ON s.sample_type_id = st.id 
            LEFT JOIN water_types wt ON s.water_type_id = wt.id 
            LEFT JOIN users u1 ON s.collected_by = u1.id
            LEFT JOIN users u2 ON s.analyst_id = u2.id
            $where_clause 
            ORDER BY s.created_at DESC 
            LIMIT $limit OFFSET $offset";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $samples = $stmt->fetchAll();
    
    // Format the data
    $formatted_samples = array_map(function($sample) {
        return [
            'id' => $sample['id'],
            'sample_code' => $sample['sample_code'],
            'sample_type_name' => $sample['sample_type_name'],
            'water_type_name' => $sample['water_type_name'],
            'location' => $sample['location'],
            'collection_date' => $sample['collection_date'],
            'collection_time' => $sample['collection_time'],
            'received_date' => $sample['received_date'],
            'collected_by_name' => $sample['collected_by_name'],
            'analyst_name' => $sample['analyst_name'],
            'analysis_request_date' => $sample['analysis_request_date'],
            'priority' => $sample['priority'],
            'status' => $sample['status'],
            'notes' => $sample['notes'],
            'created_at' => $sample['created_at'],
            'updated_at' => $sample['updated_at']
        ];
    }, $samples);
    
    echo json_encode([
        'success' => true,
        'samples' => $formatted_samples,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $total_pages,
            'total_records' => $total_records,
            'per_page' => $limit
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Get samples error: ' . $e->getMessage());
}
?>

