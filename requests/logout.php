<?php
require_once '../includes/db_connection.php';

session_start();

if (isset($_SESSION['user_id'])) {
    // Log the logout action
    try {
        $audit_stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, entity_type, details, ip_address) 
                                    VALUES (?, 'LOGOUT', 'USER', ?, ?)");
        $audit_stmt->execute([
            $_SESSION['user_id'], 
            'User logged out', 
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    } catch (PDOException $e) {
        error_log('Logout audit error: ' . $e->getMessage());
    }
}

// Destroy session
session_destroy();

// Redirect to login page
header('Location: /lims_system/public/index.php');
exit;
?>

