
<link rel="stylesheet" href="/static/css/desktop/admin/institutionaladmin.css">

<?php
$controller = new Controller();
$controller->header('Price Management');
?>
<div class="admin-header">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2>Price Management</h2>
            <p>Manage certificate pricing for different classes, types, and companies</p>
        </div>
        <button onclick="window.location.href='/addprice'" class="btn btn-success" style="padding: 12px 24px; font-size: 1rem;">
            ➕ Add New Price
        </button>
    </div>
</div>
<div class="filter-section">
    <h3>Filter Prices</h3>
    <div class="filter-grid">
        <div class="filter-group">
            <label for="filterClass">Class:</label>
            <select id="filterClass" onchange="filterData()">
                <option value="">All Classes</option>
                <option value="2">Class 2</option>
                <option value="3">Class 3</option>
            </select>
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
            <label for="filterValidity">Validity:</label>
            <select id="filterValidity" onchange="filterData()">
                <option value="">All Validities</option>
                <option value="YEAR1">1 Year</option>
                <option value="YEAR2">2 Years</option>
                <option value="YEAR3">3 Years</option>
            </select>
        </div>
        <div class="filter-group">
            <label for="filterPriceMin">Min Price:</label>
            <input type="number" id="filterPriceMin" placeholder="Min" oninput="filterData()">
        </div>
        <div class="filter-group">
            <label for="filterPriceMax">Max Price:</label>
            <input type="number" id="filterPriceMax" placeholder="Max" oninput="filterData()">
        </div>
        <div class="filter-actions">
            <button onclick="resetFilter()" class="btn btn-secondary">Reset</button>
            <button onclick="loadData()" class="btn btn-primary">Refresh</button>
        </div>
    </div>
</div>

<?php $controller->table(); ?>

<script src="/static/js/admin/prices.js"></script>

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
.price-cell {
    font-weight: 600;
    color: #28a745;
}
</style>


