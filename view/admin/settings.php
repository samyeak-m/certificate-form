
<link rel="stylesheet" href="/static/css/desktop/admin/institutionaladmin.css">
<script src="/static/js/admin/settings.js"></script>

<?php
$controller = new Controller();
$controller->header('Payment Settings');
?>

<div class="admin-header">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2>Payment Settings</h2>
            <p>Manage payment QR code and system settings</p>
        </div>
        <button onclick="window.location.href='/dashboard'" class="btn btn-secondary">
            ← Back to Dashboard
        </button>
    </div>
</div>

<div class="form-container" style="max-width: 800px;">
    <form id="settingsForm" onsubmit="return false;">
        <h2>Payment QR Code</h2>
        
        <div class="form-section">
            <p style="color: #666; margin-bottom: 20px;">
                Upload a single QR code image that users can scan to make payments. 
                This QR code will be displayed on the payment section for all certificate applications.
            </p>
            
            <div id="currentQRContainer" style="display: none; margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 10px; font-weight: 500;">Current QR Code:</label>
                <div style="border: 2px dashed #dee2e6; border-radius: 8px; padding: 20px; text-align: center; background: #f8f9fa;">
                    <img id="currentQRImage" src="" alt="Payment QR Code" style="max-width: 250px; max-height: 250px; border-radius: 8px;">
                    <div style="margin-top: 15px;">
                        <button type="button" class="btn btn-primary btn-sm" onclick="editQRCode()">✏️ Edit QR Code</button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="removeQRCode()" style="margin-left: 10px;">🗑️ Remove</button>
                        <a id="downloadQRLink" href="#" download="payment-qr-code.png" class="btn btn-secondary btn-sm" style="margin-left: 10px;">📥 Download</a>
                    </div>
                </div>
            </div>
            
            <div id="qrUploadContainer">
                <div class="form-group">
                    <label for="qrCodeFile">Upload QR Code Image</label>
                    <div class="file-upload-wrapper" style="border: 2px dashed #007bff; border-radius: 8px; padding: 30px; text-align: center; cursor: pointer; background: #f8f9fa; transition: all 0.3s ease;" onclick="document.getElementById('qrCodeFile').click()">
                        <input type="file" id="qrCodeFile" name="qrCodeFile" accept="image/*" style="display: none;" onchange="previewQRCode(this)">
                        <div style="font-size: 48px; margin-bottom: 10px;">📷</div>
                        <p style="margin: 0; color: #666;">Click to upload QR code image</p>
                        <p style="margin: 5px 0 0 0; font-size: 12px; color: #999;">Supports: JPG, PNG, GIF (Max 2MB)</p>
                    </div>
                </div>
                
                <div id="qrPreviewContainer" style="display: none; margin-top: 20px;">
                    <label style="display: block; margin-bottom: 10px; font-weight: 500;">Preview:</label>
                    <div style="border: 2px dashed #28a745; border-radius: 8px; padding: 20px; text-align: center; background: #f0fff4;">
                        <img id="qrPreview" src="" alt="QR Code Preview" style="max-width: 250px; max-height: 250px; border-radius: 8px;">
                        <div style="margin-top: 15px;">
                            <button type="button" class="btn btn-secondary btn-sm" onclick="cancelQRPreview()">Cancel</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-actions" style="margin-top: 2rem;">
            <button type="button" class="btn btn-secondary" onclick="window.location.href='/dashboard'">Cancel</button>
            <button type="button" class="btn btn-primary" onclick="saveSettings()">💾 Save Settings</button>
        </div>
    </form>
</div>

<style>
.file-upload-wrapper:hover {
    background: #e9ecef !important;
    border-color: #0056b3 !important;
}

