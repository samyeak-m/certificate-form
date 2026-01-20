<link rel="stylesheet" href="/static/css/desktop/admin/institutionaladmin.css">
<link rel="stylesheet" href="/static/css/desktop/client/layout/form.css">
<script src="/static/js/admin/prices.js"></script>

<?php
$controller = new Controller();
$controller->header('Add New Price');
?>

<div class="form-container">
    <form id="priceForm" onsubmit="return false;">
        <h2>Price Information</h2>

        <div class="form-section">
            <div class="form-group">
                <label for="class">Certificate Class <span class="required-star">*</span></label>
                <select id="class" name="class" required>
                    <option value="">Select Class</option>
                    <option value="2">Class 2</option>
                    <option value="3">Class 3</option>
                </select>
            </div>

            <div class="form-group">
                <label for="type">Certificate Type <span class="required-star">*</span></label>
                <select id="type" name="type" required onchange="toggleCompanyField()">
                    <option value="">Select Type</option>
                    <option value="individual">Individual</option>
                    <option value="institutional">Institutional</option>
                </select>
            </div>

            <div class="form-group" id="companyGroup" style="display: none;">
                <label for="company">Company</label>
                <select id="company" name="company">
                    <option value="">No Company (Generic)</option>
                    <option value="EBPS (Municipality)">EBPS (Municipality)</option>
                    <option value="ECHS (Indian Embassy)">ECHS (Indian Embassy)</option>
                    <option value="Ncell Vendor">Ncell Vendor</option>
                    <option value="GIOMS (Government)">GIOMS (Government)</option>
                </select>
                <small style="color: #666; font-size: 0.85rem; margin-top: 4px; display: block;">
                    Leave as "No Company" for generic pricing, or select a specific company
                </small>
            </div>

            <div class="form-group">
                <label for="validity">Validity <span class="required-star">*</span></label>
                <select id="validity" name="validity" required>
                    <option value="">Select Validity</option>
                    <option value="YEAR1">1 Year</option>
                    <option value="YEAR2">2 Years</option>
                    <option value="YEAR3">3 Years</option>
                </select>
            </div>

            <div class="form-group">
                <label for="price">Price (NPR) <span class="required-star">*</span></label>
                <input type="number" id="price" name="price" required min="0" step="0.01" placeholder="0.00">
            </div>
        </div>

        <div class="form-actions" style="margin-top: 2rem;">
            <button type="button" class="btn btn-secondary"
                onclick="window.location.href='/prices'">Cancel</button>
            <button type="button" class="btn btn-primary" onclick="savePrice()">Save Price</button>
        </div>
    </form>
</div>

<style>
    .required-star {
        color: var(--error-color, #dc3545);
    }

    .form-container {
        max-width: 800px;
    }

    .form-section {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
    }

    h2 {
        margin-bottom: 1.5rem;
        color: #333;
        font-size: 1.25rem;
    }
</style>

<script>
function toggleCompanyField() {
    const typeSelect = document.getElementById('type');
    const companyGroup = document.getElementById('companyGroup');
    
    if (typeSelect.value === 'institutional') {
        companyGroup.style.display = 'block';
    } else {
        companyGroup.style.display = 'none';
        document.getElementById('company').value = '';
    }
}

async function savePrice() {
    const form = document.getElementById('priceForm');
    
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    const formData = {
        class: document.getElementById('class').value,
        type: document.getElementById('type').value,
        validity: document.getElementById('validity').value,
        company: document.getElementById('type').value === 'institutional' ? (document.getElementById('company').value || null) : null,
        price: document.getElementById('price').value
    };

    try {
        const response = await ApiService.create('price', formData);
        showNotification({
            type: 'success',
            message: 'Price added successfully!'
        });
        setTimeout(() => {
            window.location.href = '/prices';
        }, 1500);
    } catch (error) {
        showNotification({
            type: 'error',
            message: 'Failed to add price: ' + error.message
        });
    }
}
</script>

