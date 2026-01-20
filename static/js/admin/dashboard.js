let data = [];
let filteredData = [];
let currentPage = 1;
let itemsPerPage = 10;

let userPermissions = {
    canEdit: false,
    canDelete: false
};

let permissionsLoaded = false;
let currentPreFilter = null;


function getExpiryStatus(item) {
    const expiryDateStr = item.expiry_date;
    if (!expiryDateStr) return null;

    const expiryDate = new Date(expiryDateStr);
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const diffTime = expiryDate - today;
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

    if (diffDays < 0) {
        return { label: 'Expired', class: 'status-failed' };
    }
    if (diffDays <= 30) {
        return { label: `${diffDays} days left`, class: 'status-pending' };
    }
    return null;
}


function isCertificateExpiringOrExpired(expiryDate) {
    if (!expiryDate) return false;
    
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const expiry = new Date(expiryDate);
    expiry.setHours(0, 0, 0, 0);
    
    const diffTime = expiry - today;
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    return diffDays <= 30;
}



function isCertificateEditable(item) {
    const nonEditableStatuses = ['generating', 'complete'];
    return !nonEditableStatuses.includes(item.certificate_status);
}





function canRenewCertificate(item) {
    return item.certificate_status === 'complete' && isCertificateExpiringOrExpired(item.expiry_date);
}

const columnConfig = [
    { header: "SN", renderCell: (item, cellValue, idx, globalIdx) => globalIdx + 1, resizable: false, sortable: false },
    { header: "Date", dataKey: "created_at", resizable: true, sortable: true, renderCell: (item, cellValue) => formatDate(cellValue) },
    { 
        header: "Name", 
        dataKey: "applicant_name", 
        resizable: true, 
        sortable: true,
        renderCell: (item) => {
            return item.applicant_name;
        }
    },
    { 
        header: "Type", 
        dataKey: "source", 
        resizable: true, 
        sortable: true,
        renderCell: (item, cellValue) => {
            if (cellValue === 'individual') {
                return '<span class="type-badge type-individual">Individual</span>';
            }
            if (cellValue === 'institutional') {
                return '<span class="type-badge type-institutional">Institutional</span>';
            }
            if (cellValue === 'old_certificate') {
                return '<span class="type-badge type-old">Old Certificate</span>';
            }
            return cellValue;
        }
    },
    { header: "Email", dataKey: "email", resizable: true, sortable: true },
    { header: "Phone", dataKey: "phone_number", resizable: true, sortable: true, renderCell: (item) => item.phone_number || 'N/A' },
    { 
        header: "Company", 
        dataKey: "company", 
        resizable: true, 
        sortable: true,
        renderCell: (item) => item.company || 'N/A'
    },
    { 
        header: "Payment", 
        dataKey: "payment_status", 
        resizable: true, 
        sortable: true,
        renderCell: (item, cellValue) => {
            const status = cellValue || 'pending';
            const colors = { pending: 'status-pending', paid: 'status-paid', failed: 'status-failed', refunded: 'status-refunded' };
            if (item.source === 'old_certificate') {
                return '<span class="status-badge status-paid">N/A</span>';
            }
            return `<span class="status-badge ${colors[status] || 'status-pending'}">${status.toUpperCase()}</span>`;
        }
    },
    { 
        header: "Status", 
        dataKey: "certificate_status", 
        resizable: true, 
        sortable: true,
        renderCell: (item, cellValue) => {
            const status = cellValue || 'pending';
            const colors = { 
                pending: 'status-pending', 
                approved: 'status-approved', 
                generating: 'status-generating', 
                complete: 'status-paid',
                renew: 'status-renew'
            };
            const labels = {
                pending: 'PENDING',
                approved: 'APPROVED',
                generating: 'GENERATING',
                complete: 'COMPLETE',
                renew: 'RENEW'
            };
            if (item.source === 'old_certificate') {
                const expiryStatus = getExpiryStatus(item);
                if (expiryStatus) {
                    return `<span class="status-badge ${expiryStatus.class}">${expiryStatus.label.toUpperCase()}</span>`;
                }
                return '<span class="status-badge status-paid">ACTIVE</span>';
            }
            return `<span class="status-badge ${colors[status] || 'status-pending'}">${labels[status] || status.toUpperCase()}</span>`;
        }
    },
    { 
        header: "Actions", 
        renderCell: (item) => {
            if (!permissionsLoaded) return '...';

            let buttons = `<div class="action-buttons">`;
            const expiryStatus = getExpiryStatus(item);
            if (expiryStatus) {
                buttons += `<div class="expiry-status ${expiryStatus.class}">${expiryStatus.label}</div>`;
            }

            buttons += `<button class="btn btn-primary btn-sm" onclick="viewRecord('${item.source}', ${item.id})" title="View">👁️</button>`;

            if (userPermissions.canEdit && isCertificateEditable(item)) {
                buttons += `<button class="btn btn-warning btn-sm" onclick="editRecord('${item.source}', ${item.id})" title="Edit">✏️</button>`;
            }

            if (item.payment_status === 'pending' && item.source !== 'old_certificate') {
                buttons += `<button class="btn btn-success btn-sm" onclick="showPaymentModal('${item.source}', ${item.id})" title="Pay">💰</button>`;
            }

            if (item.payment_status === 'paid' && item.certificate_status === 'approved') {
                buttons += `<button class="btn btn-info btn-sm" onclick="generateRecord('${item.source}', ${item.id})" title="Generate">⚙️</button>`;
            }

            if (item.certificate_status === 'generating') {
                buttons += `<button class="btn btn-complete btn-sm" onclick="completeRecord('${item.source}', ${item.id})" title="Complete">✔️</button>`;
            }

            if (canRenewCertificate(item)) {
                buttons += `<button class="btn btn-renew btn-sm" onclick="renewRecord('${item.source}', ${item.id})" title="Renew">🔄</button>`;
            }

            if (userPermissions.canDelete) {
                buttons += `<button class="btn btn-danger btn-sm" onclick="deleteRecord('${item.source}', ${item.id})" title="Delete">🗑️</button>`;
            }
            
            buttons += `</div>`;
            return buttons;
        }
    }
];

