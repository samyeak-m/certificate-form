let documentCounter = 0;

document.addEventListener('DOMContentLoaded', async () => {
    const urlParams = new URLSearchParams(window.location.search);
    const id = urlParams.get('id');
    
    if (!id) {
        showNotification({ type: 'error', message: 'Certificate ID is required' });
        return;
    }
    
    document.getElementById('certificateId').value = id;
    
    try {
        const response = await ApiService.get('oldcertificate', id);
        populateForm(response.data);
    } catch (error) {
        showNotification({ type: 'error', message: 'Failed to load certificate: ' + error.message });
    }
});

function populateForm(cert) {
    document.getElementById('email').value = cert.email;
    document.getElementById('certificateType').value = cert.certificate_type;
    document.getElementById('certificateClass').value = cert.certificate_class;
    document.getElementById('expiryDate').value = cert.expiry_date;
    document.getElementById('company').value = cert.company || '';
    document.getElementById('notes').value = cert.notes || '';
    

    const container = document.getElementById('documents-container');
    container.innerHTML = `
        <div id="document-list"></div>
        <button type="button" class="btn btn-secondary" onclick="addNewDocument()" style="margin-top: 15px;">+ Add Document</button>
    `;

    const documents = JSON.parse(cert.documents_json || '[]');
    

    documents.forEach(doc => {
        addDocumentRow(doc);
    });
    

    if (documents.length === 0) {
        addNewDocument();
    }
    
    toggleCompanyField();
}

function addNewDocument() {
    addDocumentRow(null);
}

function addDocumentRow(doc = null) {
    documentCounter++;
    const list = document.getElementById('document-list');
    const div = document.createElement('div');
    div.className = 'document-row';
    div.id = `doc-row-${documentCounter}`;
    

    const isExisting = !!doc;
    const filePath = isExisting ? doc.file : '';
    const description = isExisting ? doc.description : '';
    const fileName = isExisting ? filePath.split('/').pop() : 'No file chosen';
    

    const isImage = isExisting && /\.(jpg|jpeg|png|gif|bmp|webp)$/i.test(filePath);
    

    let previewHtml;
    if (isExisting) {
        if (isImage) {
            previewHtml = `<img src="${filePath}" id="preview-img-${documentCounter}" class="doc-preview-img">`;
        } else {
            previewHtml = `<div id="preview-placeholder-${documentCounter}" class="doc-preview-placeholder">📄</div>`;
        }

        previewHtml += `<img id="preview-new-img-${documentCounter}" class="doc-preview-img" style="display:none">`;
    } else {
        previewHtml = `
            <img id="preview-img-${documentCounter}" class="doc-preview-img" style="display:none">
            <div id="preview-placeholder-${documentCounter}" class="doc-preview-placeholder">No File</div>
        `;
    }

    div.innerHTML = `
        <div class="doc-preview-container">
            ${previewHtml}
        </div>
        <div class="doc-details">
            <div class="form-group">
                <label>Description</label>
                <input type="text" name="documents[description][${documentCounter}]" value="${description}" placeholder="e.g., Certificate Copy" required>
            </div>
            
            <div class="doc-actions-row">
                <input type="hidden" name="documents[existing_file][${documentCounter}]" value="${filePath}">
                <input type="file" name="documents[file][${documentCounter}]" id="file-input-${documentCounter}" class="hidden-file-input" accept="image/*,application/pdf" onchange="handleFileSelect(this, ${documentCounter})">
                
                <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('file-input-${documentCounter}').click()">
                    ${isExisting ? 'Change File' : 'Choose File'}
                </button>
                
                ${isExisting ? `<a href="${filePath}" target="_blank" class="btn btn-primary btn-sm" title="View/Download">View</a>` : ''}
                
                <button type="button" class="btn btn-danger btn-sm" onclick="removeDocumentRow(${documentCounter})">Delete</button>
            </div>
            <div class="file-name-display" id="filename-${documentCounter}">${fileName}</div>
        </div>
    `;

    list.appendChild(div);
}

function handleFileSelect(input, id) {
    const file = input.files[0];
    if (file) {

        document.getElementById(`filename-${id}`).textContent = file.name;
        

        const previewImg = document.getElementById(`preview-img-${id}`) || document.getElementById(`preview-new-img-${id}`);
        const placeholder = document.getElementById(`preview-placeholder-${id}`);
        
        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function(e) {
                if (previewImg) {
                    previewImg.src = e.target.result;
                    previewImg.style.display = 'block';
                }
                if (placeholder) placeholder.style.display = 'none';
            };
            reader.readAsDataURL(file);
        } else {

            if (previewImg) previewImg.style.display = 'none';
            if (placeholder) {
                placeholder.style.display = 'flex';
                placeholder.textContent = '📄';
            }
        }
    }
}

function removeDocumentRow(id) {
    const row = document.getElementById(`doc-row-${id}`);
    if (row) row.remove();
}

async function updateCertificate() {
    const form = document.getElementById('editOldCertificateForm');
    

    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    

    if (document.querySelectorAll('.document-row').length === 0) {
        showNotification({ type: 'error', message: 'At least one document is required.' });
        return;
    }

    const formData = new FormData(form);
    const id = document.getElementById('certificateId').value;
    
    try {
        const response = await ApiService.update('oldcertificate', id, formData);
        showNotification({ type: 'success', message: 'Certificate updated successfully' });
        
        setTimeout(() => {
            window.location.href = '/oldcertificates';
        }, 1000);
    } catch (error) {
        showNotification({ type: 'error', message: 'Failed to update: ' + error.message });
    }
}

function toggleCompanyField() {
    const typeSelect = document.getElementById('certificateType');
    const companyGroup = document.getElementById('companyGroup');
    const companySelect = document.getElementById('company');

    if (!typeSelect || !companyGroup || !companySelect) return;

    if (typeSelect.value === 'institutional') {
        companyGroup.style.display = '';
        companySelect.setAttribute('required', 'required');
    } else {
        companyGroup.style.display = 'none';
        companySelect.removeAttribute('required');
        companySelect.value = '';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const typeSelect = document.getElementById('certificateType');
    if (typeSelect) {
        typeSelect.addEventListener('change', toggleCompanyField);
    }
});