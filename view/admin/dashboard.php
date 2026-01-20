<link rel="stylesheet" href="/static/css/desktop/admin/dashboard.css">

<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_role'])) {
    header("Location: /adminlogin");
    exit();
}

$controller = new Controller();
$controller->header('Admin Dashboard');
?>

<div class="dashboard-container">
    <div class="dashboard-header">
        <h1>📊 Admin Dashboard</h1>
        <p>Manage certificate applications and system administration</p>
    </div>

    <div class="quick-actions">
        <h2>Quick Actions</h2>
        <div class="actions-grid">
            <div class="action-card" onclick="window.location.href='/individual'">
                <div class="action-icon">👤</div>
                <h3>Add Individual Application</h3>
                <p>Create new individual certificate application</p>
                <button class="btn btn-primary">Create Individual</button>
            </div>

            <div class="action-card" onclick="window.location.href='/institutional'">
                <div class="action-icon">🏢</div>
                <h3>Add Institutional Application</h3>
                <p>Create new institutional certificate application</p>
                <button class="btn btn-primary">Create Institutional</button>
            </div>

            <div class="action-card" onclick="window.location.href='/oldcertificates'">
                <div class="action-icon">📜</div>
                <h3>Old Certificates</h3>
                <p>Manage historical certificate records</p>
                <button class="btn btn-secondary">Manage Certificates</button>
            </div>

            <?php if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'super_admin'): ?>
            <div class="action-card" onclick="window.location.href='/admins'">
                <div class="action-icon">👥</div>
                <h3>Admin Management</h3>
                <p>Manage system administrators</p>
                <button class="btn btn-secondary">Manage Admins</button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="statistics-section">
        <h2>Overview Statistics</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-content">
                    <h3 id="total-applications">0</h3>
                    <p>Total Applications</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">👤</div>
                <div class="stat-content">
                    <h3 id="individual-count">0</h3>
                    <p>Individual Applications</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">🏢</div>
                <div class="stat-content">
                    <h3 id="institutional-count">0</h3>
                    <p>Institutional Applications</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-content">
                    <h3 id="pending-count">0</h3>
                    <p>Pending Payments</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-content">
                    <h3 id="paid-count">0</h3>
                    <p>Paid Applications</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📜</div>
                <div class="stat-content">
                    <h3 id="old-cert-count">0</h3>
                    <p>Old Certificates</p>
                </div>
            </div>
        </div>
    </div>

    <div class="filter-section">
        <h2>Filter Applications</h2>
        <div class="filter-grid">
            <div class="filter-group">
                <label for="filter-date-from">From Date:</label>
                <input type="date" id="filter-date-from" onchange="applyFilters()">
            </div>
            <div class="filter-group">
                <label for="filter-date-to">To Date:</label>
                <input type="date" id="filter-date-to" onchange="applyFilters()">
            </div>
            <div class="filter-group">
                <label for="filter-type">Type:</label>
                <select id="filter-type" onchange="applyFilters()">
                    <option value="">All Types</option>
                    <option value="individual">Individual</option>
                    <option value="institutional">Institutional</option>
                    <option value="old_certificate">Old Certificate</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="filter-cert-class">Certificate Class:</label>
                <select id="filter-cert-class" onchange="applyFilters()">
                    <option value="">All Classes</option>
                    <option value="2">Class 2</option>
                    <option value="3">Class 3</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="filter-cert-status">Cert Status:</label>
                <select id="filter-cert-status" onchange="applyFilters()">
                    <option value="">All Statuses</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="generating">Generating</option>
                    <option value="complete">Complete</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="filter-payment-status">Payment Status:</label>
                <select id="filter-payment-status" onchange="applyFilters()">
                    <option value="">All Statuses</option>
                    <option value="pending">Pending</option>
                    <option value="paid">Paid</option>
                    <option value="failed">Failed</option>
                    <option value="refunded">Refunded</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="filter-company">Company:</label>
                <select id="filter-company" onchange="applyFilters()">
                    <option value="">All Companies</option>
                    <option value="EBPS (Municipality)">EBPS (Municipality)</option>
                    <option value="ECHS (Indian Embassy)">ECHS (Indian Embassy)</option>
                    <option value="Ncell Vendor">Ncell Vendor</option>
                    <option value="GIOMS (Government)">GIOMS (Government)</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="filter-sort">Sort By:</label>
                <select id="filter-sort" onchange="applyFilters()">
                    <option value="date_desc">Date (Newest First)</option>
                    <option value="date_asc">Date (Oldest First)</option>
                    <option value="name_asc">Name/Org (A-Z)</option>
                    <option value="name_desc">Name/Org (Z-A)</option>
                    <option value="expiry_desc">Expiry Date (Furthest)</option>
                    <option value="expiry_asc">Expiry Date (Soonest)</option>
                </select>
            </div>
            <div class="filter-group filter-group-search">
                <label for="filter-search">Search:</label>
                <input type="text" id="filter-search" oninput="applyFilters()" placeholder="Search by name, org, email, phone, or company...">
            </div>
            <div class="filter-actions">
                <button onclick="resetFilters()" class="btn btn-secondary">Reset Filters</button>
            </div>
        </div>
    </div>

    <div class="recent-section">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2>Recent Applications</h2>
            <button onclick="loadDashboardData()" class="btn btn-secondary">🔄 Refresh</button>
        </div>
        
        <?php $controller->table(); ?>
        
        <div class="pagination-controls">
            <div class="pagination-wrapper">
                <div class="items-per-page">
                    <label for="itemsPerPage">Show:</label>
                    <select id="itemsPerPage" onchange="changeItemsPerPage()">
                        <option value="10" selected>10</option>
                        <option value="20">20</option>
                        <option value="50">50</option>
                    </select>
                </div>
                <div id="pagination-info" class="pagination-info">
                    Showing 0 - 0 of 0 entries
                </div>
                <div id="pagination-controls" class="pagination-nav"></div>
            </div>
        </div>
    </div>
</div>

<script src="/static/js/admin/dashboard.js"></script>