<?php
require_once '../includes/header.php';
require_once '../includes/db_connection.php';
?>

<div class="row">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">لوحة التحكم</a></li>
                <li class="breadcrumb-item active">إدارة المستخدمين</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">إدارة المستخدمين</h5>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" onclick="openAddModal()">
                    إضافة مستخدم جديد
                </button>
            </div>
            <div class="card-body">
                <div id="alert-container"></div>
                
                <!-- Search and Filter -->
                <div class="row mb-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control" id="searchInput" placeholder="البحث في المستخدمين...">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="roleFilter">
                            <option value="">جميع الأدوار</option>
                            <!-- Options will be loaded dynamically -->
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="statusFilter">
                            <option value="">جميع الحالات</option>
                            <option value="1">نشط</option>
                            <option value="0">غير نشط</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-outline-secondary" onclick="loadUsers()">تحديث</button>
                    </div>
                </div>
                
                <!-- Loading indicator -->
                <div id="loadingIndicator" class="text-center d-none">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">جاري التحميل...</span>
                    </div>
                </div>
                
                <!-- Users table -->
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>الرقم</th>
                                <th>الاسم</th>
                                <th>البريد الإلكتروني</th>
                                <th>الدور</th>
                                <th>الحالة</th>
                                <th>تاريخ الإنشاء</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody id="usersTableBody">
                            <!-- Data will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- User Modal -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">إضافة مستخدم جديد</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="userForm">
                    <input type="hidden" id="userId" name="id">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">الاسم الكامل *</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">البريد الإلكتروني *</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">كلمة المرور *</label>
                            <input type="password" class="form-control" id="password" name="password" minlength="6">
                            <div class="form-text">الحد الأدنى 6 أحرف (اتركه فارغاً للاحتفاظ بكلمة المرور الحالية عند التعديل)</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label">تأكيد كلمة المرور *</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="6">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="role_id" class="form-label">الدور *</label>
                            <select class="form-select" id="role_id" name="role_id" required>
                                <option value="">اختر الدور</option>
                                <!-- Options will be loaded dynamically -->
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="active" class="form-label">الحالة</label>
                            <select class="form-select" id="active" name="active">
                                <option value="1">نشط</option>
                                <option value="0">غير نشط</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">رقم الهاتف</label>
                            <input type="tel" class="form-control" id="phone" name="phone">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="department" class="form-label">القسم</label>
                            <input type="text" class="form-control" id="department" name="department">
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
                <button type="button" class="btn btn-primary" onclick="saveUser()">حفظ</button>
            </div>
        </div>
    </div>
</div>

<script>
let roles = [];

