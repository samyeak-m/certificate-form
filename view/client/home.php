<script src="static/js/client/home.js"></script>

<?php
if (!isset($_SESSION['user_logged_in']) || !isset($_SESSION['user_email'])) {
    header('Location: /login');
    exit();
}

$controller = new Controller();
$controller->header('My Certificates');
?>

<div class="dashboard-container" style="max-width: 1400px; margin: 20px auto; padding: 20px;">
    <div class="dashboard-header" style="text-align: center; margin-bottom: 30px; padding: 30px; background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-hover-color) 100%); border-radius: 15px; color: white;">
        <h1 style="margin: 0 0 10px 0; color: white; border: none; padding: 0;">📋 My Certificates</h1>
        <p style="margin: 0; opacity: 0.9;">Welcome, <?php echo htmlspecialchars($_SESSION['user_email']); ?></p>
    </div>

    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px; margin-bottom: 30px;">
        <div class="stat-card" style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <div style="font-size: 2rem;">📊</div>
            <h3 id="totalCount" style="margin: 10px 0 5px 0; color: var(--primary-color); font-size: 2rem;">0</h3>
            <p style="margin: 0; color: var(--text-medium);">Total Certificates</p>
        </div>
        <div class="stat-card" style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <div style="font-size: 2rem;">✅</div>
            <h3 id="completedCount" style="margin: 10px 0 5px 0; color: var(--success-color); font-size: 2rem;">0</h3>
            <p style="margin: 0; color: var(--text-medium);">Completed</p>
        </div>
        <div class="stat-card" style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <div style="font-size: 2rem;">⏳</div>
            <h3 id="pendingCount" style="margin: 10px 0 5px 0; color: var(--warning-color); font-size: 2rem;">0</h3>
            <p style="margin: 0; color: var(--text-medium);">Pending Payment</p>
        </div>
        <div class="stat-card" style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <div style="font-size: 2rem;">🔄</div>
            <h3 id="processingCount" style="margin: 10px 0 5px 0; color: var(--info-color); font-size: 2rem;">0</h3>
            <p style="margin: 0; color: var(--text-medium);">Processing</p>
        </div>
        <div class="stat-card" style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <div style="font-size: 2rem;">📜</div>
            <h3 id="oldCertCount" style="margin: 10px 0 5px 0; color: #6c757d; font-size: 2rem;">0</h3>
            <p style="margin: 0; color: var(--text-medium);">Old Certificates</p>
        </div>
    </div>

    <div class="filter-section" style="margin: 20px 0; padding: 20px; background: #f5f5f5; border-radius: 8px;">
        <h3>Filter Certificates</h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 15px;">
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
                <label for="filterPayment" style="display: block; margin-bottom: 5px; font-weight: bold;">Payment Status:</label>
                <select id="filterPayment" onchange="filterData()" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                    <option value="">All</option>
                    <option value="pending">Pending</option>
                    <option value="paid">Paid</option>
                </select>
            </div>
            <div>
                <label for="filterStatus" style="display: block; margin-bottom: 5px; font-weight: bold;">Certificate Status:</label>
                <select id="filterStatus" onchange="filterData()" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                    <option value="">All</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="generating">Generating</option>
                    <option value="complete">Complete</option>
                </select>
            </div>
            <div style="display: flex; align-items: flex-end;">
                <button onclick="resetFilter()" class="btn btn-secondary" style="padding: 8px 16px;">Reset</button>
            </div>
        </div>
    </div>

    <?php $controller->table(); ?>
</div>

<style>
.btn {
    padding: 8px 16px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-primary {
    background-color: var(--primary-color);
    color: white;
}

.btn-primary:hover {
    background-color: var(--primary-hover-color);
}

.btn-warning {
    background-color: #ffc107;
    color: #212529;
}

.btn-success {
    background-color: #28a745;
    color: white;
}

.btn-secondary {
    background-color: var(--secondary-color);
    color: white;
}

.btn-secondary:hover {
    background-color: var(--secondary-hover-color);
}

.btn-sm {
    padding: 4px 8px;
    font-size: 0.85rem;
}

.filter-section label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
}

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

.status-pending {
    background-color: #fff3e0;
    color: #ef6c00;
}

.status-paid, .status-complete {
    background-color: #e8f5e9;
    color: #2e7d32;
}

.status-approved {
    background-color: #e3f2fd;
    color: #1565c0;
}

.status-generating {
    background-color: #fff8e1;
    color: #f57f17;
}

.status-failed {
    background-color: #ffebee;
    color: #c62828;
}

#dynamic-data-table th:first-child,
#dynamic-data-table td:first-child {
    width: 50px;
    text-align: center;
    font-weight: bold;
}

#dynamic-data-table th:first-child {
    background-color: #f8f9fa;
}
</style>