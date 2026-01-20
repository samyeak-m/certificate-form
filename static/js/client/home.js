let data = [];
let filteredData = [];


function getExpiryDate(item) {
    return item.expiry_date || null;
}


function isCertificateExpiringOrExpired(item) {
    const expiryDate = getExpiryDate(item);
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
    if (item.source === 'old_certificate') return false;
    
    const nonEditableStatuses = ['generating', 'complete'];
    return !nonEditableStatuses.includes(item.certificate_status);
}


function canRenewCertificate(item) {
    if (item.source === 'old_certificate') {
        return isCertificateExpiringOrExpired(item);
    }
    return item.certificate_status === 'complete' && isCertificateExpiringOrExpired(item);
}

const columnConfig = [
    { header: "SN", renderCell: (item, cellValue, idx) => idx + 1, resizable: false, sortable: false },
    { header: "Date", dataKey: "created_at", resizable: true, sortable: true, renderCell: (item, cellValue) => formatDate(cellValue) },
    {
        header: "Type",
        dataKey: "source",
        resizable: true,
        sortable: true,
        renderCell: (item, cellValue) => {
            if (cellValue === 'individual') {
                return '<span class="type-badge type-individual">Individual</span>';
            } else if (cellValue === 'institutional') {
                return '<span class="type-badge type-institutional">Institutional</span>';
            }
            return '<span class="type-badge type-old">Old Certificate</span>';
        }
    },
    {
        header: "Name/Organization",
        dataKey: "name",
        resizable: true,
        sortable: true,
        renderCell: (item) => {
            if (item.source === 'individual') {
                const name = [item.first_name, item.middle_name, item.last_name]
                    .filter(n => n)
                    .join(' ');
                return name || item.email || '-';
            } else if (item.source === 'institutional') {
                return item.organization || item.email || '-';
            }
            return item.email || '-';
        }
    },
    { 
        header: "Email", 
        dataKey: "email", 
        resizable: true, 
        sortable: true 
    },
    { 
        header: "Certificate Class", 
        dataKey: "certificate_class", 
        resizable: true, 
        sortable: true, 
        renderCell: (item, cellValue) => cellValue ? `Class ${cellValue}` : 'N/A' 
    },
    {
        header: "Payment Status",
        dataKey: "payment_status",
        resizable: true,
        sortable: true,
        renderCell: (item, cellValue) => {

            if (item.source === 'old_certificate') {
                return '-';
            }
            const status = cellValue || 'pending';
            return `<span class="status-badge status-${status}">${(status || 'pending').toUpperCase()}</span>`;
        }
    },
    {
        header: "Certificate Status",
        dataKey: "certificate_status",
        resizable: true,
        sortable: true,
        renderCell: (item, cellValue) => {

            if (item.source === 'old_certificate') {
                const expiryStatus = getExpiryStatus(item);
                return `<span class="status-badge ${expiryStatus.class}">${expiryStatus.label}</span>`;
            }
            
            const status = cellValue || 'pending';
            const labels = {
                pending: 'PENDING',
                approved: 'APPROVED',
                generating: 'GENERATING',
                complete: 'COMPLETE'
            };
            return `<span class="status-badge status-${status}">${labels[status] || status.toUpperCase()}</span>`;
        }
    },
    {
        header: "Actions",
        renderCell: (item) => {
            let buttons = '';
            

            if (item.source === 'old_certificate') {
                buttons += `<button class="btn btn-info btn-sm" onclick="viewOldCertificate(${item.id})" title="View Details">👁️</button>`;
            } else {
                buttons += `<button class="btn btn-info btn-sm" onclick="viewRecord('${item.source}', ${item.id})" title="View Details">👁️</button>`;
            }


            if (isCertificateEditable(item)) {
                buttons += ` <button class="btn btn-warning btn-sm" onclick="editRecord('${item.source}', ${item.id})" title="Edit">✏️</button>`;
            }


            if (canRenewCertificate(item)) {
                buttons += ` <button class="btn btn-success btn-sm" onclick="renewRecord('${item.source}', ${item.id})" title="Renew">🔄 Renew</button>`;
            }

            return buttons;
        }
    }
];

function getExpiryStatus(item) {
    const expiryDate = getExpiryDate(item);
    if (!expiryDate) return { label: 'NOT SET', class: 'status-failed' };
    
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const expiry = new Date(expiryDate);
    expiry.setHours(0, 0, 0, 0);
    
    const diffTime = expiry - today;
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    if (diffDays < 0) {
        return { label: 'EXPIRED', class: 'status-failed' };
    } else if (diffDays <= 7) {
        return { label: 'CRITICAL (< 7 days)', class: 'status-failed' };
    } else if (diffDays <= 30) {
        return { label: 'EXPIRING SOON', class: 'status-pending' };
    }
    return { label: 'VALID', class: 'status-paid' };
}

