<?php
$controller = new Controller();
$controller->header("View Old Certificate");
?>

<link rel="stylesheet" href="/static/css/desktop/admin/institutionaladmin.css">
<link rel="stylesheet" href="/static/css/desktop/client/layout/form.css">

<div class="admin-header">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Certificate Details (Read-Only)</h2>
        <button onclick="window.history.back()" class="btn btn-secondary">Back</button>
    </div>
</div>

<div class="form-container">
    <form id="viewOldCertificateForm">
        <div class="form-section">
            <h3>Certificate Information</h3>
            
            <div class="form-group">
                <label>Certificate ID</label>
                <input type="text" id="certificateId" readonly>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" id="email" readonly>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="form-group">
                    <label>Certificate Type</label>
                    <input type="text" id="certificateType" readonly>
                </div>

                <div class="form-group">
                    <label>Certificate Class</label>
                    <input type="text" id="certificateClass" readonly>
                </div>
            </div>

            <div class="form-group">
                <label>Expiry Date</label>
                <input type="text" id="expiryDate" readonly>
            </div>

            <div class="form-group" id="companyGroup" style="display: none;">
                <label>Company Name</label>
                <input type="text" id="companyName" readonly>
            </div>

            <div class="form-group">
                <label>Notes</label>
                <textarea id="notes" readonly style="height: 100px; resize: none;"></textarea>
            </div>
        </div>

        <div class="form-section">
            <h3>Supporting Documents</h3>
            <div id="document-uploads"></div>
        </div>

        <div class="form-actions">
            <button type="button" onclick="window.history.back()" class="btn btn-secondary">Close</button>
        </div>
    </form>
</div>

<style>
    .form-section {
        margin-bottom: 30px;
    }

    .form-section h3 {
        border-bottom: 2px solid #007bff;
        padding-bottom: 10px;
        margin-bottom: 20px;
        color: #333;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #555;
    }

    .form-group input[readonly],
    .form-group textarea[readonly] {
        background-color: #f5f5f5;
        cursor: default;
        border: 1px solid #ddd;
        padding: 10px;
        border-radius: 4px;
        width: 100%;
        font-family: inherit;
    }

    .document-upload-item {
        background: #f9f9f9;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        border: 1px solid #dee2e6;
        display: flex;
        gap: 20px;
        align-items: flex-start;
    }

    .document-upload-item img {
        max-width: 100%;
        height: auto;
        border-radius: 6px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }

    .form-actions {
        margin-top: 30px;
        display: flex;
        gap: 10px;
        justify-content: flex-end;
    }

    .btn {
        padding: 10px 20px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-weight: 500;
        transition: all 0.3s ease;
    }

    .btn-secondary {
        background-color: #6c757d;
        color: white;
    }

    .btn-secondary:hover {
        background-color: #5a6268;
    }

    input[readonly] {
        background-color: #f5f5f5 !important;
    }
</style>

<script src="/static/js/client/viewoldcertificate.js"></script>