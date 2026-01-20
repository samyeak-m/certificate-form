document.addEventListener('DOMContentLoaded', async () => {
    const urlParams = new URLSearchParams(window.location.search);
    const id = urlParams.get('id');
    
    if (!id) {
        showNotification({ type: 'error', message: 'Certificate ID is required' });
        return;
    }
    
    try {
        const response = await ApiService.get('oldcertificate', id);
        populateForm(response.data);
    } catch (error) {
        showNotification({ type: 'error', message: 'Failed to load certificate: ' + error.message });
    }
});

function populateForm(cert) {
    document.getElementById('certificateId').value = cert.id;
    document.getElementById('email').value = cert.email;
    document.getElementById('certificateType').value = cert.certificate_type;
    document.getElementById('certificateClass').value = cert.certificate_class;
    document.getElementById('expiryDate').value = cert.expiry_date;
    document.getElementById('company').value = cert.company || '';
    document.getElementById('notes').value = cert.notes || '';
    

    const documents = JSON.parse(cert.documents_json || '[]');
    const container = document.getElementById('document-uploads');
container.innerHTML = '';
    
    documents.forEach(doc => {
        const div = document.createElement('div');
        div.className = 'document-upload-item';
        
        const isImage = /\.(jpg|jpeg|png|gif|bmp|webp)$/i.test(doc.file);
        
        div.innerHTML = `
            <div class="form-group">
                <label>Description</label>
                <input type="text" value="${doc.description}" readonly>
            </div>
            <div class="form-group">
                <label>File</label>
                ${isImage ? `<img src="${doc.file}" alt="${doc.description}" style="max-width: 200px; max-height: 200px; border: 1px solid #ddd; padding: 5px;">` : `<a href="${doc.file}" target="_blank" download>${doc.file}</a>`}
            </div>
        `;
        container.appendChild(div);
    });
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    return new Date(dateString).toLocaleDateString();
}


function toggleCompanyField() {
    const typeSelect = document.getElementById('certificateType');
    const companyGroup = document.getElementById('companyGroup');
    const companySelect = document.getElementById('company');

    if (!typeSelect || !companyGroup || !companySelect) return;

    if (typeSelect.value === 'institutional') {
        companyGroup.style.display = '';
    } else {
        companyGroup.style.display = 'none';
        companySelect.value = '';
    }
}