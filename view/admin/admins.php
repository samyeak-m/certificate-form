<link rel="stylesheet" href="/static/css/desktop/admin/institutionaladmin.css">
<script src="/static/js/admin/admins.js"></script>

<?php
$controller = new Controller();
$controller->header('Admin Management');
?>

<div class="admin-header">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2>Admin Management</h2>
            <p>Manage system administrators and their permissions</p>
        </div>
        <button onclick="window.location.href='/addadmin'" class="btn btn-success" style="padding: 12px 24px; font-size: 1rem;">
            ➕ Add New Admin
        </button>
    </div>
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

<style>
.required-star {
    color: var(--error-color);
}

input[type="checkbox"] {
    width: auto;
    margin: 0;
}
</style>