<link rel="stylesheet" href="/static/css/desktop/admin/institutionaladmin.css">
<script src="/static/js/admin/oldcertificates.js"></script>

<?php
$controller = new Controller();
$controller->header('Old Certificates Management');
?>

<div class="admin-header">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2>Old Certificates Management</h2>
            <p>Manage historical certificate records for renewal tracking</p>
        </div>
        <button onclick="window.location.href='/addoldcertificate'" class="btn btn-success" style="padding: 12px 24px; font-size: 1rem;">
            ➕ Add Old Certificate
        </button>
    </div>
</div>

<div class="filter-section">
    <h3>Filter Certificates</h3>
    <div class="filter-grid">
        <div class="filter-group">
            <label for="filterEmail">Email:</label>
            <input type="text" id="filterEmail" placeholder="Search by email..." oninput="filterData()">
        </div>
        <div class="filter-group">
            <label for="filterType">Type:</label>
            <select id="filterType" onchange="filterData()">
                <option value="">All Types</option>
                <option value="individual">Individual</option>
                <option value="institutional">Institutional</option>
            </select>
        </div>
        <div class="filter-group">
            <label for="filterStatus">Status:</label>
            <select id="filterStatus" onchange="filterData()">
                <option value="">All Status</option>
                <option value="expired">Expired</option>
                <option value="expiring">Expiring Soon</option>
                <option value="active">Active</option>
            </select>
        </div>
        <div class="filter-actions">
            <button onclick="resetFilter()" class="btn btn-secondary">Reset</button>
            <button onclick="loadData()" class="btn btn-primary">Refresh</button>
        </div>
    </div>
</div>

<?php $controller->table(); ?>

<div class="pagination-controls">
    <div class="pagination-wrapper">
        <div class="items-per-page">
            <label for="itemsPerPage">Show:</label>
            <select id="itemsPerPage" onchange="changeItemsPerPage()">
                <option value="10">10</option>
                <option value="20" selected>20</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
        </div>
        <div id="pagination-info" class="pagination-info">
            Showing 0 - 0 of 0 entries
        </div>
        <div id="pagination-controls" class="pagination-nav"></div>
    </div>
</div>

<style>
textarea {
    width: 100%;
    padding: 10px 12px;
    border: 2px solid var(--gray-300, #dee2e6);
    border-radius: 6px;
    font-size: 0.95rem;
    font-family: inherit;
    resize: vertical;
}

textarea:focus {
    outline: none;
    border-color: var(--primary-color, #007bff);
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
}

.document-upload-item {
    display: flex;
    gap: 15px;
    align-items: flex-end;
    margin-bottom: 15px;
    padding: 15px;
    background: var(--gray-50, #f8f9fa);
    border-radius: 8px;
}

.document-upload-item .form-group {
    flex: 1;
    margin-bottom: 0;
}

.required-star {
    color: var(--error-color, #dc3545);
}
</style>