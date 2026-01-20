let data = [];
let filteredData = [];
let currentPage = 1;
let itemsPerPage = 10;
let editingAdminId = null;

const columnConfig = [
    { header: "ID", dataKey: "id", resizable: true, sortable: true },
    { header: "Name", dataKey: "name", resizable: true, sortable: true },
    { header: "Email", dataKey: "email", resizable: true, sortable: true },
    { 
        header: "Role", 
        dataKey: "role", 
        resizable: true, 
        sortable: true,
        renderCell: (item, cellValue) => {
            const roleColors = {
                'super_admin': 'status-failed',
                'admin': 'status-paid',
                'viewer': 'status-pending'
            };
            const roleLabels = {
                'super_admin': 'SUPER ADMIN',
                'admin': 'ADMIN',
                'viewer': 'VIEWER'
            };
            return `<span class="status-badge ${roleColors[cellValue] || 'status-pending'}">${roleLabels[cellValue] || cellValue}</span>`;
        }
    },
    { 
        header: "Status", 
        dataKey: "is_active", 
        resizable: true, 
        sortable: true,
        renderCell: (item, cellValue) => {
            return cellValue == 1 
                ? '<span class="status-badge status-paid">ACTIVE</span>' 
                : '<span class="status-badge status-failed">INACTIVE</span>';
        }
    },
    { 
        header: "Last Login", 
        dataKey: "last_login", 
        resizable: true, 
        sortable: true,
        renderCell: (item, cellValue) => formatDateTime(cellValue)
    },
    { header: "Created", dataKey: "created_at", resizable: true, sortable: true, renderCell: (item, cellValue) => formatDate(cellValue) },
    { 
        header: "Actions", 
        renderCell: (item) => {
            const canDelete = item.role !== 'super_admin';
            return `
                <button class="btn btn-warning btn-sm" onclick="editAdmin(${item.id})" title="Edit">✏️</button>
                ${canDelete ? `<button class="btn btn-danger btn-sm" onclick="deleteAdmin(${item.id})" title="Delete">🗑️</button>` : ''}
                <button class="btn ${item.is_active == 1 ? 'btn-secondary' : 'btn-success'} btn-sm" onclick="toggleStatus(${item.id}, ${item.is_active})" title="${item.is_active == 1 ? 'Deactivate' : 'Activate'}">${item.is_active == 1 ? '🔒' : '🔓'}</button>
            `;
        }
    }
];

async function loadData() {
    try {
        if (!window.ApiService) {
            console.error("ApiService not available");
            return;
        }

        showLoading(true);
        const response = await ApiService.list('admin');
        
        if (response.status === 'success') {
            data = response.data;
            filteredData = [...data];
            renderTableWithPagination();
        } else {
            console.error('Failed to load data:', response.message);
            showEmptyState('Failed to load data');
        }
    } catch (error) {
        console.error('Error loading data:', error);
        showEmptyState('Error loading data');
    } finally {
        showLoading(false);
    }
}

function formatDate(dateString) {
    if (!dateString) return '-';
    try {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
        });
    } catch (e) {
        return dateString;
    }
}

function formatDateTime(dateString) {
    if (!dateString) return 'Never';
    try {
        const date = new Date(dateString);
        return date.toLocaleString('en-US', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit'
        });
    } catch (e) {
        return dateString;
    }
}

async function saveAdmin() {
    const form = document.getElementById('adminForm');
    const formData = new FormData(form);
    

    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    

    const password = formData.get('password');
    if (!editingAdminId && (!password || password.length < 8)) {
        showNotification({ type: 'error', message: 'Password must be at least 8 characters' });
        return;
    }
    

    const permissions = [];
    document.querySelectorAll('input[name="permissions[]"]:checked').forEach(cb => {
        permissions.push(cb.value);
    });
    

    formData.delete('permissions[]');
    formData.append('permissions', JSON.stringify(permissions));
    
    try {
        let response;
        if (editingAdminId) {

            response = await ApiService.update('admin', editingAdminId, formData);
            showNotification({ type: 'success', message: 'Administrator updated successfully' });
        } else {

            response = await ApiService.create('admin', formData);
            showNotification({ type: 'success', message: 'Administrator added successfully' });
        }
        
        resetForm();
        loadData();
    } catch (error) {
        showNotification({ type: 'error', message: 'Failed to save: ' + error.message });
    }
}

function resetForm() {
    document.getElementById('adminForm').reset();
    document.getElementById('adminId').value = '';
    document.getElementById('password').required = true;
    document.getElementById('passwordStar').style.display = 'inline';
    document.getElementById('passwordHint').style.display = 'none';
    document.getElementById('submitBtnText').textContent = 'Add Administrator';
    document.querySelectorAll('input[name="permissions[]"]').forEach(cb => cb.checked = false);
    editingAdminId = null;
}

async function editAdmin(id) {
    try {
        const response = await ApiService.get('admin', id);
        
        if (response.status === 'success') {
            const admin = response.data;
            editingAdminId = id;
            

            document.getElementById('adminId').value = admin.id;
            document.getElementById('name').value = admin.name;
            document.getElementById('email').value = admin.email;
            document.getElementById('role').value = admin.role;
            

            document.getElementById('password').value = '';
            document.getElementById('password').required = false;
            document.getElementById('passwordStar').style.display = 'none';
            document.getElementById('passwordHint').style.display = 'block';
            

            document.querySelectorAll('input[name="permissions[]"]').forEach(cb => cb.checked = false);
            if (admin.permissions) {
                const perms = typeof admin.permissions === 'string' ? JSON.parse(admin.permissions) : admin.permissions;
                perms.forEach(perm => {
                    const checkbox = document.querySelector(`input[name="permissions[]"][value="${perm}"]`);
                    if (checkbox) checkbox.checked = true;
                });
            }
            
            document.getElementById('submitBtnText').textContent = 'Update Administrator';
            

            document.getElementById('adminForm').scrollIntoView({ behavior: 'smooth' });
        }
    } catch (error) {
        showNotification({ type: 'error', message: 'Failed to load admin: ' + error.message });
    }
}

