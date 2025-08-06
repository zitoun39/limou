<?php
require_once '../includes/header.php';
require_once '../includes/db_connection.php';
?>

<div class="row">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">لوحة التحكم</a></li>
                <li class="breadcrumb-item active">إدارة أنواع العينات</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">إدارة أنواع العينات</h5>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#sampleTypeModal" onclick="openAddModal()">
                    إضافة نوع جديد
                </button>
            </div>
            <div class="card-body">
                <div id="alert-container"></div>
                
                <!-- Loading indicator -->
                <div id="loadingIndicator" class="text-center d-none">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">جاري التحميل...</span>
                    </div>
                </div>
                
                <!-- Sample Types table -->
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>الرقم</th>
                                <th>اسم النوع</th>
                                <th>الوصف</th>
                                <th>رمز البادئة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody id="sampleTypesTableBody">
                            <!-- Data will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Sample Type Modal -->
<div class="modal fade" id="sampleTypeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">إضافة نوع عينة جديد</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="sampleTypeForm">
                    <input type="hidden" id="sampleTypeId" name="id">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">اسم النوع *</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">الوصف</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="code_prefix" class="form-label">رمز البادئة *</label>
                        <input type="text" class="form-control" id="code_prefix" name="code_prefix" maxlength="10" required>
                        <div class="form-text">رمز مختصر يُستخدم في ترقيم العينات (مثل: DR, IN, WW)</div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-primary" onclick="saveSampleType()">حفظ</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    loadSampleTypes();
});

async function loadSampleTypes() {
    const loadingIndicator = document.getElementById('loadingIndicator');
    const tableBody = document.getElementById('sampleTypesTableBody');
    
    loadingIndicator.classList.remove('d-none');
    
    try {
        const response = await fetch('/lims_system/requests/get_sample_types.php');
        const data = await response.json();
        
        if (data.success) {
            displaySampleTypes(data.sample_types);
        } else {
            LIMS.showAlert(data.message || 'خطأ في تحميل البيانات', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    } finally {
        loadingIndicator.classList.add('d-none');
    }
}

function displaySampleTypes(sampleTypes) {
    const tableBody = document.getElementById('sampleTypesTableBody');
    
    if (sampleTypes.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="5" class="text-center">لا توجد أنواع عينات</td></tr>';
        return;
    }
    
    tableBody.innerHTML = sampleTypes.map(type => `
        <tr>
            <td>${type.id}</td>
            <td><strong>${type.name}</strong></td>
            <td>${type.description || '-'}</td>
            <td><span class="badge bg-secondary">${type.code_prefix}</span></td>
            <td>
                <button class="btn btn-sm btn-outline-warning" onclick="editSampleType(${type.id})">تعديل</button>
                <button class="btn btn-sm btn-outline-danger" onclick="deleteSampleType(${type.id})">حذف</button>
            </td>
        </tr>
    `).join('');
}

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'إضافة نوع عينة جديد';
    document.getElementById('sampleTypeForm').reset();
    document.getElementById('sampleTypeId').value = '';
}

async function editSampleType(id) {
    try {
        const response = await fetch(`/lims_system/requests/get_sample_types.php?id=${id}`);
        const data = await response.json();
        
        if (data.success && data.sample_type) {
            const type = data.sample_type;
            document.getElementById('modalTitle').textContent = 'تعديل نوع العينة';
            document.getElementById('sampleTypeId').value = type.id;
            document.getElementById('name').value = type.name;
            document.getElementById('description').value = type.description || '';
            document.getElementById('code_prefix').value = type.code_prefix;
            
            new bootstrap.Modal(document.getElementById('sampleTypeModal')).show();
        } else {
            LIMS.showAlert('خطأ في تحميل بيانات النوع', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    }
}

async function saveSampleType() {
    const form = document.getElementById('sampleTypeForm');
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());
    
    if (!data.name || !data.code_prefix) {
        LIMS.showAlert('يرجى ملء جميع الحقول المطلوبة', 'danger');
        return;
    }
    
    try {
        const isEdit = data.id && data.id !== '';
        const url = isEdit ? '/lims_system/requests/update_sample_type.php' : '/lims_system/requests/add_sample_type.php';
        
        const result = await LIMS.apiRequest(url, {
            method: 'POST',
            body: JSON.stringify(data)
        });
        
        if (result.success) {
            LIMS.showAlert(isEdit ? 'تم تحديث النوع بنجاح' : 'تم إضافة النوع بنجاح', 'success');
            bootstrap.Modal.getInstance(document.getElementById('sampleTypeModal')).hide();
            loadSampleTypes();
        } else {
            LIMS.showAlert(result.message || 'خطأ في حفظ البيانات', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    }
}

async function deleteSampleType(id) {
    if (!confirm('هل أنت متأكد من حذف هذا النوع؟ سيؤثر هذا على جميع العينات المرتبطة به.')) {
        return;
    }
    
    try {
        const result = await LIMS.apiRequest('/lims_system/requests/delete_sample_type.php', {
            method: 'POST',
            body: JSON.stringify({ id: id, csrf_token: '<?php echo $_SESSION['csrf_token']; ?>' })
        });
        
        if (result.success) {
            LIMS.showAlert('تم حذف النوع بنجاح', 'success');
            loadSampleTypes();
        } else {
            LIMS.showAlert(result.message || 'خطأ في حذف النوع', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>

