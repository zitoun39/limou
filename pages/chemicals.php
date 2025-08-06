<?php
require_once '../includes/header.php';
require_once '../includes/db_connection.php';
?>

<div class="row">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">لوحة التحكم</a></li>
                <li class="breadcrumb-item active">إدارة المواد الكيميائية</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">إدارة المواد الكيميائية</h5>
                <div>
                    <button type="button" class="btn btn-info me-2" onclick="showConsumptionLog()">سجل الاستهلاك</button>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#chemicalModal" onclick="openAddModal()">
                        إضافة مادة جديدة
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div id="alert-container"></div>
                
                <!-- Expiry Alert -->
                <div id="expiryAlert" class="alert alert-warning d-none">
                    <h6>تنبيه: مواد كيميائية قاربت على الانتهاء</h6>
                    <ul id="expiryList"></ul>
                </div>
                
                <!-- Search and Filter -->
                <div class="row mb-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control" id="searchInput" placeholder="البحث في المواد الكيميائية...">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="statusFilter">
                            <option value="">جميع الحالات</option>
                            <option value="available">متوفر</option>
                            <option value="low_stock">مخزون منخفض</option>
                            <option value="expired">منتهي الصلاحية</option>
                            <option value="expiring_soon">ينتهي قريباً</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-outline-secondary" onclick="loadChemicals()">تحديث</button>
                    </div>
                </div>
                
                <!-- Loading indicator -->
                <div id="loadingIndicator" class="text-center d-none">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">جاري التحميل...</span>
                    </div>
                </div>
                
                <!-- Chemicals table -->
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>الرقم</th>
                                <th>اسم المادة</th>
                                <th>الكمية</th>
                                <th>الوحدة</th>
                                <th>تاريخ الاستلام</th>
                                <th>تاريخ الانتهاء</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody id="chemicalsTableBody">
                            <!-- Data will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chemical Modal -->
<div class="modal fade" id="chemicalModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">إضافة مادة كيميائية جديدة</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="chemicalForm">
                    <input type="hidden" id="chemicalId" name="id">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">اسم المادة *</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="cas_number" class="form-label">رقم CAS</label>
                            <input type="text" class="form-control" id="cas_number" name="cas_number">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="quantity" class="form-label">الكمية *</label>
                            <input type="number" step="any" class="form-control" id="quantity" name="quantity" required>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="unit" class="form-label">الوحدة *</label>
                            <select class="form-select" id="unit" name="unit" required>
                                <option value="">اختر الوحدة</option>
                                <option value="ml">مل (ml)</option>
                                <option value="L">لتر (L)</option>
                                <option value="g">جرام (g)</option>
                                <option value="kg">كيلوجرام (kg)</option>
                                <option value="mg">مليجرام (mg)</option>
                                <option value="pieces">قطع</option>
                            </select>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="minimum_stock" class="form-label">الحد الأدنى للمخزون</label>
                            <input type="number" step="any" class="form-control" id="minimum_stock" name="minimum_stock">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="date_received" class="form-label">تاريخ الاستلام *</label>
                            <input type="date" class="form-control" id="date_received" name="date_received" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="expiry_date" class="form-label">تاريخ الانتهاء</label>
                            <input type="date" class="form-control" id="expiry_date" name="expiry_date">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="supplier" class="form-label">المورد</label>
                            <input type="text" class="form-control" id="supplier" name="supplier">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="batch_number" class="form-label">رقم الدفعة</label>
                            <input type="text" class="form-control" id="batch_number" name="batch_number">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="storage_location" class="form-label">مكان التخزين</label>
                            <input type="text" class="form-control" id="storage_location" name="storage_location">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="safety_notes" class="form-label">ملاحظات السلامة</label>
                            <input type="text" class="form-control" id="safety_notes" name="safety_notes">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">الوصف</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-primary" onclick="saveChemical()">حفظ</button>
            </div>
        </div>
    </div>
</div>

<!-- Consumption Modal -->
<div class="modal fade" id="consumptionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">سجل الاستهلاك</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>التاريخ</th>
                                <th>المادة</th>
                                <th>العينة</th>
                                <th>الكمية المستهلكة</th>
                                <th>المستخدم</th>
                            </tr>
                        </thead>
                        <tbody id="consumptionTableBody">
                            <!-- Data will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    loadChemicals();
    checkExpiringChemicals();
    
    document.getElementById('searchInput').addEventListener('input', debounce(loadChemicals, 300));
    document.getElementById('statusFilter').addEventListener('change', loadChemicals);
});

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

