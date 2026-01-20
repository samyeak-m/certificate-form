<link rel="stylesheet" href="/static/css/desktop/admin/institutionaladmin.css">
<link rel="stylesheet" href="/static/css/desktop/client/layout/form.css">
<script src="/static/js/admin/editoldcertificate.js"></script>

<?php
$controller = new Controller();
$controller->header('Edit Old Certificate');
?>

<div class="admin-header">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2>Edit Old Certificate</h2>
            <p>Update certificate details</p>
        </div>
        <button onclick="window.location.href='/oldcertificates'" class="btn btn-secondary">
            ← Back to List
        </button>
    </div>
</div>

<div class="form-container">
    <form id="editOldCertificateForm" onsubmit="return false;">
        <input type="hidden" id="certificateId" name="id">
        
        <h2>Certificate Information</h2>
        <div class="form-section">
            <div class="form-group">
                <label for="email">Email <span class="required-star">*</span></label>
                <input type="email" id="email" name="email" required placeholder="user@example.com">
            </div>

            <div class="form-group">
                <label for="certificateType">Certificate Type <span class="required-star">*</span></label>
                <select id="certificateType" name="certificate_type" required onchange="toggleCompanyField()">
                    <option value="individual">Individual</option>
                    <option value="institutional">Institutional</option>
                </select>
            </div>

            <div class="form-group">
                <label for="certificateClass">Certificate Class <span class="required-star">*</span></label>
                <select id="certificateClass" name="certificate_class" required>
                    <option value="2">Class 2</option>
                    <option value="3">Class 3</option>
                </select>
            </div>

            <div class="form-group">
                <label for="expiryDate">Expiry Date <span class="required-star">*</span></label>
                <input type="date" id="expiryDate" name="expiry_date" required>
            </div>

            <div class="form-group" id="companyGroup" style="display: none;">
                <label for="company">Company Name <span class="required-star">*</span></label>
                <input type="text" id="company" name="company" placeholder="Company name">
            </div>

            <div class="form-group">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="3" placeholder="Any additional information..."></textarea>
            </div>
        </div>

        <h2 style="margin-top: 2rem;">Certificate Documents <span class="required-star">*</span></h2>
        <div id="documents-container" style="margin-top: 20px;">
            <div id="document-uploads"></div>
            <div id="existing-documents" style="margin-top: 20px;"></div>
            <button type="button" class="btn btn-secondary" onclick="addDocumentUpload()">+ Add Document</button>
        </div>

        <div class="form-actions" style="margin-top: 2rem;">
            <button type="button" class="btn btn-secondary" onclick="window.location.href='/oldcertificates'">Cancel</button>
            <button type="button" class="btn btn-primary" onclick="updateCertificate()">Update Certificate</button>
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

    .file-preview {
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 10px;
        background: #f9f9fa;
    }

    .file-preview img {
        display: block;
        margin: 0 auto;
    }

    .existing-document-preview img {
        display: block;
        margin: 5px 0;
    }

    .document-row {
        display: flex;
        gap: 20px;
        background: var(--gray-50, #f8f9fa);
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 15px;
        align-items: center;
    }

    .doc-preview-container {
        flex-shrink: 0;
        width: 120px;
        height: 120px;
        background: white;
        border: 1px solid #dee2e6;
        border-radius: 6px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .doc-preview-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .doc-preview-placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        color: #adb5bd;
        background: #e9ecef;
    }

    .doc-details {
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .doc-details .form-group {
        margin-bottom: 0;
    }

    .doc-actions-row {
        display: flex;
        gap: 10px;
        align-items: center;
        margin-top: 5px;
    }

    .hidden-file-input {
        display: none;
    }

    .file-name-display {
        font-size: 0.85rem;
        color: #6c757d;
        margin-top: 4px;
        font-style: italic;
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