document.addEventListener('DOMContentLoaded', function() {
    loadRoles();
    loadUsers();
    
    document.getElementById('searchInput').addEventListener('input', debounce(loadUsers, 300));
    document.getElementById('roleFilter').addEventListener('change', loadUsers);
    document.getElementById('statusFilter').addEventListener('change', loadUsers);
    
    // Password confirmation validation
    document.getElementById('confirm_password').addEventListener('input', function() {
        const password = document.getElementById('password').value;
        const confirmPassword = this.value;
        
        if (password !== confirmPassword) {
            this.setCustomValidity('كلمات المرور غير متطابقة');
        } else {
            this.setCustomValidity('');
        }
    });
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

async function loadRoles() {
    try {
        const response = await fetch('/lims_system/requests/get_roles.php');
        const data = await response.json();
        
        if (data.success) {
            roles = data.roles;
            populateRoleSelects();
        }
    } catch (error) {
        console.error('Error loading roles:', error);
    }
}

function populateRoleSelects() {
    const selects = ['roleFilter', 'role_id'];
    
    selects.forEach(selectId => {
        const select = document.getElementById(selectId);
        const isFilter = selectId === 'roleFilter';
        
        select.innerHTML = isFilter ? '<option value="">جميع الأدوار</option>' : '<option value="">اختر الدور</option>';
        
        roles.forEach(role => {
            const option = document.createElement('option');
            option.value = role.id;
            option.textContent = role.name;
            select.appendChild(option);
        });
    });
}

async function loadUsers() {
    const loadingIndicator = document.getElementById('loadingIndicator');
    const tableBody = document.getElementById('usersTableBody');
    
    loadingIndicator.classList.remove('d-none');
    
    try {
        const search = document.getElementById('searchInput').value;
        const role = document.getElementById('roleFilter').value;
        const status = document.getElementById('statusFilter').value;
        
        const params = new URLSearchParams();
        if (search) params.append('search', search);
        if (role) params.append('role_id', role);
        if (status !== '') params.append('active', status);
        
        const response = await fetch(`/lims_system/requests/get_users.php?${params}`);
        const data = await response.json();
        
        if (data.success) {
            displayUsers(data.users);
        } else {
            LIMS.showAlert(data.message || 'خطأ في تحميل البيانات', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    } finally {
        loadingIndicator.classList.add('d-none');
    }
}

function displayUsers(users) {
    const tableBody = document.getElementById('usersTableBody');
    
    if (users.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="7" class="text-center">لا توجد مستخدمين</td></tr>';
        return;
    }
    
    tableBody.innerHTML = users.map(user => `
        <tr>
            <td>${user.id}</td>
            <td><strong>${user.name}</strong></td>
            <td>${user.email}</td>
            <td><span class="badge bg-info">${user.role_name}</span></td>
            <td><span class="badge bg-${user.active == 1 ? 'success' : 'secondary'}">${user.active == 1 ? 'نشط' : 'غير نشط'}</span></td>
            <td>${new Date(user.created_at).toLocaleDateString('ar-SA')}</td>
            <td>
                <button class="btn btn-sm btn-outline-warning" onclick="editUser(${user.id})">تعديل</button>
                <button class="btn btn-sm btn-outline-danger" onclick="deleteUser(${user.id})" ${user.id == <?php echo $_SESSION['user_id']; ?> ? 'disabled' : ''}>حذف</button>
            </td>
        </tr>
    `).join('');
}

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'إضافة مستخدم جديد';
    document.getElementById('userForm').reset();
    document.getElementById('userId').value = '';
    document.getElementById('active').value = '1';
    document.getElementById('password').required = true;
    document.getElementById('confirm_password').required = true;
}

async function editUser(id) {
    try {
        const response = await fetch(`/lims_system/requests/get_users.php?id=${id}`);
        const data = await response.json();
        
        if (data.success && data.user) {
            const user = data.user;
            document.getElementById('modalTitle').textContent = 'تعديل المستخدم';
            document.getElementById('userId').value = user.id;
            document.getElementById('name').value = user.name;
            document.getElementById('email').value = user.email;
            document.getElementById('role_id').value = user.role_id;
            document.getElementById('active').value = user.active;
            document.getElementById('phone').value = user.phone || '';
            document.getElementById('department').value = user.department || '';
            document.getElementById('notes').value = user.notes || '';
            
            // Clear password fields and make them optional for editing
            document.getElementById('password').value = '';
            document.getElementById('confirm_password').value = '';
            document.getElementById('password').required = false;
            document.getElementById('confirm_password').required = false;
            
            new bootstrap.Modal(document.getElementById('userModal')).show();
        } else {
            LIMS.showAlert('خطأ في تحميل بيانات المستخدم', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    }
}

async function saveUser() {
    const form = document.getElementById('userForm');
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());
    
    // Validate required fields
    if (!data.name || !data.email || !data.role_id) {
        LIMS.showAlert('يرجى ملء جميع الحقول المطلوبة', 'danger');
        return;
    }
    
    // Validate password for new users
    const isEdit = data.id && data.id !== '';
    if (!isEdit && (!data.password || data.password.length < 6)) {
        LIMS.showAlert('كلمة المرور مطلوبة ويجب أن تكون 6 أحرف على الأقل', 'danger');
        return;
    }
    
    // Validate password confirmation
    if (data.password && data.password !== data.confirm_password) {
        LIMS.showAlert('كلمات المرور غير متطابقة', 'danger');
        return;
    }
    
    // Remove confirm_password from data
    delete data.confirm_password;
    
    try {
        const url = isEdit ? '/lims_system/requests/update_user.php' : '/lims_system/requests/add_user.php';
        
        const result = await LIMS.apiRequest(url, {
            method: 'POST',
            body: JSON.stringify(data)
        });
        
        if (result.success) {
            LIMS.showAlert(isEdit ? 'تم تحديث المستخدم بنجاح' : 'تم إضافة المستخدم بنجاح', 'success');
            bootstrap.Modal.getInstance(document.getElementById('userModal')).hide();
            loadUsers();
        } else {
            LIMS.showAlert(result.message || 'خطأ في حفظ البيانات', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    }
}

async function deleteUser(id) {
    if (id == <?php echo $_SESSION['user_id']; ?>) {
        LIMS.showAlert('لا يمكن حذف حسابك الخاص', 'warning');
        return;
    }
    
    if (!confirm('هل أنت متأكد من حذف هذا المستخدم؟ سيؤثر هذا على جميع السجلات المرتبطة به.')) {
        return;
    }
    
    try {
        const result = await LIMS.apiRequest('/lims_system/requests/delete_user.php', {
            method: 'POST',
            body: JSON.stringify({ id: id, csrf_token: '<?php echo $_SESSION['csrf_token']; ?>' })
        });
        
        if (result.success) {
            LIMS.showAlert('تم حذف المستخدم بنجاح', 'success');
            loadUsers();
        } else {
            LIMS.showAlert(result.message || 'خطأ في حذف المستخدم', 'danger');
        }
    } catch (error) {
        LIMS.showAlert('خطأ في الاتصال بالخادم', 'danger');
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>

