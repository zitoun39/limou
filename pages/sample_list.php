<?php
require_once '../includes/header.php';
require_once '../includes/db_connection.php';
?>

<div class="row">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">لوحة التحكم</a></li>
                <li class="breadcrumb-item active">قائمة العينات</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">قائمة العينات</h5>
                <a href="sample_form.php" class="btn btn-primary">إضافة عينة جديدة</a>
            </div>
            <div class="card-body">
                <div id="alert-container"></div>
                
                <!-- Search and Filter -->
                <div class="row mb-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control" id="searchInput" placeholder="البحث برقم العينة أو الموقع...">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="statusFilter">
                            <option value="">جميع الحالات</option>
                            <option value="جديدة">جديدة</option>
                            <option value="قيد التحليل">قيد التحليل</option>
                            <option value="مكتملة">مكتملة</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="priorityFilter">
                            <option value="">جميع الأولويات</option>
                            <option value="عادية">عادية</option>
                            <option value="عاجلة">عاجلة</option>
                            <option value="طارئة">طارئة</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-outline-secondary w-100" onclick="loadSamples()">تحديث</button>
                    </div>
                </div>
                
                <!-- Loading indicator -->
                <div id="loadingIndicator" class="text-center d-none">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">جاري التحميل...</span>
                    </div>
                </div>
                
                <!-- Samples table -->
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>رقم العينة</th>
                                <th>نوع العينة</th>
                                <th>نوع المياه</th>
                                <th>الموقع</th>
                                <th>تاريخ الجمع</th>
                                <th>الحالة</th>
                                <th>الأولوية</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody id="samplesTableBody">
                            <!-- Data will be loaded here -->
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <nav aria-label="Sample pagination">
                    <ul class="pagination justify-content-center" id="pagination">
                        <!-- Pagination will be generated here -->
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- Sample Details Modal -->
<div class="modal fade" id="sampleModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">تفاصيل العينة</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="sampleModalBody">
                <!-- Sample details will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                <button type="button" class="btn btn-primary" id="editSampleBtn">تعديل</button>
            </div>
        </div>
    </div>
</div>

<script>
let currentPage = 1;
let totalPages = 1;

document.addEventListener("DOMContentLoaded", function() {
    loadSamples();
    
    // Search functionality
    document.getElementById("searchInput").addEventListener("input", debounce(loadSamples, 500));
    document.getElementById("statusFilter").addEventListener("change", loadSamples);
    document.getElementById("priorityFilter").addEventListener("change", loadSamples);
});

async function loadSamples(page = 1) {
    currentPage = page;
    const loadingIndicator = document.getElementById("loadingIndicator");
    const tableBody = document.getElementById("samplesTableBody");
    
    loadingIndicator.classList.remove("d-none");
    
    try {
        const searchTerm = document.getElementById("searchInput").value;
        const statusFilter = document.getElementById("statusFilter").value;
        const priorityFilter = document.getElementById("priorityFilter").value;
        
        const params = new URLSearchParams({
            page: page,
            search: searchTerm,
            status: statusFilter,
            priority: priorityFilter
        });
        
        const response = await fetch(`/lims_system/requests/get_samples.php?${params}`);
        const data = await response.json();
        
        if (data.success) {
            displaySamples(data.samples);
            updatePagination(data.pagination);
        } else {
            LIMS.showAlert(data.message || "خطأ في تحميل البيانات", "danger");
        }
    } catch (error) {
        LIMS.showAlert("خطأ في الاتصال بالخادم", "danger");
    } finally {
        loadingIndicator.classList.add("d-none");
    }
}

function displaySamples(samples) {
    const tableBody = document.getElementById("samplesTableBody");
    
    if (samples.length === 0) {
        tableBody.innerHTML = `<tr><td colspan="8" class="text-center">لا توجد عينات</td></tr>`;
        return;
    }
    
    tableBody.innerHTML = samples.map(sample => `
        <tr>
            <td><strong>${sample.sample_code}</strong></td>
            <td>${sample.sample_type_name || "-"}</td>
            <td>${sample.water_type_name || "-"}</td>
            <td>${sample.location}</td>
            <td>${LIMS.formatDate(sample.collection_date)}</td>
            <td><span class="badge bg-${getStatusColor(sample.status)}">${sample.status}</span></td>
            <td><span class="badge bg-${getPriorityColor(sample.priority)}">${sample.priority}</span></td>
            <td>
                <button class="btn btn-sm btn-outline-primary" onclick="viewSample(${sample.id})">عرض</button>
                <button class="btn btn-sm btn-outline-warning" onclick="editSample(${sample.id})">تعديل</button>
                <button class="btn btn-sm btn-outline-danger" onclick="deleteSample(${sample.id})">حذف</button>
            </td>
        </tr>
    `).join("");
}

function updatePagination(pagination) {
    totalPages = pagination.total_pages;
    const paginationEl = document.getElementById("pagination");
    
    if (totalPages <= 1) {
        paginationEl.innerHTML = "";
        return;
    }
    
    let paginationHTML = "";
    
    // Previous button
    paginationHTML += `
        <li class="page-item ${currentPage === 1 ? "disabled" : ""}">
            <a class="page-link" href="#" onclick="loadSamples(${currentPage - 1})">السابق</a>
        </li>
    `;
    
    // Page numbers
    for (let i = 1; i <= totalPages; i++) {
        if (i === currentPage || i === 1 || i === totalPages || (i >= currentPage - 1 && i <= currentPage + 1)) {
            paginationHTML += `
                <li class="page-item ${i === currentPage ? "active" : ""}">
                    <a class="page-link" href="#" onclick="loadSamples(${i})">${i}</a>
                </li>
            `;
        } else if (i === currentPage - 2 || i === currentPage + 2) {
            paginationHTML += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
        }
    }
    
    // Next button
    paginationHTML += `
        <li class="page-item ${currentPage === totalPages ? "disabled" : ""}">
            <a class="page-link" href="#" onclick="loadSamples(${currentPage + 1})">التالي</a>
        </li>
    `;
    
    paginationEl.innerHTML = paginationHTML;
}

function getStatusColor(status) {
    switch (status) {
        case "جديدة": return "primary";
        case "قيد التحليل": return "warning";
        case "مكتملة": return "success";
        default: return "secondary";
    }
}

function getPriorityColor(priority) {
    switch (priority) {
        case "عادية": return "secondary";
        case "عاجلة": return "warning";
        case "طارئة": return "danger";
        default: return "secondary";
    }
}

async function viewSample(sampleId) {
    // Implementation for viewing sample details
    LIMS.showAlert("عرض تفاصيل العينة - قيد التطوير", "info");
}

async function editSample(sampleId) {
    // Implementation for editing sample
    LIMS.showAlert("تعديل العينة - قيد التطوير", "info");
}

async function deleteSample(sampleId) {
    if (!confirm("هل أنت متأكد من حذف هذه العينة؟")) {
        return;
    }
    
    // Implementation for deleting sample
    LIMS.showAlert("حذف العينة - قيد التطوير", "info");
}

// Debounce function for search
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
</script>

<?php require_once '../includes/footer.php'; ?>

