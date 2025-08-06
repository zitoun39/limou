<?php
require_once '../includes/header.php';
require_once '../includes/db_connection.php';

// Get sample types and users for dropdowns
try {
    $sample_types = $pdo->query("SELECT id, name FROM sample_types ORDER BY name")->fetchAll();
    $users = $pdo->query("SELECT id, name FROM users WHERE active = 1 ORDER BY name")->fetchAll();
} catch (PDOException $e) {
    $sample_types = [];
    $users = [];
}
?>

<div class="row">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">لوحة التحكم</a></li>
                <li class="breadcrumb-item active">إضافة عينة جديدة</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">إضافة عينة جديدة</h5>
            </div>
            <div class="card-body">
                <div id="alert-container"></div>
                
                <form id="sampleForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="sample_type_id" class="form-label">نوع العينة *</label>
                            <select class="form-select" id="sample_type_id" name="sample_type_id" required>
                                <option value="">اختر نوع العينة</option>
                                <?php foreach ($sample_types as $type): ?>
                                    <option value="<?php echo $type['id']; ?>"><?php echo htmlspecialchars($type['name']); ?></option>
                                <?php endforeach; ?>
                                <option value="custom">مخصص</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3" id="custom_sample_type_container" style="display: none;">
                            <label for="custom_sample_type" class="form-label">نوع العينة المخصص *</label>
                            <input type="text" class="form-control" id="custom_sample_type" name="custom_sample_type" placeholder="أدخل نوع العينة الجديد">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="location" class="form-label">موقع العينة *</label>
                        <textarea class="form-control" id="location" name="location" rows="2" required placeholder="أدخل موقع جمع العينة"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="collection_date" class="form-label">تاريخ الجمع *</label>
                            <input type="date" class="form-control" id="collection_date" name="collection_date" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="collection_time" class="form-label">وقت الجمع</label>
                            <input type="time" class="form-control" id="collection_time" name="collection_time">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="received_date" class="form-label">تاريخ الاستلام</label>
                            <input type="date" class="form-control" id="received_date" name="received_date">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="collected_by" class="form-label">جامع العينة</label>
                            <select class="form-select" id="collected_by" name="collected_by">
                                <option value="">اختر جامع العينة</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="priority" class="form-label">الأولوية</label>
                            <select class="form-select" id="priority" name="priority">
                                <option value="عادية">عادية</option>
                                <option value="عاجلة">عاجلة</option>
                                <option value="طارئة">طارئة</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="analysis_request_date" class="form-label">تاريخ طلب التحليل</label>
                            <input type="date" class="form-control" id="analysis_request_date" name="analysis_request_date">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="notes" class="form-label">ملاحظات</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="أي ملاحظات إضافية"></textarea>
                    </div>
                    
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="dashboard.php" class="btn btn-secondary me-md-2">إلغاء</a>
                        <button type="submit" class="btn btn-primary">حفظ العينة</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Set default dates
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('collection_date').value = today;
    document.getElementById('received_date').value = today;
    document.getElementById('analysis_request_date').value = today;
    
    // Handle sample type selection
    document.getElementById('sample_type_id').addEventListener('change', function() {
        const customContainer = document.getElementById('custom_sample_type_container');
        const customInput = document.getElementById('custom_sample_type');
        
        if (this.value === 'custom') {
            customContainer.style.display = 'block';
            customInput.required = true;
        } else {
            customContainer.style.display = 'none';
            customInput.required = false;
            customInput.value = '';
        }
    });
    
    // Handle form submission
    document.getElementById('sampleForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Custom validation for sample type
        const sampleTypeSelect = document.getElementById('sample_type_id');
        const customSampleType = document.getElementById('custom_sample_type');
        
        if (sampleTypeSelect.value === 'custom' && !customSampleType.value.trim()) {
            LIMS.showAlert('يرجى إدخال نوع العينة المخصص', 'danger');
            return;
        }
        
        if (!LIMS.validateForm(this)) {
            LIMS.showAlert('يرجى ملء جميع الحقول المطلوبة', 'danger');
            return;
        }
        
        const formData = new FormData(this);
        const data = Object.fromEntries(formData.entries());
        
        // Handle custom sample type
        if (data.sample_type_id === 'custom') {
            data.custom_sample_type_name = data.custom_sample_type;
        }
        
        try {
            const result = await LIMS.apiRequest('/lims_system/requests/add_sample.php', {
                method: 'POST',
                body: JSON.stringify(data)
            });
            
            if (result.success) {
                LIMS.showAlert('تم حفظ العينة بنجاح', 'success');
                setTimeout(() => {
                    window.location.href = 'sample_list.php';
                }, 1500);
            } else {
                LIMS.showAlert(result.message || 'خطأ في حفظ العينة', 'danger');
            }
        } catch (error) {
            LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>