async function loadDashboardData() {
    showLoading(true);
    try {
        await loadUserPermissions();
        const response = await ApiService.get('dashboardData');
        const { individuals, institutionals, old_certificates } = response.data;

        const individualData = individuals.map(item => ({ ...item, source: 'individual' }));
        const institutionalData = institutionals.map(item => ({ ...item, source: 'institutional' }));
        const oldCertData = old_certificates.map(item => ({ 
            ...item, 
            source: 'old_certificate',
            name: item.company,
            certificate_class: item.certificate_class,
            created_at: item.created_at,
            email: item.email,
            id: item.id
        }));

        data = [...individualData, ...institutionalData, ...oldCertData];
        
        data.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));

        updateStatistics(individuals, institutionals, old_certificates);
        applyFilters(); 

    } catch (error) {
        console.error('Failed to load dashboard data:', error);
        showNotification({ type: 'error', message: 'Failed to load dashboard data: ' + error.message });
        showEmptyState('Failed to load data. Please try again.');
    } finally {
        showLoading(false);
    }
}

function updateStatistics(individuals, institutionals, oldCerts) {
    const totalApplications = individuals.length + institutionals.length + oldCerts.length;
    const individualCount = individuals.length;
    const institutionalCount = institutionals.length;
    const pendingCount = [...individuals, ...institutionals].filter(item => item.payment_status === 'pending').length;
    const paidCount = [...individuals, ...institutionals].filter(item => item.payment_status === 'paid').length;
    const oldCertCount = oldCerts.length;

    document.getElementById('total-applications').textContent = totalApplications;
    document.getElementById('individual-count').textContent = individualCount;
    document.getElementById('institutional-count').textContent = institutionalCount;
    document.getElementById('pending-count').textContent = pendingCount;
    document.getElementById('paid-count').textContent = paidCount;
    document.getElementById('old-cert-count').textContent = oldCertCount;

    document.getElementById('total-applications').closest('.stat-card').onclick = () => preFilterData({ type: 'all' });
    document.getElementById('individual-count').closest('.stat-card').onclick = () => preFilterData({ type: 'individual' });
    document.getElementById('institutional-count').closest('.stat-card').onclick = () => preFilterData({ type: 'institutional' });
    document.getElementById('pending-count').closest('.stat-card').onclick = () => preFilterData({ payment: 'pending' });
    document.getElementById('paid-count').closest('.stat-card').onclick = () => preFilterData({ payment: 'paid' });
    document.getElementById('old-cert-count').closest('.stat-card').onclick = () => preFilterData({ type: 'old_certificate' });
}

