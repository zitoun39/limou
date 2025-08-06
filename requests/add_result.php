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
if (!isset($input['sample_id']) || empty($input['sample_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Sample ID is required']);
    exit;
}

$sample_id = filter_var($input['sample_id'], FILTER_VALIDATE_INT);
if (!$sample_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid sample ID']);
    exit;
}

try {
    // Verify sample exists
    $sample_stmt = $pdo->prepare("SELECT id FROM samples WHERE id = ?");
    $sample_stmt->execute([$sample_id]);
    if (!$sample_stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Sample not found']);
        exit;
    }

    $pdo->beginTransaction();
    
    $saved_results = 0;
    
    // Process results data
    if (isset($input['results']) && is_array($input['results'])) {
        foreach ($input['results'] as $test_id => $result_data) {
            $test_id = filter_var($test_id, FILTER_VALIDATE_INT);
            if (!$test_id) continue;
            
            $value = isset($result_data['value']) ? trim($result_data['value']) : '';
            $unit = isset($result_data['unit']) ? trim($result_data['unit']) : '';
            $notes = isset($result_data['notes']) ? trim($result_data['notes']) : '';
            
            // Skip empty values
            if (empty($value)) continue;
            
            // Validate test exists
            $test_stmt = $pdo->prepare("SELECT id, min_value, max_value FROM tests WHERE id = ? AND active = 1");
            $test_stmt->execute([$test_id]);
            $test = $test_stmt->fetch();
            if (!$test) continue;
            
            // Check if value is within range
            $is_within_range = null;
            if (!is_null($test['min_value']) && !is_null($test['max_value']) && is_numeric($value)) {
                $numeric_value = floatval($value);
                $is_within_range = ($numeric_value >= $test['min_value'] && $numeric_value <= $test['max_value']) ? 1 : 0;
            }
            
            // Check if result already exists for this sample and test
            $existing_stmt = $pdo->prepare("SELECT id FROM results WHERE sample_id = ? AND test_id = ?");
            $existing_stmt->execute([$sample_id, $test_id]);
            $existing_result = $existing_stmt->fetch();
            
            if ($existing_result) {
                // Update existing result
                $update_stmt = $pdo->prepare("UPDATE results SET value = ?, unit = ?, is_within_range = ?, notes = ?, analyst_id = ?, test_date = NOW(), updated_at = NOW() WHERE id = ?");
                $update_stmt->execute([$value, $unit, $is_within_range, $notes, $_SESSION['user_id'], $existing_result['id']]);
                
                // Log update action
                $audit_stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (?, 'UPDATE', 'RESULT', ?, ?, ?)");
                $audit_stmt->execute([
                    $_SESSION['user_id'],
                    $existing_result['id'],
                    "Updated result for sample $sample_id, test $test_id: $value $unit",
                    $_SERVER['REMOTE_ADDR'] ?? 'unknown'
                ]);
            } else {
                // Insert new result
                $insert_stmt = $pdo->prepare("INSERT INTO results (sample_id, test_id, value, unit, is_within_range, notes, analyst_id, test_date) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                $insert_stmt->execute([$sample_id, $test_id, $value, $unit, $is_within_range, $notes, $_SESSION['user_id']]);
                
                $result_id = $pdo->lastInsertId();
                
                // Log create action
                $audit_stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (?, 'CREATE', 'RESULT', ?, ?, ?)");
                $audit_stmt->execute([
                    $_SESSION['user_id'],
                    $result_id,
                    "Created result for sample $sample_id, test $test_id: $value $unit",
                    $_SERVER['REMOTE_ADDR'] ?? 'unknown'
                ]);
            }
            
            $saved_results++;
        }
    }
    
    // Update sample status to "قيد التحليل" if results were saved
    if ($saved_results > 0) {
        $status_stmt = $pdo->prepare("UPDATE samples SET status = 'قيد التحليل', updated_at = NOW() WHERE id = ?");
        $status_stmt->execute([$sample_id]);
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => "تم حفظ $saved_results نتيجة بنجاح",
        'saved_results' => $saved_results
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    error_log('Add result error: ' . $e->getMessage());
}
?>

