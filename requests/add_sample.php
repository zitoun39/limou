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

// Read input data (JSON or POST)
$input = null;
if (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
    $input = json_decode(file_get_contents('php://input'), true);
} else {
    $input = $_POST;
}

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid input data']);
    exit;
}

// CSRF token validation
if (!isset($input['csrf_token']) || $input['csrf_token'] !== $_SESSION['csrf_token']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

// Validate required fields
$required_fields = ['sample_type_id', 'water_type_id', 'location', 'collection_date'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty(trim($input[$field]))) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Field $field is required"]);
        exit;
    }
}

// Sanitize and validate data
$sample_type_id = filter_var($input['sample_type_id'], FILTER_VALIDATE_INT);
$water_type_id = filter_var($input['water_type_id'], FILTER_VALIDATE_INT);
$location = trim($input['location']);
$collection_date = $input['collection_date'];
$collection_time = !empty($input['collection_time']) ? $input['collection_time'] : null;
$received_date = !empty($input['received_date']) ? $input['received_date'] : null;
$collected_by = !empty($input['collected_by']) ? filter_var($input['collected_by'], FILTER_VALIDATE_INT) : null;
$priority = !empty($input['priority']) ? trim($input['priority']) : 'عادية';
$analysis_request_date = !empty($input['analysis_request_date']) ? $input['analysis_request_date'] : null;
$notes = !empty($input['notes']) ? trim($input['notes']) : null;

if (!$sample_type_id || !$water_type_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid sample type or water type']);
    exit;
}

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $collection_date)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid collection date format']);
    exit;
}

try {
    // Generate sample code
    $sample_type_stmt = $pdo->prepare("SELECT code_prefix FROM sample_types WHERE id = ?");
    $sample_type_stmt->execute([$sample_type_id]);
    $sample_type = $sample_type_stmt->fetch();
    
    $prefix = $sample_type ? $sample_type['code_prefix'] : 'SP';
    $date_part = date('Ymd');
    
    // Get next sequence number for today
    $seq_stmt = $pdo->prepare("SELECT COUNT(*) + 1 as next_seq FROM samples WHERE DATE(created_at) = CURDATE()");
    $seq_stmt->execute();
    $sequence = str_pad($seq_stmt->fetch()['next_seq'], 3, '0', STR_PAD_LEFT);
    
    $sample_code = $prefix . '-' . $date_part . '-' . $sequence;
    
    // Prepare data for insertion
    $data = [
        'sample_code' => $sample_code,
        'sample_type_id' => $sample_type_id,
        'water_type_id' => $water_type_id,
        'location' => $location,
        'collection_date' => $collection_date,
        'collection_time' => $collection_time,
        'received_date' => $received_date,
        'collected_by' => $collected_by,
        'analyst_id' => $_SESSION['user_id'], // Current user as analyst
        'analysis_request_date' => $analysis_request_date,
        'priority' => $priority,
        'notes' => $notes,
        'status' => 'جديدة'
    ];
    
    // Insert sample
    $sql = "INSERT INTO samples (sample_code, sample_type_id, water_type_id, location, collection_date, 
            collection_time, received_date, collected_by, analyst_id, analysis_request_date, 
            priority, notes, status) 
            VALUES (:sample_code, :sample_type_id, :water_type_id, :location, :collection_date, 
            :collection_time, :received_date, :collected_by, :analyst_id, :analysis_request_date, 
            :priority, :notes, :status)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($data);
    
    $sample_id = $pdo->lastInsertId();
    
    // Log the action in audit_log
    $audit_stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, entity_type, entity_id, details, ip_address) 
                                VALUES (?, 'CREATE', 'SAMPLE', ?, ?, ?)");
    $audit_stmt->execute([
        $_SESSION['user_id'],
        $sample_id,
        "Created new sample: $sample_code",
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'تم حفظ العينة',
        'sample_id' => $sample_id,
        'sample_code' => $sample_code
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Add sample error: ' . $e->getMessage());
}
?>