function preFilterData(filter) {
    resetFilters();
    currentPreFilter = filter;

    if (filter.type) {
        if (filter.type === 'application' || filter.type === 'all') {
            document.getElementById('filter-type').value = "";
        } else {
            document.getElementById('filter-type').value = filter.type;
        }
    }
    if (filter.payment) {
        document.getElementById('filter-payment-status').value = filter.payment;
    }
    
    applyFilters();
    
    const recentSection = document.querySelector('.recent-section');
    if (recentSection) {
        recentSection.scrollIntoView({ behavior: 'smooth' });
    }
}


function applyFilters() {
    const searchTerm = document.getElementById('filter-search').value.toLowerCase();
    const dateFrom = document.getElementById('filter-date-from').value;
    const dateTo = document.getElementById('filter-date-to').value;
    const type = document.getElementById('filter-type').value;
    const certClass = document.getElementById('filter-cert-class').value;
    const certStatus = document.getElementById('filter-cert-status').value;
    const paymentStatus = document.getElementById('filter-payment-status').value;
    const company = document.getElementById('filter-company').value;

    filteredData = data.filter(item => {
        if (searchTerm) {
            const applicantName = (item.applicant_name || '').toLowerCase();
            const organization = (item.organization || '').toLowerCase();
            const email = (item.email || '').toLowerCase();
            const phone = (item.phone_number || '').toLowerCase();
            const companyName = (item.company || '').toLowerCase();

            const startsWithSearch = 
                applicantName.startsWith(searchTerm) ||
                organization.startsWith(searchTerm) ||
                email.startsWith(searchTerm) ||
                phone.startsWith(searchTerm) ||
                companyName.startsWith(searchTerm);

            if (!startsWithSearch) {
                return false;
            }
        }

        const itemDate = item.created_at.split(' ')[0];

        if (dateFrom && itemDate < dateFrom) return false;
        if (dateTo && itemDate > dateTo) return false;
        if (type && item.source !== type) return false;
        if (certClass && item.certificate_class != certClass) return false;
        if (company && item.company !== company) return false;
        
        if (certStatus) {
            if (item.source === 'old_certificate') {
            } else if (item.certificate_status !== certStatus) {
                return false;
            }
        }

        if (paymentStatus) {
            if (item.source === 'old_certificate') {
                return false;
            } else if (item.payment_status !== paymentStatus) {
                return false;
            }
        }
        
        if (currentPreFilter) {
            if (currentPreFilter.type === 'application' && (item.source !== 'individual' && item.source !== 'institutional')) {
                return false;
            }
        }

        return true;
    });

    sortData();

    currentPage = 1;
    renderTableWithPagination();
}