.required-star {
    color: var(--error-color, #dc3545);
}
</style>

<script>
let qrCodeData = null;
let existingQRCode = null;

async function loadSettings() {
    try {
        const response = await ApiService.getAll('settings');
        
        if (response.status === 'success' && response.data) {
            const settings = response.data;
            
            if (settings.payment_qr_code) {
                existingQRCode = settings.payment_qr_code;
                displayCurrentQR(existingQRCode);
            } else {
                document.getElementById('currentQRContainer').style.display = 'none';
                document.getElementById('qrUploadContainer').style.display = 'block';
            }
        } else {
            document.getElementById('currentQRContainer').style.display = 'none';
            document.getElementById('qrUploadContainer').style.display = 'block';
        }
    } catch (error) {
        console.log('No settings found or error loading settings:', error.message);
        document.getElementById('currentQRContainer').style.display = 'none';
        document.getElementById('qrUploadContainer').style.display = 'block';
    }
}

function displayCurrentQR(qrCode) {
    const container = document.getElementById('currentQRContainer');
    const img = document.getElementById('currentQRImage');
    const downloadLink = document.getElementById('downloadQRLink');
    const uploadContainer = document.getElementById('qrUploadContainer');
    
    img.src = qrCode;
    downloadLink.href = qrCode;
    container.style.display = 'block';
    uploadContainer.style.display = 'none';
}

function editQRCode() {
    const uploadContainer = document.getElementById('qrUploadContainer');
    const currentQRContainer = document.getElementById('currentQRContainer');
    
    uploadContainer.style.display = 'block';
    currentQRContainer.style.display = 'none';
    
    document.getElementById('qrCodeFile').click();
}

function previewQRCode(input) {
    const previewContainer = document.getElementById('qrPreviewContainer');
    const previewImg = document.getElementById('qrPreview');
    const uploadContainer = document.getElementById('qrUploadContainer');
    
    if (input.files && input.files[0]) {
        const file = input.files[0];
        
        if (!file.type.match('image.*')) {
            showNotification({
                type: 'error',
                message: 'Please select an image file'
            });
            input.value = '';
            return;
        }
        
        if (file.size > 2 * 1024 * 1024) {
            showNotification({
                type: 'error',
                message: 'File size must be less than 2MB'
            });
            input.value = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            qrCodeData = e.target.result;
            previewContainer.style.display = 'block';
            uploadContainer.style.display = 'none';
        };
        reader.readAsDataURL(file);
    }
}

function cancelQRPreview() {
    const fileInput = document.getElementById('qrCodeFile');
    const previewContainer = document.getElementById('qrPreviewContainer');
    const uploadContainer = document.getElementById('qrUploadContainer');
    const currentQRContainer = document.getElementById('currentQRContainer');
    
    fileInput.value = '';
    qrCodeData = null;
    previewContainer.style.display = 'none';
    
    if (existingQRCode) {
        displayCurrentQR(existingQRCode);
    } else {
        uploadContainer.style.display = 'block';
        currentQRContainer.style.display = 'none';
    }
}

async function removeQRCode() {
    if (!confirm('Are you sure you want to remove the QR code? Users will not be able to make payments via QR scan.')) {
        return;
    }

    try {
        await ApiService.remove('settings', 'payment_qr_code');

        existingQRCode = null;
        qrCodeData = null;

        document.getElementById('currentQRContainer').style.display = 'none';
        document.getElementById('qrUploadContainer').style.display = 'block';

        showNotification({
            type: 'success',
            message: 'QR code removed successfully!'
        });
    } catch (error) {
        showNotification({
            type: 'error',
            message: 'Failed to remove QR code: ' + error.message
        });
    }
}

async function saveSettings() {
    try {
        if (qrCodeData !== null) {
            await ApiService.create('settings', {
                key: 'payment_qr_code',
                value: qrCodeData
            });
        } else if (existingQRCode === null) {
            try {
                await ApiService.remove('settings', 'payment_qr_code');
            } catch (e) {     
                        }
        }
        
        showNotification({
            type: 'success',
            message: 'Settings saved successfully!'
        });
        
        await loadSettings();
    } catch (error) {
        showNotification({
            type: 'error',
            message: 'Failed to save settings: ' + error.message
        });
    }
}

document.addEventListener('DOMContentLoaded', async () => {
    let attempts = 0;
    while (!window.ApiService && attempts < 50) {
        await new Promise((resolve) => setTimeout(resolve, 100));
        attempts++;
    }

    if (!window.ApiService) {
        showNotification({
            type: 'error',
            message: 'API service not available'
        });
        return;
    }

    await loadSettings();
});
</script>

