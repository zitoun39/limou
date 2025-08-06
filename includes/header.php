<?php
// Security settings for session cookies
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => false, // Set to true in production with HTTPS
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) && basename($_SERVER['PHP_SELF']) !== 'index.php') {
    header('Location: /lims_system/public/index.php');
    exit;
}

// Security headers
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self';");

// In production, add HSTS header:
// header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام إدارة المختبر - LIMS</title>
    <link rel="stylesheet" href="/lims_system/public/assets/css/style.css">
   <link rel="stylesheet" href="/lims_system/assets/css/bootstrap.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="/lims_system/public/index.php">نظام إدارة المختبر</a>
            <?php if (isset($_SESSION['user_id'])): ?>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">مرحباً، <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'المستخدم'); ?></span>
                <a class="nav-link" href="/lims_system/requests/logout.php">تسجيل الخروج</a>
            </div>
            <?php endif; ?>
        </div>
    </nav>
    <main class="container mt-4">

