<link rel="stylesheet" href="/static/css/desktop/admin/institutionaladmin.css">
<link rel="stylesheet" href="/static/css/desktop/client/layout/form.css">
<script src="/static/js/admin/addoldcertificate.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.input-date-wrapper').forEach(wrapper => {
        wrapper.addEventListener('click', () => {
            const input = wrapper.querySelector('input[type="date"]');
            if (input) {
                try { input.showPicker(); } catch { input.focus(); }
            }
        });
    });
});
</script>

<?php
$controller = new Controller();
$controller->header('Add Old Certificate');
?>

<div class="admin-header">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2>Add Old Certificate</h2>
            <p>Add historical certificate record</p>
        </div>
        <button onclick="window.location.href='/oldcertificates'" class="btn btn-secondary">
            ← Back to List
        </button>
    </div>
</div>

<div class="form-container">
    <form id="oldCertificateForm" onsubmit="return false;">
        <h2>Certificate Information</h2>

        <div class="form-section">
            <div class="form-group">
                <label for="email">Email <span class="required-star">*</span></label>
                <input type="email" id="email" name="email" required placeholder="user@example.com">
            </div>

            <div class="form-group">
                <label for="certificateType">Type <span class="required-star">*</span></label>
                <select id="certificateType" name="certificateType" required>
                    <option value="individual">Individual</option>
                    <option value="institutional">Institutional</option>
                </select>
            </div>

            <div class="form-group">
                <label for="certificateClass">Certificate Class</label>
                <select id="certificateClass" name="certificateClass">
                    <option value="">Select Class</option>
                    <option value="2">Class 2</option>
                    <option value="3">Class 3</option>
                </select>
            </div>

            <div class="form-group" id="companyGroup" style="display: none;">
                <label for="company">Company</label>
                <select id="company" name="company">
                    <option value="">Select Company</option>
                    <option value="EBPS (Municipality)">EBPS (Municipality)</option>
                    <option value="ECHS (Indian Embassy)">ECHS (Indian Embassy)</option>
                    <option value="Ncell Vendor">Ncell Vendor</option>
                    <option value="GIOMS (Government)">GIOMS (Government)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="expiryDate">Expiry Date <span class="required-star">*</span></label>
                <div class="input-date-wrapper">
                    <input type="date" id="expiryDate" name="expiryDate" required>
                </div>
            </div>
        </div>

        <div class="form-group">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="3" placeholder="Any additional information..."
                style="width: 100%; padding: 10px; border: 2px solid var(--gray-300); border-radius: 6px;"></textarea>
        </div>

        <h2 style="margin-top: 2rem;">Certificate Documents <span class="required-star">*</span></h2>
        <div id="documents-container" style="margin-top: 20px;">
            <div id="document-uploads"></div>
            <button type="button" class="btn btn-secondary" onclick="addDocumentUpload()">+ Add Document</button>
        </div>

        <div class="form-actions" style="margin-top: 2rem;">
            <button type="button" class="btn btn-secondary"
                onclick="window.location.href='/oldcertificates'">Cancel</button>
            <button type="button" class="btn btn-primary" onclick="saveCertificate()">Save Certificate</button>
        </div>
    </form>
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    const typeSelect = document.getElementById('certificateType');
    const companyGroup = document.getElementById('companyGroup');
    const companySelect = document.getElementById('company');

    function toggleCompanyField() {
        if (!typeSelect) return;
        if (typeSelect.value === 'institutional') {
            companyGroup.style.display = '';
            companySelect.setAttribute('required', 'required');
        } else {
            companyGroup.style.display = 'none';
            companySelect.removeAttribute('required');
            companySelect.value = '';
        }
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', toggleCompanyField);
toggleCompanyField();
    }
});
</script>