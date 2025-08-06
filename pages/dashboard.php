<?php
require_once '../includes/header.php';
require_once '../includes/db_connection.php';

// Get some basic statistics
try {
    $stats = [];
    
    // Total samples
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM samples");
    $stats['total_samples'] = $stmt->fetch()['total'];
    
    // Pending samples
    $stmt = $pdo->query("SELECT COUNT(*) as pending FROM samples WHERE status = 'جديدة'");
    $stats['pending_samples'] = $stmt->fetch()['pending'];
    
    // Total tests
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tests WHERE active = 1");
    $stats['total_tests'] = $stmt->fetch()['total'];
    
    // Total chemicals
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM chemicals");
    $stats['total_chemicals'] = $stmt->fetch()['total'];
    
} catch (PDOException $e) {
    $stats = ['total_samples' => 0, 'pending_samples' => 0, 'total_tests' => 0, 'total_chemicals' => 0];
}
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="display-4 text-center mb-3">لوحة التحكم</h1>
            <p class="lead text-center text-muted">مرحباً بك في نظام إدارة المختبر</p>
        </div>
    </div>

    <!-- Statistics Cards Section -->
    <div class="row justify-content-center mb-5">
        <div class="col-md-3 col-sm-6 mb-4">
            <div class="card shadow-sm border-primary h-100">
                <div class="card-body text-center">
                    <h5 class="card-title text-primary display-3 fw-bold"><?php echo $stats['total_samples']; ?></h5>
                    <p class="card-text fs-5">إجمالي العينات</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-4">
            <div class="card shadow-sm border-warning h-100">
                <div class="card-body text-center">
                    <h5 class="card-title text-warning display-3 fw-bold"><?php echo $stats['pending_samples']; ?></h5>
                    <p class="card-text fs-5">العينات المعلقة</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-4">
            <div class="card shadow-sm border-info h-100">
                <div class="card-body text-center">
                    <h5 class="card-title text-info display-3 fw-bold"><?php echo $stats['total_tests']; ?></h5>
                    <p class="card-text fs-5">إجمالي الاختبارات</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-4">
            <div class="card shadow-sm border-success h-100">
                <div class="card-body text-center">
                    <h5 class="card-title text-success display-3 fw-bold"><?php echo $stats['total_chemicals']; ?></h5>
                    <p class="card-text fs-5">المواد الكيميائية</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section (Placeholders) -->
    <div class="row mb-5">
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-light">
                    <h5 class="card-title mb-0">توزيع العينات حسب الحالة</h5>
                </div>
                <div class="card-body">
                    <canvas id="sampleStatusChart"></canvas>
                    <p class="text-muted text-center mt-3">سيتم عرض رسم بياني لتوزيع العينات هنا.</p>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-light">
                    <h5 class="card-title mb-0">استخدام المواد الكيميائية</h5>
                </div>
                <div class="card-body">
                    <canvas id="chemicalUsageChart"></canvas>
                    <p class="text-muted text-center mt-3">سيتم عرض رسم بياني لاستخدام المواد الكيميائية هنا.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions Section -->
    <div class="row justify-content-center">
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">إدارة العينات</h5>
                </div>
                <div class="card-body d-flex flex-column justify-content-between">
                    <p class="card-text">إضافة وإدارة عينات المياه والتحاليل</p>
                    <div class="mt-auto">
                        <a href="sample_form.php" class="btn btn-primary w-100 mb-2">إضافة عينة جديدة</a>
                        <a href="sample_list.php" class="btn btn-outline-primary w-100">عرض العينات</a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">إدخال النتائج</h5>
                </div>
                <div class="card-body d-flex flex-column justify-content-between">
                    <p class="card-text">إدخال وإدارة نتائج التحاليل</p>
                    <div class="mt-auto">
                        <a href="result_entry.php" class="btn btn-success w-100">إدخال النتائج</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-info text-white">
                    <h5 class="card-title mb-0">المواد الكيميائية والمعايير</h5>
                </div>
                <div class="card-body d-flex flex-column justify-content-between">
                    <p class="card-text">إدارة مخزون المواد الكيميائية ومعايير الجودة</p>
                    <div class="mt-auto">
                        <a href="chemicals.php" class="btn btn-info w-100 mb-2">إدارة المواد</a>
                        <a href="standards.php" class="btn btn-outline-info w-100">إدارة المعايير</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-secondary text-white">
                    <h5 class="card-title mb-0">إدارة المستخدمين</h5>
                </div>
                <div class="card-body d-flex flex-column justify-content-between">
                    <p class="card-text">إدارة المستخدمين والصلاحيات</p>
                    <div class="mt-auto">
                        <a href="users.php" class="btn btn-secondary w-100">إدارة المستخدمين</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<!-- Optional: Include Chart.js for future use -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Placeholder for chart rendering logic
    // When data is available, you can use Chart.js to render charts here
    // Example:
    /*
    const sampleStatusCtx = document.getElementById('sampleStatusChart').getContext('2d');
    new Chart(sampleStatusCtx, {
        type: 'bar',
        data: {
            labels: ['جديدة', 'قيد المعالجة', 'مكتملة'],
            datasets: [{
                label: 'عدد العينات',
                data: [<?php echo $stats['pending_samples']; ?>, 0, <?php echo $stats['total_samples'] - $stats['pending_samples']; ?>], // Example data
                backgroundColor: [
                    'rgba(255, 193, 7, 0.6)',
                    'rgba(23, 162, 184, 0.6)',
                    'rgba(40, 167, 69, 0.6)'
                ],
                borderColor: [
                    'rgba(255, 193, 7, 1)',
                    'rgba(23, 162, 184, 1)',
                    'rgba(40, 167, 69, 1)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
    */
</script>


