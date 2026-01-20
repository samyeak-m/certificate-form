<link rel="stylesheet" href="/static/css/desktop/admin/institutionaladmin.css">
<link rel="stylesheet" href="/static/css/desktop/client/layout/form.css">
<script src="/static/js/admin/viewoldcertificate.js"></script>

<?php
$controller = new Controller();
$controller->header('View Old Certificate');
?>

<div class="admin-header">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2>View Old Certificate</h2>
            <p>Certificate details (read-only)</p>
        </div>
        <button onclick="window.location.href='/oldcertificates'" class="btn btn-secondary">
            ← Back to List
        </button>
    </div>
</div>

<div class="form-container">
    <form id="viewOldCertificateForm">
        <input type="hidden" id="certificateId" readonly>
        
        <h2>Certificate Information</h2>
        <div class="form-section">
            <div class="form-group">
                <label for="email">Email <span class="required-star">*</span></label>
                <input type="email" id="email" readonly>
            </div>

            <div class="form-group">
                <label for="certificateType">Certificate Type <span class="required-star">*</span></label>
                <select id="certificateType" disabled>
                    <option value="individual">Individual</option>
                    <option value="institutional">Institutional</option>
                </select>
            </div>

            <div class="form-group">
                <label for="certificateClass">Certificate Class <span class="required-star">*</span></label>
                <select id="certificateClass" disabled>
                    <option value="2">Class 2</option>
                    <option value="3">Class 3</option>
                </select>
            </div>

            <div class="form-group">
                <label for="expiryDate">Expiry Date <span class="required-star">*</span></label>
                <input type="date" id="expiryDate" readonly>
            </div>

            <div class="form-group" id="companyGroup" style="display: none;">
                <label for="company">Company Name <span class="required-star">*</span></label>
                <input type="text" id="company" readonly>
            </div>

            <div class="form-group">
                <label for="notes">Notes</label>
                <textarea id="notes" rows="3" readonly></textarea>
            </div>
        </div>

        <h2>Certificate Documents</h2>
        <div id="documents-container" style="margin-top: 20px;">
            <div id="document-uploads"></div>
        </div>
    </form>
</div>

<style>
    input[readonly], textarea[readonly], select[disabled] {
        background-color: #f8f9fa;
        border-color: #dee2e6;
        cursor: not-allowed;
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    const typeSelect = document.getElementById('certificateType');
    const companyGroup = document.getElementById('companyGroup');
    const companySelect = document.getElementById('company');

    function toggleCompanyField() {
        if (!typeSelect) return;
        if (typeSelect.value === 'institutional') {
            companyGroup.style.display = '';
        } else {
            companyGroup.style.display = 'none';
        }
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', toggleCompanyField);
toggleCompanyField();
    }
});
</script>