async function loadChemicals() {
    const loadingIndicator = document.getElementById('loadingIndicator');
    const tableBody = document.getElementById('chemicalsTableBody');
    
    loadingIndicator.classList.remove('d-none');
    
    try {
        const search = document.getElementById('searchInput').value;
        const status = document.getElementById('statusFilter').value;
        
        const params = new URLSearchParams();
        if (search) params.append('search', search);
        if (status) params.append('status', status);
        
        const response = await fetch(`/lims_system/requests/get_chemicals.php?${params}`);
        const data = await response.json();
        
        if (data.success) {
            displayChemicals(data.chemicals);
        } else {
            LIMS.showAlert(data.message || 'خطأ في تحميل البيانات', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    } finally {
        loadingIndicator.classList.add('d-none');
    }
}

function displayChemicals(chemicals) {
    const tableBody = document.getElementById('chemicalsTableBody');
    
    if (chemicals.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="8" class="text-center">لا توجد مواد كيميائية</td></tr>';
        return;
    }
    
    tableBody.innerHTML = chemicals.map(chemical => {
        const statusBadge = getStatusBadge(chemical);
        return `
            <tr>
                <td>${chemical.id}</td>
                <td><strong>${chemical.name}</strong></td>
                <td>${chemical.quantity}</td>
                <td>${chemical.unit}</td>
                <td>${chemical.date_received}</td>
                <td>${chemical.expiry_date || '-'}</td>
                <td>${statusBadge}</td>
                <td>
                    <button class="btn btn-sm btn-outline-info" onclick="recordConsumption(${chemical.id})">استهلاك</button>
                    <button class="btn btn-sm btn-outline-warning" onclick="editChemical(${chemical.id})">تعديل</button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteChemical(${chemical.id})">حذف</button>
                </td>
            </tr>
        `;
    }).join('');
}

function getStatusBadge(chemical) {
    const today = new Date();
    const expiryDate = chemical.expiry_date ? new Date(chemical.expiry_date) : null;
    const daysToExpiry = expiryDate ? Math.ceil((expiryDate - today) / (1000 * 60 * 60 * 24)) : null;
    
    if (expiryDate && daysToExpiry < 0) {
        return '<span class="badge bg-danger">منتهي الصلاحية</span>';
    } else if (expiryDate && daysToExpiry <= 30) {
        return '<span class="badge bg-warning">ينتهي قريباً</span>';
    } else if (chemical.minimum_stock && chemical.quantity <= chemical.minimum_stock) {
        return '<span class="badge bg-warning">مخزون منخفض</span>';
    } else {
        return '<span class="badge bg-success">متوفر</span>';
    }
}

async function checkExpiringChemicals() {
    try {
        const response = await fetch('/lims_system/requests/get_chemicals.php?status=expiring_soon');
        const data = await response.json();
        
        if (data.success && data.chemicals.length > 0) {
            const expiryAlert = document.getElementById('expiryAlert');
            const expiryList = document.getElementById('expiryList');
            
            expiryList.innerHTML = data.chemicals.map(chemical => 
                `<li>${chemical.name} - ينتهي في ${chemical.expiry_date}</li>`
            ).join('');
            
            expiryAlert.classList.remove('d-none');
        }
    } catch (error) {
        console.error('Error checking expiring chemicals:', error);
    }
}

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'إضافة مادة كيميائية جديدة';
    document.getElementById('chemicalForm').reset();
    document.getElementById('chemicalId').value = '';
    document.getElementById('date_received').value = new Date().toISOString().split('T')[0];
}

async function editChemical(id) {
    try {
        const response = await fetch(`/lims_system/requests/get_chemicals.php?id=${id}`);
        const data = await response.json();
        
        if (data.success && data.chemical) {
            const chemical = data.chemical;
            document.getElementById('modalTitle').textContent = 'تعديل المادة الكيميائية';
            document.getElementById('chemicalId').value = chemical.id;
            document.getElementById('name').value = chemical.name;
            document.getElementById('cas_number').value = chemical.cas_number || '';
            document.getElementById('quantity').value = chemical.quantity;
            document.getElementById('unit').value = chemical.unit;
            document.getElementById('minimum_stock').value = chemical.minimum_stock || '';
            document.getElementById('date_received').value = chemical.date_received;
            document.getElementById('expiry_date').value = chemical.expiry_date || '';
            document.getElementById('supplier').value = chemical.supplier || '';
            document.getElementById('batch_number').value = chemical.batch_number || '';
            document.getElementById('storage_location').value = chemical.storage_location || '';
            document.getElementById('safety_notes').value = chemical.safety_notes || '';
            document.getElementById('description').value = chemical.description || '';
            
            new bootstrap.Modal(document.getElementById('chemicalModal')).show();
        } else {
            LIMS.showAlert('خطأ في تحميل بيانات المادة', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    }
}

async function saveChemical() {
    const form = document.getElementById('chemicalForm');
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());
    
    if (!data.name || !data.quantity || !data.unit || !data.date_received) {
        LIMS.showAlert('يرجى ملء جميع الحقول المطلوبة', 'danger');
        return;
    }
    
    try {
        const isEdit = data.id && data.id !== '';
        const url = isEdit ? '/lims_system/requests/update_chemical.php' : '/lims_system/requests/add_chemical.php';
        
        const result = await LIMS.apiRequest(url, {
            method: 'POST',
            body: JSON.stringify(data)
        });
        
        if (result.success) {
            LIMS.showAlert(isEdit ? 'تم تحديث المادة بنجاح' : 'تم إضافة المادة بنجاح', 'success');
            bootstrap.Modal.getInstance(document.getElementById('chemicalModal')).hide();
            loadChemicals();
            checkExpiringChemicals();
        } else {
            LIMS.showAlert(result.message || 'خطأ في حفظ البيانات', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    }
}

async function deleteChemical(id) {
    if (!confirm('هل أنت متأكد من حذف هذه المادة؟')) {
        return;
    }
    
    try {
        const result = await LIMS.apiRequest('/lims_system/requests/delete_chemical.php', {
            method: 'POST',
            body: JSON.stringify({ id: id, csrf_token: '<?php echo $_SESSION['csrf_token']; ?>' })
        });
        
        if (result.success) {
            LIMS.showAlert('تم حذف المادة بنجاح', 'success');
            loadChemicals();
        } else {
            LIMS.showAlert(result.message || 'خطأ في حذف المادة', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    }
}

async function recordConsumption(chemicalId) {
    const quantity = prompt('أدخل الكمية المستهلكة:');
    if (!quantity || isNaN(quantity) || quantity <= 0) {
        LIMS.showAlert('يرجى إدخال كمية صحيحة', 'danger');
        return;
    }
    
    const sampleId = prompt('أدخل رقم العينة (اختياري):');
    
    try {
        const result = await LIMS.apiRequest('/lims_system/requests/add_consumption.php', {
            method: 'POST',
            body: JSON.stringify({
                chemical_id: chemicalId,
                quantity_used: parseFloat(quantity),
                sample_id: sampleId || null,
                csrf_token: '<?php echo $_SESSION['csrf_token']; ?>'
            })
        });
        
        if (result.success) {
            LIMS.showAlert('تم تسجيل الاستهلاك بنجاح', 'success');
            loadChemicals();
        } else {
            LIMS.showAlert(result.message || 'خطأ في تسجيل الاستهلاك', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    }
}

async function showConsumptionLog() {
    try {
        const response = await fetch('/lims_system/requests/get_consumption.php');
        const data = await response.json();
        
        if (data.success) {
            const tableBody = document.getElementById('consumptionTableBody');
            tableBody.innerHTML = data.consumption.map(item => `
                <tr>
                    <td>${item.consumption_date}</td>
                    <td>${item.chemical_name}</td>
                    <td>${item.sample_code || '-'}</td>
                    <td>${item.quantity_used} ${item.chemical_unit}</td>
                    <td>${item.user_name}</td>
                </tr>
            `).join('');
            
            new bootstrap.Modal(document.getElementById('consumptionModal')).show();
        } else {
            LIMS.showAlert('خطأ في تحميل سجل الاستهلاك', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>

