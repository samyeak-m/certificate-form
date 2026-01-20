<link rel="stylesheet" href="/static/css/desktop/admin/dashboard.css">
<script src="/static/js/client/renew.js"></script>

<?php
$controller = new Controller();
$controller->header('Renew Certificates');
?>

<div class="dashboard-container" style="max-width: 1400px; margin: 20px auto; padding: 20px;">
    <div class="dashboard-header" style="text-align: center; margin-bottom: 30px; padding: 30px; background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); border-radius: 15px; color: white;">
        <h1 style="margin: 0 0 10px 0; color: white; border: none; padding: 0;">🔄 Certificate Renewal</h1>
        <p style="margin: 0; opacity: 0.9;">Manage certificates that need renewal</p>
    </div>

    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
        <div class="stat-card" style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center;">
            <div style="font-size: 2rem;">⚠️</div>
            <h3 id="expiringCount" style="margin: 10px 0 5px 0; color: #f39c12; font-size: 2rem;">0</h3>
            <p style="margin: 0; color: var(--text-medium);">Expiring Soon</p>
        </div>
        <div class="stat-card" style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center;">
            <div style="font-size: 2rem;">❌</div>
            <h3 id="expiredCount" style="margin: 10px 0 5px 0; color: #e74c3c; font-size: 2rem;">0</h3>
            <p style="margin: 0; color: var(--text-medium);">Expired</p>
        </div>
        <div class="stat-card" style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center;">
            <div style="font-size: 2rem;">📋</div>
            <h3 id="totalRenewCount" style="margin: 10px 0 5px 0; color: var(--primary-color); font-size: 2rem;">0</h3>
            <p style="margin: 0; color: var(--text-medium);">Total Need Renewal</p>
        </div>
    </div>

    <div class="filter-section" style="margin: 20px 0; padding: 20px; background: #f5f5f5; border-radius: 8px;">
        <h3>Filter Certificates</h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 15px;">
            <div>
                <label for="filterSearch" style="display: block; margin-bottom: 5px; font-weight: bold;">Search:</label>
                <input type="text" id="filterSearch" placeholder="Search by name or email..." oninput="filterData()" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
            </div>
            <div>
                <label for="filterType" style="display: block; margin-bottom: 5px; font-weight: bold;">Type:</label>
                <select id="filterType" onchange="filterData()" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                    <option value="">All Types</option>
                    <option value="individual">Individual</option>
                    <option value="institutional">Institutional</option>
                    <option value="old_certificate">Old Certificate</option>
                </select>
            </div>
            <div>
                <label for="filterStatus" style="display: block; margin-bottom: 5px; font-weight: bold;">Status:</label>
                <select id="filterStatus" onchange="filterData()" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                    <option value="">All Status</option>
                    <option value="expired">Expired</option>
                    <option value="critical">Critical (< 7 days)</option>
                    <option value="warning">Expiring Soon (< 30 days)</option>
                </select>
            </div>
            <div style="display: flex; align-items: flex-end; gap: 10px;">
                <button onclick="resetFilter()" class="btn btn-secondary" style="padding: 8px 16px;">Reset</button>
                <button onclick="loadData()" class="btn btn-primary" style="padding: 8px 16px;">🔄 Refresh</button>
            </div>
        </div>
    </div>

    <div style="background: #fff3cd; border: 1px solid #ffc107; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
        <strong>ℹ️ Note:</strong> This page shows certificates that are expiring within 30 days or have already expired.
        <ul style="margin: 10px 0 0 20px;">
            <li><strong>Individual/Institutional:</strong> Click "Renew" to update your existing certificate details</li>
            <li><strong>Old Certificates:</strong> Click "Renew" to create a new certificate application</li>
        </ul>
    </div>

    <?php $controller->table(); ?>
</div>

<style>
.type-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.85rem;
    font-weight: 500;
}

.type-individual {
    background-color: #e3f2fd;
    color: #1565c0;
}

.type-institutional {
    background-color: #f3e5f5;
    color: #7b1fa2;
}

.type-old {
    background-color: #fff3e0;
    color: #ef6c00;
}

.status-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.85rem;
    font-weight: 500;
}

.status-failed {
    background-color: #ffebee;
    color: #c62828;
}

.status-pending {
    background-color: #fff3e0;
    color: #ef6c00;
}

.status-paid {
    background-color: #e8f5e9;
    color: #2e7d32;
}

.btn {
    padding: 6px 12px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.2s;
}

.btn-sm {
    padding: 4px 8px;
    font-size: 0.85rem;
}

.btn-primary {
    background-color: var(--primary-color, #007bff);
    color: white;
}

.btn-success {
    background-color: #28a745;
    color: white;
}

.btn-secondary {
    background-color: #6c757d;
    color: white;
}

.btn-info {
    background-color: #17a2b8;
    color: white;
}

.btn:hover {
    opacity: 0.9;
    transform: translateY(-1px);
}
</style>

<script>
function viewOldCertificate(id) {
    window.location.href = `/viewoldcertificate?id=${id}`;
}
</script>