function sortData() {
    const sortValue = document.getElementById('filter-sort').value;

    const sortFunctions = {
        'date_desc': (a, b) => new Date(b.created_at) - new Date(a.created_at),
        'date_asc': (a, b) => new Date(a.created_at) - new Date(b.created_at),
        'name_asc': (a, b) => (a.applicant_name || a.organization || '').localeCompare(b.applicant_name || b.organization || ''),
        'name_desc': (a, b) => (b.applicant_name || b.organization || '').localeCompare(a.applicant_name || a.organization || ''),
        'expiry_asc': (a, b) => {
            const dateA = a.expiry_date ? new Date(a.expiry_date) : new Date('9999-12-31');
            const dateB = b.expiry_date ? new Date(b.expiry_date) : new Date('9999-12-31');
            return dateA - dateB;
        },
        'expiry_desc': (a, b) => {
            const dateA = a.expiry_date ? new Date(a.expiry_date) : new Date('1970-01-01');
            const dateB = b.expiry_date ? new Date(b.expiry_date) : new Date('1970-01-01');
            return dateB - dateA;
        }
    };

    if (sortFunctions[sortValue]) {
        filteredData.sort(sortFunctions[sortValue]);
    }
}

function resetFilters() {
    document.getElementById('filter-search').value = '';
    document.getElementById('filter-date-from').value = '';
    document.getElementById('filter-date-to').value = '';
    document.getElementById('filter-type').value = '';
    document.getElementById('filter-cert-class').value = '';
    document.getElementById('filter-cert-status').value = '';
    document.getElementById('filter-payment-status').value = '';
    document.getElementById('filter-company').value = '';
    document.getElementById('filter-sort').value = 'date_desc';
    currentPreFilter = null;
    applyFilters();
}


