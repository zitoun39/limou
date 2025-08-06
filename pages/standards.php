<?php
require_once '../includes/header.php';
require_once '../includes/db_connection.php';
?>

<div class="row">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">لوحة التحكم</a></li>
                <li class="breadcrumb-item active">إدارة المعايير</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">إدارة المعايير</h5>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#standardModal" onclick="openAddModal()">
                    إضافة معيار جديد
                </button>
            </div>
            <div class="card-body">
                <div id="alert-container"></div>
                
                <!-- Filter by Water Type -->
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label for="waterTypeFilter" class="form-label">فلترة حسب نوع المياه:</label>
                        <select class="form-select" id="waterTypeFilter">
                            <option value="">جميع أنواع المياه</option>
                            <!-- Options will be loaded dynamically -->
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="testFilter" class="form-label">فلترة حسب التحليل:</label>
                        <select class="form-select" id="testFilter">
                            <option value="">جميع التحاليل</option>
                            <!-- Options will be loaded dynamically -->
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button class="btn btn-outline-secondary" onclick="loadStandards()">تحديث</button>
                    </div>
                </div>
                
                <!-- Loading indicator -->
                <div id="loadingIndicator" class="text-center d-none">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">جاري التحميل...</span>
                    </div>
                </div>
                
                <!-- Standards table -->
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>الرقم</th>
                                <th>نوع المياه</th>
                                <th>التحليل</th>
                                <th>الحد الأدنى</th>
                                <th>الحد الأقصى</th>
                                <th>الوحدة</th>
                                <th>الجهة المصدرة</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody id="standardsTableBody">
                            <!-- Data will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Standard Modal -->
<div class="modal fade" id="standardModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">إضافة معيار جديد</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="standardForm">
                    <input type="hidden" id="standardId" name="id">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="water_type_id" class="form-label">نوع المياه *</label>
                            <select class="form-select" id="water_type_id" name="water_type_id" required>
                                <option value="">اختر نوع المياه</option>
                                <!-- Options will be loaded dynamically -->
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="test_id" class="form-label">التحليل *</label>
                            <select class="form-select" id="test_id" name="test_id" required>
                                <option value="">اختر التحليل</option>
                                <!-- Options will be loaded dynamically -->
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="min_value" class="form-label">الحد الأدنى</label>
                            <input type="number" step="any" class="form-control" id="min_value" name="min_value">
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="max_value" class="form-label">الحد الأقصى</label>
                            <input type="number" step="any" class="form-control" id="max_value" name="max_value">
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="unit" class="form-label">الوحدة</label>
                            <input type="text" class="form-control" id="unit" name="unit">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="issuing_body" class="form-label">الجهة المصدرة</label>
                            <input type="text" class="form-control" id="issuing_body" name="issuing_body" placeholder="مثل: WHO, EPA, المواصفات السعودية">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="version" class="form-label">الإصدار</label>
                            <input type="text" class="form-control" id="version" name="version">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="issue_date" class="form-label">تاريخ الإصدار</label>
                            <input type="date" class="form-control" id="issue_date" name="issue_date">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="active" class="form-label">الحالة</label>
                            <select class="form-select" id="active" name="active">
                                <option value="1">نشط</option>
                                <option value="0">غير نشط</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="notes" class="form-label">ملاحظات</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-primary" onclick="saveStandard()">حفظ</button>
            </div>
        </div>
    </div>
</div>

<script>
let waterTypes = [];
let tests = [];

document.addEventListener('DOMContentLoaded', function() {
    loadWaterTypes();
    loadTests();
    loadStandards();
    
    document.getElementById('waterTypeFilter').addEventListener('change', loadStandards);
    document.getElementById('testFilter').addEventListener('change', loadStandards);
});

async function loadWaterTypes() {
    try {
        const response = await fetch('/lims_system/requests/get_water_types.php');
        const data = await response.json();
        
        if (data.success) {
            waterTypes = data.water_types;
            populateWaterTypeSelects();
        }
    } catch (error) {
        console.error('Error loading water types:', error);
    }
}

async function loadTests() {
    try {
        const response = await fetch('/lims_system/requests/get_tests.php');
        const data = await response.json();
        
        if (data.success) {
            tests = data.tests;
            populateTestSelects();
        }
    } catch (error) {
        console.error('Error loading tests:', error);
    }
}

function populateWaterTypeSelects() {
    const selects = ['waterTypeFilter', 'water_type_id'];
    
    selects.forEach(selectId => {
        const select = document.getElementById(selectId);
        const isFilter = selectId === 'waterTypeFilter';
        
        select.innerHTML = isFilter ? '<option value="">جميع أنواع المياه</option>' : '<option value="">اختر نوع المياه</option>';
        
        waterTypes.forEach(type => {
            const option = document.createElement('option');
            option.value = type.id;
            option.textContent = type.name;
            select.appendChild(option);
        });
    });
}