async function loadData() {
    try {
        showLoading(true);
        

        const individualRes = await ApiService.list('individual');
        const institutionalRes = await ApiService.list('institutional');
        const oldCertRes = await ApiService.list('oldcertificate');


        const individuals = Array.isArray(individualRes) ? individualRes : (individualRes.data || []);
        const institutionals = Array.isArray(institutionalRes) ? institutionalRes : (institutionalRes.data || []);
        const oldCerts = Array.isArray(oldCertRes) ? oldCertRes : (oldCertRes.data || []);


        const allData = [
            ...individuals.map(item => ({ ...item, source: 'individual' })),
            ...institutionals.map(item => ({ ...item, source: 'institutional' })),
            ...oldCerts.map(item => ({ ...item, source: 'old_certificate' }))
        ];

        data = allData;
        filteredData = [...data];
        
        updateStatistics(individuals, institutionals, oldCerts);
        renderTable(filteredData);
        
    } catch (error) {
        console.error('Error loading data:', error);
        showNotification({ type: 'error', message: 'Failed to load certificates: ' + error.message });
        showEmptyState('Error loading certificates');
    } finally {
        showLoading(false);
    }
}

function updateStatistics(individuals = [], institutionals = [], oldCerts = []) {
    const totalCount = data.length;
    const completedCount = data.filter(item => 
        item.certificate_status === 'complete' || item.source === 'old_certificate'
    ).length;
    const pendingPaymentCount = data.filter(item => 
        item.payment_status === 'pending' && item.source !== 'old_certificate'
    ).length;
    const processingCount = data.filter(item => 
        item.certificate_status === 'generating' && item.source !== 'old_certificate'
    ).length;
    const oldCertCount = oldCerts.length;

    const totalEl = document.getElementById('totalCount');
    const completedEl = document.getElementById('completedCount');
    const pendingEl = document.getElementById('pendingCount');
    const processingEl = document.getElementById('processingCount');
    const oldCertEl = document.getElementById('oldCertCount');

    if (totalEl) totalEl.textContent = totalCount;
    if (completedEl) completedEl.textContent = completedCount;
    if (pendingEl) pendingEl.textContent = pendingPaymentCount;
    if (processingEl) processingEl.textContent = processingCount;
    if (oldCertEl) oldCertEl.textContent = oldCertCount;
}

function formatDate(dateString) {
    if (!dateString) return '-';
    try {
        return new Date(dateString).toLocaleDateString('en-US', { 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric' 
        });
    } catch (e) {
        return dateString;
    }
}

function showLoading(show) {
    const tbody = document.getElementById('dynamic-table-body');
    if (!tbody) return;
    
    if (show) {
        tbody.innerHTML = '<tr><td colspan="100%" style="text-align:center; padding: 40px;"><div style="display:inline-block; text-align:center;"><div style="font-size:24px; margin-bottom:10px;">⏳</div><p>Loading certificates...</p></div></td></tr>';
    }
}

function showEmptyState(message = 'No certificates found') {
    if (!window.DynamicTableRenderer) {
        setTimeout(() => showEmptyState(message), 100);
        return;
    }
    window.DynamicTableRenderer.render([], columnConfig);
    
    const tbody = document.getElementById('dynamic-table-body');
    if (tbody) {
        tbody.innerHTML = `<tr><td colspan="100%" style="text-align:center; padding: 40px;"><div style="display:inline-block; text-align:center;"><div style="font-size:48px; margin-bottom:10px;">📋</div><p>${message}</p></div></td></tr>`;
    }
}

function renderTable(dataToRender) {
    if (!window.DynamicTableRenderer) {
        setTimeout(() => renderTable(dataToRender), 100);
        return;
    }
    
    if (dataToRender.length === 0) {
        showEmptyState('No certificates found');
        return;
    }

    window.DynamicTableRenderer.render(dataToRender, columnConfig);
}

function filterData() {
    const typeFilter = document.getElementById('filterType')?.value || '';

    filteredData = data.filter((item) => {
        if (typeFilter && item.source !== typeFilter) return false;
        return true;
    });

    renderTable(filteredData);
}

function resetFilter() {
    const typeEl = document.getElementById('filterType');
    if (typeEl) typeEl.value = '';
    
    filteredData = [...data];
    renderTable(filteredData);
}

function viewRecord(source, id) {
    window.location.href = `/${source}?action=view&id=${id}`;
}

function viewOldCertificate(id) {
    window.location.href = `/viewoldcertificate?id=${id}`;
}

function editRecord(source, id) {
    window.location.href = `/${source}?action=edit&id=${id}`;
}

function renewRecord(source, id) {
    if (source === 'old_certificate') {

        window.location.href = `/renew?action=renew&oldcert=${id}`;
        return;
    }


    if (confirm('This will open the certificate form with your existing details for renewal.\n\nYou can update your information and submit a new application.\n\nContinue?')) {
        window.location.href = `/${source}?action=renew&id=${id}`;
    }
}


document.addEventListener('DOMContentLoaded', async () => {
    let attempts = 0;
    while (!window.ApiService && attempts < 50) {
        await new Promise((resolve) => setTimeout(resolve, 100));
        attempts++;
    }

    if (!window.ApiService) {
        showNotification({ type: 'error', message: 'API Service not available' });
        return;
    }

    await loadData();
});