function formatDate(dateString) {
    if (!dateString) return 'N/A';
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

function showLoading(show) {
    const tbody = document.getElementById('dynamic-table-body');
    if (!tbody) return;
    
    if (show) {
        tbody.innerHTML = '<tr><td colspan="10" style="text-align:center; padding: 20px;">Loading...</td></tr>';
    }
}

function showEmptyState(message = 'No applications found') {
    if (!window.DynamicTableRenderer) {
        console.error("DynamicTableRenderer not loaded");
        return;
    }
    window.DynamicTableRenderer.render([], columnConfig, { pagination: false });
    const tbody = document.getElementById('dynamic-table-body');
    if (tbody) {
        tbody.innerHTML = `<tr><td colspan="10" style="text-align:center; padding: 20px;">${message}</td></tr>`;
    }
    updatePaginationInfo(0, 0, 0);
    updatePaginationControls(1, 1, 0);
}

function renderTableWithPagination() {
    if (!window.DynamicTableRenderer) {
        console.error("DynamicTableRenderer not loaded");
        return;
    }

    const totalItems = filteredData.length;
    const totalPages = Math.ceil(totalItems / itemsPerPage);
    
    if (currentPage > totalPages && totalPages > 0) {
        currentPage = totalPages;
    }
    
    const startIndex = (currentPage - 1) * itemsPerPage;
    const endIndex = Math.min(startIndex + itemsPerPage, totalItems);
    const pageData = filteredData.slice(startIndex, endIndex);


    window.DynamicTableRenderer.render(pageData, columnConfig, { 
        pagination: true,
        startIndex: startIndex 
    });

    updatePaginationInfo(startIndex + 1, endIndex, totalItems);
    updatePaginationControls(currentPage, totalPages, totalItems);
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


function viewRecord(source, id) {
    let url;
    if (source === 'individual' || source === 'institutional') {
        url = `/${source}?id=${id}&view=true`;
    } else if (source === 'old_certificate') {
        url = `/viewoldcertificate?id=${id}`;
    }
    if (url) {
        window.location.href = url;
    }
}

function editRecord(source, id) {
    let url;
    if (source === 'individual' || source === 'institutional') {
        url = `/${source}?id=${id}&edit=true`;
    } else if (source === 'old_certificate') {
        url = `/editoldcertificate?id=${id}`;
    }
    if (url) {
        window.location.href = url;
    }
}


function renewRecord(source, id) {
    let url;
    if (source === 'individual' || source === 'institutional') {
        url = `/${source}?id=${id}&renew=true`;
    } else if (source === 'old_certificate') {
        url = `/individual?renew_old=${id}`;
    }
    if (url) {
        window.location.href = url;
    }
}


async function payRecord(source, id) {
    showPaymentModal(source, id);
}


function showPaymentModal(source, id) {

    const existingModal = document.getElementById('paymentModal');
    if (existingModal) existingModal.remove();

    const modalHtml = `
        <div id="paymentModal" class="modal-overlay" style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: flex; justify-content: center; align-items: center; z-index: 1000;">
            <div class="modal-content" style="background: white; padding: 30px; border-radius: 12px; max-width: 500px; width: 90%; max-height: 90vh; overflow-y: auto;">
                <h2 style="margin-top: 0; border-bottom: 2px solid #007bff; padding-bottom: 10px;">💰 Process Payment</h2>
                <form id="paymentForm">
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: bold;">Payment Mode <span style="color: red;">*</span></label>
                        <select id="paymentMode" name="paymentMode" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;" onchange="toggleTransactionCode()">
                            <option value="">Select Payment Mode</option>
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="online">Online Payment</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>
                    <div id="transactionCodeWrapper" style="margin-bottom: 20px; display: none;">
                        <label style="display: block; margin-bottom: 5px; font-weight: bold;">Transaction Code / Reference</label>
                        <input type="text" id="transactionCode" name="transactionCode" placeholder="Enter transaction reference" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box;">
                    </div>
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: bold;">Notes (Optional)</label>
                        <textarea id="paymentNotes" name="paymentNotes" rows="3" placeholder="Any additional notes..." style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box;"></textarea>
                    </div>
                    <div style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="button" onclick="closePaymentModal()" style="padding: 10px 20px; border: 1px solid #ddd; background: var(--error-color); border-radius: 6px; cursor: pointer;">Cancel</button>
                        <button type="button" onclick="processPayment('${source}', ${id})" style="padding: 10px 20px; border: none; background: #28a745; color: white; border-radius: 6px; cursor: pointer;">Confirm Payment</button>
                    </div>
                </form>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modalHtml);
}


function toggleTransactionCode() {
    const mode = document.getElementById('paymentMode').value;
    const wrapper = document.getElementById('transactionCodeWrapper');
    const input = document.getElementById('transactionCode');
    
    if (mode && mode !== 'cash') {
        wrapper.style.display = 'block';
    } else {
        wrapper.style.display = 'none';
        input.value = '';
    }
}

function closePaymentModal() {
    const modal = document.getElementById('paymentModal');
    if (modal) modal.remove();
}

async function processPayment(source, id) {
    const mode = document.getElementById('paymentMode').value;
    const transactionCode = document.getElementById('transactionCode').value;
    const notes = document.getElementById('paymentNotes').value;
    
    if (!mode) {
        showNotification({ type: 'error', message: 'Please select a payment mode' });
        return;
    }

    try {
        const formData = new FormData();
        formData.append('paymentStatus', 'paid');
        formData.append('paymentMode', mode);
        if (transactionCode) {
            formData.append('paymentReference', transactionCode);
        }
        if (notes) {
            formData.append('paymentNotes', notes);
        }
        formData.append('paymentAt', new Date().toISOString().slice(0, 19).replace('T', ' '));

        const response = await ApiService.update(source, id, formData);

        closePaymentModal();
        
        showNotification({
            type: 'success',
            message: response.message || 'Payment recorded successfully!'
        });

        await loadDashboardData();
    } catch (error) {
        console.error('Failed to record payment:', error);
        showNotification({
            type: 'error',
            message: 'Failed to record payment: ' + error.message
        });
    }
}


async function generateRecord(source, id) {
    if (!confirm('Start certificate generation for this application?')) return;

    try {
        const formData = new FormData();
        formData.append('certificateStatus', 'generating');
        const response = await ApiService.update(source, id, formData);

        showNotification({
            type: 'success',
            message: response.message || 'Certificate generation started.'
        });

        await loadDashboardData();
    } catch (error) {
        console.error('Failed to update certificate status:', error);
        showNotification({
            type: 'error',
            message: 'Failed to start generation: ' + error.message
        });
    }
}


async function completeRecord(source, id) {
    if (!confirm('Mark certificate as complete? This will send a notification email to the applicant.')) return;

    try {
        const formData = new FormData();
        formData.append('certificateStatus', 'complete');
        const response = await ApiService.update(source, id, formData);

        showNotification({
            type: 'success',
            message: response.message || 'Certificate completed and notification sent.'
        });

        await loadDashboardData();
    } catch (error) {
        console.error('Failed to complete certificate:', error);
        showNotification({
            type: 'error',
            message: 'Failed to complete: ' + error.message
        });
    }
}

async function deleteRecord(source, id) {
    if (!confirm('Are you sure you want to delete this application? This action cannot be undone.')) return;

    try {
        await ApiService.remove(source, id);
        showNotification({
            type: 'success',
            message: 'Application deleted successfully.'
        });
        await loadDashboardData();
    } catch (error) {
        console.error('Failed to delete application:', error);
        showNotification({
            type: 'error',
            message: 'Failed to delete: ' + error.message
        });
    }
}

async function loadUserPermissions() {

    if (permissionsLoaded) {
        return userPermissions;
    }
    
    try {
        const response = await ApiService.get('admin', 'current');
        if (response.status === 'success' && response.data) {
            const admin = response.data;
            

            if (admin.role === 'super_admin') {
                userPermissions.canEdit = true;
                userPermissions.canDelete = true;
            } else if (admin.role === 'admin') {
                const permissions = admin.permissions ? JSON.parse(admin.permissions) : [];
                userPermissions.canEdit = permissions.includes('edit');
                userPermissions.canDelete = permissions.includes('delete');
            }

            
permissionsLoaded = true;
        }
    } catch (error) {
        console.error('Failed to load permissions:', error);
    }
    
    return userPermissions;
}


function showAuthRequired() {
    showEmptyState('Administrator authentication required. Please login first.');
    

    const tbody = document.getElementById('dynamic-table-body');
    if (tbody) {
        tbody.innerHTML = `
            <tr>
                <td colspan="10" style="text-align: center; padding: 40px;">
                    <div style="color: #666; margin-bottom: 20px;">
                        🔒 Administrator authentication required
                    </div>
                    <button onclick="window.location.href='/adminlogin'" 
                            class="btn btn-primary">
                        Login as Administrator
                    </button>
                </td>
            </tr>
        `;
    }
    

    const statsIds = ['total-applications', 'individual-count', 'institutional-count', 'pending-count', 'paid-count', 'old-cert-count'];
    statsIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.textContent = '0';
    });
}


document.addEventListener('DOMContentLoaded', async () => {
    let attempts = 0;
    while (!window.ApiService && attempts < 50) {
        await new Promise(resolve => setTimeout(resolve, 100));
        attempts++;
    }
    if (!window.ApiService) {
        console.error("ApiService not available");
        return;
    }
    loadDashboardData();
});


function showPaymentDetails(source, id) {
    const record = data.find(item => item.source === source && item.id === id);
    if (!record) return;
    
    const details = `
Payment Status: ${(record.payment_status || 'N/A').toUpperCase()}
Payment Mode: ${record.payment_mode || 'N/A'}
Payment Reference: ${record.payment_reference || 'N/A'}
Payment Date: ${record.payment_at ? formatDate(record.payment_at) : 'N/A'}
Payment Notes: ${record.payment_notes || 'N/A'}
    `.trim();
    
    alert(details);
}