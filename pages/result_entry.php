<?php
require_once '../includes/header.php';
require_once '../includes/db_connection.php';

$sample_id = isset($_GET['sample_id']) ? intval($_GET['sample_id']) : 0;

if ($sample_id === 0) {
    echo '<div class="alert alert-danger">معرف العينة غير موجود.</div>';
    require_once '../includes/footer.php';
    exit;
}

try {
    // Fetch sample details
    $stmt = $pdo->prepare("SELECT s.sample_code, st.name as sample_type_name, wt.name as water_type_name, s.water_type_id
                            FROM samples s
                            JOIN sample_types st ON s.sample_type_id = st.id
                            JOIN water_types wt ON s.water_type_id = wt.id
                            WHERE s.id = ?");
    $stmt->execute([$sample_id]);
    $sample = $stmt->fetch();

    if (!$sample) {
        echo '<div class="alert alert-danger">العينة غير موجودة.</div>';
        require_once '../includes/footer.php';
        exit;
    }

    // Fetch tests relevant to the water type
    $tests_stmt = $pdo->prepare("SELECT t.id, t.name, t.unit, t.min_value, t.max_value
                                FROM tests t
                                JOIN water_type_tests wtt ON t.id = wtt.test_id
                                WHERE wtt.water_type_id = ? AND t.active = 1
                                ORDER BY t.name");
    $tests_stmt->execute([$sample['water_type_id']]);
    $tests = $tests_stmt->fetchAll();

    // Fetch existing results for this sample
    $existing_results_stmt = $pdo->prepare("SELECT test_id, value, unit FROM results WHERE sample_id = ?");
    $existing_results_stmt->execute([$sample_id]);
    $existing_results = [];
    foreach ($existing_results_stmt->fetchAll() as $res) {
        $existing_results[$res['test_id']] = $res;
    }

} catch (PDOException $e) {
    echo '<div class="alert alert-danger">خطأ في قاعدة البيانات: ' . $e->getMessage() . '</div>';
    require_once '../includes/footer.php';
    exit;
}
?>

<div class="row">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">لوحة التحكم</a></li>
                <li class="breadcrumb-item"><a href="sample_list.php">قائمة العينات</a></li>
                <li class="breadcrumb-item active">إدخال نتائج العينة: <?php echo htmlspecialchars($sample['sample_code']); ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-md-10 mx-auto">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">إدخال نتائج التحاليل للعينة: <?php echo htmlspecialchars($sample['sample_code']); ?></h5>
                <p class="mb-0">نوع العينة: <?php echo htmlspecialchars($sample['sample_type_name']); ?> | نوع المياه: <?php echo htmlspecialchars($sample['water_type_name']); ?></p>
            </div>
            <div class="card-body">
                <div id="alert-container"></div>
                
                <form id="resultEntryForm">
                    <input type="hidden" name="sample_id" value="<?php echo $sample_id; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                    <?php if (empty($tests)): ?>
                        <div class="alert alert-info">لا توجد تحاليل معرفة لهذا النوع من المياه.</div>
                    <?php else: ?>
                        <div class="row mb-3">
                            <div class="col-md-4"><strong>التحليل</strong></div>
                            <div class="col-md-3"><strong>القيمة</strong></div>
                            <div class="col-md-2"><strong>الوحدة</strong></div>
                            <div class="col-md-3"><strong>الملاحظات</strong></div>
                        </div>
                        <?php foreach ($tests as $test): ?>
                            <?php
                                $current_value = $existing_results[$test['id']]['value'] ?? '';
                                $current_unit = $existing_results[$test['id']]['unit'] ?? $test['unit'];
                            ?>
                            <div class="row mb-2 align-items-center">
                                <div class="col-md-4">
                                    <label for="test_<?php echo $test['id']; ?>" class="form-label mb-0">
                                        <?php echo htmlspecialchars($test['name']); ?>
                                        <?php if (!is_null($test['min_value']) && !is_null($test['max_value'])): ?>
                                            <small class="text-muted">(<?php echo $test['min_value']; ?> - <?php echo $test['max_value']; ?> <?php echo htmlspecialchars($test['unit']); ?>)</small>
                                        <?php endif; ?>
                                    </label>
                                </div>
                                <div class="col-md-3">
                                    <input type="text" class="form-control result-value" 
                                           id="test_<?php echo $test['id']; ?>" 
                                           name="results[<?php echo $test['id']; ?>][value]" 
                                           data-min="<?php echo $test['min_value']; ?>" 
                                           data-max="<?php echo $test['max_value']; ?>" 
                                           value="<?php echo htmlspecialchars($current_value); ?>">
                                </div>
                                <div class="col-md-2">
                                    <input type="text" class="form-control" 
                                           name="results[<?php echo $test['id']; ?>][unit]" 
                                           value="<?php echo htmlspecialchars($current_unit); ?>">
                                </div>
                                <div class="col-md-3">
                                    <textarea class="form-control" name="results[<?php echo $test['id']; ?>][notes]" rows="1"></textarea>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                        <a href="sample_list.php" class="btn btn-secondary me-md-2">إلغاء</a>
                        <button type="submit" class="btn btn-primary">حفظ النتائج</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const resultEntryForm = document.getElementById('resultEntryForm');
    const resultValueInputs = document.querySelectorAll('.result-value');

    resultValueInputs.forEach(input => {
        input.addEventListener('input', function() {
            const value = parseFloat(this.value);
            const min = parseFloat(this.dataset.min);
            const max = parseFloat(this.dataset.max);

            if (!isNaN(value) && !isNaN(min) && !isNaN(max)) {
                if (value >= min && value <= max) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                } else {
                    this.classList.remove('is-valid');
                    this.classList.add('is-invalid');
                }
            } else {
                this.classList.remove('is-valid', 'is-invalid');
            }
        });
        // Trigger initial check for existing values
        input.dispatchEvent(new Event('input'));
    });

    resultEntryForm.addEventListener('submit', async function(e) {
        e.preventDefault();

        const formData = new FormData(this);
        const data = {};
        for (let [key, value] of formData.entries()) {
            if (key.startsWith('results[')) {
                const match = key.match(/results\[(\d+)\]\[(value|unit|notes)\]/);
                if (match) {
                    const testId = match[1];
                    const field = match[2];
                    if (!data[testId]) {
                        data[testId] = {};
                    }
                    data[testId][field] = value;
                }
            } else {
                data[key] = value;
            }
        }

        try {
            const result = await LIMS.apiRequest('/lims_system/requests/add_result.php', {
                method: 'POST',
                body: JSON.stringify(data)
            });

            if (result.success) {
                LIMS.showAlert('تم حفظ النتائج بنجاح', 'success');
                // Optionally redirect or update UI
            } else {
                LIMS.showAlert(result.message || 'خطأ في حفظ النتائج', 'danger');
            }
        } catch (error) {
            LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
            console.error('Error:', error);
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>

