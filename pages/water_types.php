<?php
require_once '../includes/header.php';
require_once '../includes/db_connection.php';
?>

<div class="row">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">لوحة التحكم</a></li>
                <li class="breadcrumb-item active">إدارة أنواع المياه</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">إدارة أنواع المياه</h5>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#waterTypeModal" onclick="openAddModal()">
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
                
                <!-- Water Types table -->
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>الرقم</th>
                                <th>اسم النوع</th>
                                <th>الوصف</th>
                                <th>نوع العينة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody id="waterTypesTableBody">
                            <!-- Data will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Water Type Modal -->
<div class="modal fade" id="waterTypeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">إضافة نوع مياه جديد</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="waterTypeForm">
                    <input type="hidden" id="waterTypeId" name="id">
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
                        <label for="sample_type_id" class="form-label">نوع العينة</label>
                        <select class="form-select" id="sample_type_id" name="sample_type_id">
                            <option value="">اختر نوع العينة</option>
                            <!-- Options will be loaded dynamically -->
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-primary" onclick="saveWaterType()">حفظ</button>
            </div>
        </div>
    </div>
</div>

<script>
let sampleTypes = [];

document.addEventListener('DOMContentLoaded', function() {
    loadSampleTypes();
    loadWaterTypes();
});

async function loadSampleTypes() {
    try {
        const response = await fetch('/lims_system/requests/get_sample_types.php');
        const data = await response.json();
        
        if (data.success) {
            sampleTypes = data.sample_types;
            populateSampleTypeSelect();
        }
    } catch (error) {
        console.error('Error loading sample types:', error);
    }
}

function populateSampleTypeSelect() {
    const select = document.getElementById('sample_type_id');
    select.innerHTML = '<option value="">اختر نوع العينة</option>';
    
    sampleTypes.forEach(type => {
        const option = document.createElement('option');
        option.value = type.id;
        option.textContent = type.name;
        select.appendChild(option);
    });
}

async function loadWaterTypes() {
    const loadingIndicator = document.getElementById('loadingIndicator');
    const tableBody = document.getElementById('waterTypesTableBody');
    
    loadingIndicator.classList.remove('d-none');
    
    try {
        const response = await fetch('/lims_system/requests/get_water_types.php');
        const data = await response.json();
        
        if (data.success) {
            displayWaterTypes(data.water_types);
        } else {
            LIMS.showAlert(data.message || 'خطأ في تحميل البيانات', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    } finally {
        loadingIndicator.classList.add('d-none');
    }
}

function displayWaterTypes(waterTypes) {
    const tableBody = document.getElementById('waterTypesTableBody');
    
    if (waterTypes.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="5" class="text-center">لا توجد أنواع مياه</td></tr>';
        return;
    }
    
    tableBody.innerHTML = waterTypes.map(type => `
        <tr>
            <td>${type.id}</td>
            <td><strong>${type.name}</strong></td>
            <td>${type.description || '-'}</td>
            <td>${type.sample_type_name || '-'}</td>
            <td>
                <button class="btn btn-sm btn-outline-warning" onclick="editWaterType(${type.id})">تعديل</button>
                <button class="btn btn-sm btn-outline-danger" onclick="deleteWaterType(${type.id})">حذف</button>
            </td>
        </tr>
    `).join('');
}

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'إضافة نوع مياه جديد';
    document.getElementById('waterTypeForm').reset();
    document.getElementById('waterTypeId').value = '';
}

async function editWaterType(id) {
    try {
        const response = await fetch(`/lims_system/requests/get_water_types.php?id=${id}`);
        const data = await response.json();
        
        if (data.success && data.water_type) {
            const type = data.water_type;
            document.getElementById('modalTitle').textContent = 'تعديل نوع المياه';
            document.getElementById('waterTypeId').value = type.id;
            document.getElementById('name').value = type.name;
            document.getElementById('description').value = type.description || '';
            document.getElementById('sample_type_id').value = type.sample_type_id || '';
            
            new bootstrap.Modal(document.getElementById('waterTypeModal')).show();
        } else {
            LIMS.showAlert('خطأ في تحميل بيانات النوع', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    }
}

async function saveWaterType() {
    const form = document.getElementById('waterTypeForm');
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());
    
    if (!data.name) {
        LIMS.showAlert('يرجى ملء جميع الحقول المطلوبة', 'danger');
        return;
    }
    
    try {
        const isEdit = data.id && data.id !== '';
        const url = isEdit ? '/lims_system/requests/update_water_type.php' : '/lims_system/requests/add_water_type.php';
        
        const result = await LIMS.apiRequest(url, {
            method: 'POST',
            body: JSON.stringify(data)
        });
        
        if (result.success) {
            LIMS.showAlert(isEdit ? 'تم تحديث النوع بنجاح' : 'تم إضافة النوع بنجاح', 'success');
            bootstrap.Modal.getInstance(document.getElementById('waterTypeModal')).hide();
            loadWaterTypes();
        } else {
            LIMS.showAlert(result.message || 'خطأ في حفظ البيانات', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    }
}

async function deleteWaterType(id) {
    if (!confirm('هل أنت متأكد من حذف هذا النوع؟ سيؤثر هذا على جميع العينات المرتبطة به.')) {
        return;
    }
    
    try {
        const result = await LIMS.apiRequest('/lims_system/requests/delete_water_type.php', {
            method: 'POST',
            body: JSON.stringify({ id: id, csrf_token: '<?php echo $_SESSION['csrf_token']; ?>' })
        });
        
        if (result.success) {
            LIMS.showAlert('تم حذف النوع بنجاح', 'success');
            loadWaterTypes();
        } else {
            LIMS.showAlert(result.message || 'خطأ في حذف النوع', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>