async function deleteAdmin(id) {
    if (!confirm('Are you sure you want to delete this administrator? This action cannot be undone.')) {
        return;
    }
    
    try {
        await ApiService.remove('admin', id);
        showNotification({ type: 'success', message: 'Administrator deleted successfully' });
        loadData();
    } catch (error) {
        showNotification({ type: 'error', message: 'Failed to delete: ' + error.message });
    }
}

async function toggleStatus(id, currentStatus) {
    const newStatus = currentStatus == 1 ? 0 : 1;
    const action = newStatus == 1 ? 'activate' : 'deactivate';
    
    if (!confirm(`Are you sure you want to ${action} this administrator?`)) {
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('is_active', newStatus);
        
        await ApiService.update('admin', id, formData);
        showNotification({ type: 'success', message: `Administrator ${action}d successfully` });
        loadData();
    } catch (error) {
        showNotification({ type: 'error', message: 'Failed to update status: ' + error.message });
    }
}

function showLoading(show) {
    const tbody = document.getElementById('dynamic-table-body');
    if (!tbody) return;
    
    if (show) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding: 20px;">Loading...</td></tr>';
    }
}

function showEmptyState(message = 'No administrators found') {
    if (!window.DynamicTableRenderer) {
        console.error("DynamicTableRenderer not loaded");
        return;
    }
    window.DynamicTableRenderer.render([], columnConfig, { pagination: false });
    const tbody = document.getElementById('dynamic-table-body');
    if (tbody) {
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; padding: 20px;">${message}</td></tr>`;
    }
    updatePaginationInfo(0, 0, 0);
    updatePaginationControls(1, 1, 0);
}

function renderTableWithPagination() {
    if (!window.DynamicTableRenderer) {
        console.error("DynamicTableRenderer not loaded");
        return;
    }
    
    if (filteredData.length === 0) {
        showEmptyState('No matching records found');
        return;
    }
    
    const totalItems = filteredData.length;
    const totalPages = Math.ceil(totalItems / itemsPerPage);
    const startIndex = (currentPage - 1) * itemsPerPage;
    const endIndex = Math.min(startIndex + itemsPerPage, totalItems);
    const pageData = filteredData.slice(startIndex, endIndex);
    
    if (currentPage > totalPages && totalPages > 0) {
        currentPage = totalPages;
        renderTableWithPagination();
        return;
    }
    
    window.DynamicTableRenderer.render(pageData, columnConfig, {
        pagination: true,
        currentPage: currentPage,
        totalPages: totalPages,
        startIndex: startIndex
    });
    
    updatePaginationControls(currentPage, totalPages, totalItems);
    updatePaginationInfo(startIndex + 1, endIndex, totalItems);
}

function updatePaginationControls(current, total, totalItems) {
    const container = document.getElementById('pagination-controls');
    if (!container) return;
    
    if (totalItems === 0 || total <= 1) {
        container.innerHTML = '';
        return;
    }
    
    let html = `<button class="pagination-btn nav-btn" onclick="goToPage(${current - 1})" ${current <= 1 ? 'disabled' : ''}>← Previous</button>`;
    
    const maxVisible = 7;
    let startPage = Math.max(1, current - Math.floor(maxVisible / 2));
    let endPage = Math.min(total, startPage + maxVisible - 1);
    
    if (endPage - startPage + 1 < maxVisible) {
        startPage = Math.max(1, endPage - maxVisible + 1);
    }
    
    if (startPage > 1) {
        html += `<button class="pagination-btn" onclick="goToPage(1)">1</button>`;
        if (startPage > 2) html += '<span class="pagination-ellipsis">...</span>';
    }
    
    for (let i = startPage; i <= endPage; i++) {
        html += `<button class="pagination-btn ${i === current ? 'active' : ''}" onclick="goToPage(${i})">${i}</button>`;
    }
    
    if (endPage < total) {
        if (endPage < total - 1) html += '<span class="pagination-ellipsis">...</span>';
        html += `<button class="pagination-btn" onclick="goToPage(${total})">${total}</button>`;
    }
    
    html += `<button class="pagination-btn nav-btn" onclick="goToPage(${current + 1})" ${current >= total ? 'disabled' : ''}>Next →</button>`;
    
    container.innerHTML = html;
}

function updatePaginationInfo(start, end, total) {
    const info = document.getElementById('pagination-info');
    if (info) {
        info.textContent = `Showing ${start} - ${end} of ${total} entries`;
    }
}

function goToPage(page) {
    const totalPages = Math.ceil(filteredData.length / itemsPerPage);
    if (page < 1 || page > totalPages) return;
    currentPage = page;
    renderTableWithPagination();
}

function changeItemsPerPage() {
    const select = document.getElementById('itemsPerPage');
    itemsPerPage = parseInt(select.value);
    currentPage = 1;
    renderTableWithPagination();
}


document.addEventListener('DOMContentLoaded', async () => {
    let attempts = 0;
    while (!window.ApiService && attempts < 50) {
        await new Promise(resolve => setTimeout(resolve, 100));
        attempts++;
    }
    
    if (!window.ApiService) {
        console.error("ApiService failed to load");
        showEmptyState('API service not available');
        return;
    }
    
    await loadData();
});