function populateTestSelects() {
    const selects = ['testFilter', 'test_id'];
    
    selects.forEach(selectId => {
        const select = document.getElementById(selectId);
        const isFilter = selectId === 'testFilter';
        
        select.innerHTML = isFilter ? '<option value="">جميع التحاليل</option>' : '<option value="">اختر التحليل</option>';
        
        tests.forEach(test => {
            const option = document.createElement('option');
            option.value = test.id;
            option.textContent = test.name;
            select.appendChild(option);
        });
    });
}

async function loadStandards() {
    const loadingIndicator = document.getElementById('loadingIndicator');
    const tableBody = document.getElementById('standardsTableBody');
    
    loadingIndicator.classList.remove('d-none');
    
    try {
        const waterTypeFilter = document.getElementById('waterTypeFilter').value;
        const testFilter = document.getElementById('testFilter').value;
        
        const params = new URLSearchParams();
        if (waterTypeFilter) params.append('water_type_id', waterTypeFilter);
        if (testFilter) params.append('test_id', testFilter);
        
        const response = await fetch(`/lims_system/requests/get_standards.php?${params}`);
        const data = await response.json();
        
        if (data.success) {
            displayStandards(data.standards);
        } else {
            LIMS.showAlert(data.message || 'خطأ في تحميل البيانات', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    } finally {
        loadingIndicator.classList.add('d-none');
    }
}

function displayStandards(standards) {
    const tableBody = document.getElementById('standardsTableBody');
    
    if (standards.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="9" class="text-center">لا توجد معايير</td></tr>';
        return;
    }
    
    tableBody.innerHTML = standards.map(standard => `
        <tr>
            <td>${standard.id}</td>
            <td>${standard.water_type_name}</td>
            <td>${standard.test_name}</td>
            <td>${standard.min_value || '-'}</td>
            <td>${standard.max_value || '-'}</td>
            <td>${standard.unit || '-'}</td>
            <td>${standard.issuing_body || '-'}</td>
            <td><span class="badge bg-${standard.active == 1 ? 'success' : 'secondary'}">${standard.active == 1 ? 'نشط' : 'غير نشط'}</span></td>
            <td>
                <button class="btn btn-sm btn-outline-warning" onclick="editStandard(${standard.id})">تعديل</button>
                <button class="btn btn-sm btn-outline-danger" onclick="deleteStandard(${standard.id})">حذف</button>
            </td>
        </tr>
    `).join('');
}

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'إضافة معيار جديد';
    document.getElementById('standardForm').reset();
    document.getElementById('standardId').value = '';
    document.getElementById('active').value = '1';
}

async function editStandard(id) {
    try {
        const response = await fetch(`/lims_system/requests/get_standards.php?id=${id}`);
        const data = await response.json();
        
        if (data.success && data.standard) {
            const standard = data.standard;
            document.getElementById('modalTitle').textContent = 'تعديل المعيار';
            document.getElementById('standardId').value = standard.id;
            document.getElementById('water_type_id').value = standard.water_type_id;
            document.getElementById('test_id').value = standard.test_id;
            document.getElementById('min_value').value = standard.min_value || '';
            document.getElementById('max_value').value = standard.max_value || '';
            document.getElementById('unit').value = standard.unit || '';
            document.getElementById('issuing_body').value = standard.issuing_body || '';
            document.getElementById('version').value = standard.version || '';
            document.getElementById('issue_date').value = standard.issue_date || '';
            document.getElementById('active').value = standard.active;
            document.getElementById('notes').value = standard.notes || '';
            
            new bootstrap.Modal(document.getElementById('standardModal')).show();
        } else {
            LIMS.showAlert('خطأ في تحميل بيانات المعيار', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    }
}

async function saveStandard() {
    const form = document.getElementById('standardForm');
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());
    
    if (!data.water_type_id || !data.test_id) {
        LIMS.showAlert('يرجى ملء جميع الحقول المطلوبة', 'danger');
        return;
    }
    
    try {
        const isEdit = data.id && data.id !== '';
        const url = isEdit ? '/lims_system/requests/update_standard.php' : '/lims_system/requests/add_standard.php';
        
        const result = await LIMS.apiRequest(url, {
            method: 'POST',
            body: JSON.stringify(data)
        });
        
        if (result.success) {
            LIMS.showAlert(isEdit ? 'تم تحديث المعيار بنجاح' : 'تم إضافة المعيار بنجاح', 'success');
            bootstrap.Modal.getInstance(document.getElementById('standardModal')).hide();
            loadStandards();
        } else {
            LIMS.showAlert(result.message || 'خطأ في حفظ البيانات', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    }
}

async function deleteStandard(id) {
    if (!confirm('هل أنت متأكد من حذف هذا المعيار؟')) {
        return;
    }
    
    try {
        const result = await LIMS.apiRequest('/lims_system/requests/delete_standard.php', {
            method: 'POST',
            body: JSON.stringify({ id: id, csrf_token: '<?php echo $_SESSION['csrf_token']; ?>' })
        });
        
        if (result.success) {
            LIMS.showAlert('تم حذف المعيار بنجاح', 'success');
            loadStandards();
        } else {
            LIMS.showAlert(result.message || 'خطأ في حذف المعيار', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>

