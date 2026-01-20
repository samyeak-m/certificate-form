document.addEventListener('DOMContentLoaded', async () => {
    const urlParams = new URLSearchParams(window.location.search);
    const id = urlParams.get('id');
    
    if (!id) {
        showNotification({ type: 'error', message: 'Certificate ID is required' });
        return;
    }
    
    try {
        const response = await ApiService.get('oldcertificate', id);
console.log('Certificate data:', response.data);
        populateForm(response.data);
    } catch (error) {
        showNotification({ type: 'error', message: 'Failed to load certificate: ' + error.message });
    }
});

function populateForm(cert) {
console.log('Populating form with:', cert);
    
    document.getElementById('certificateId').value = cert.id || '';
    document.getElementById('email').value = cert.email || '';
    document.getElementById('certificateType').value = cert.certificate_type || '';
    document.getElementById('certificateClass').value = cert.certificate_class || '';
    document.getElementById('expiryDate').value = cert.expiry_date || '';
    document.getElementById('companyName').value = cert.company || '';
    document.getElementById('notes').value = cert.notes || '';
    

    const container = document.getElementById('document-uploads');
    
    if (!container) {
        console.error('document-uploads container not found');
        return;
    }
    
container.innerHTML = '';
    

    let documents = [];
    if (typeof cert.documents_json === 'string') {
        try {
            documents = JSON.parse(cert.documents_json);
        } catch (e) {
            console.error('Failed to parse documents_json:', e);
            documents = [];
        }
    } else if (Array.isArray(cert.documents_json)) {
        documents = cert.documents_json;
    } else if (cert.documents_json && typeof cert.documents_json === 'object') {
        documents = [cert.documents_json];
    }
    
console.log('Parsed documents:', documents);
    
    if (documents.length === 0) {
        container.innerHTML = '<p style="color: #999; padding: 20px; text-align: center;">No documents attached</p>';
        return;
    }
    
    documents.forEach((doc, index) => {
console.log(`Processing document ${index}:`, doc);
        
        const div = document.createElement('div');
        div.className = 'document-upload-item';
        

        const filePath = doc.file || doc.file_path || '';
        const description = doc.description || doc.name || `Document ${index + 1}`;
        const isImage = /\.(jpg|jpeg|png|gif|bmp|webp)$/i.test(filePath);
        
        console.log(`Document ${index}: path="${filePath}", isImage=${isImage}`);
        
        let contentHtml = '';
        
        if (isImage && filePath) {

            contentHtml = `
                <div class="form-group" style="flex: 1;">
                    <label>Description</label>
                    <input type="text" value="${description}" readonly style="width: 100%;">
                </div>
                <div style="flex: 2; text-align: center;">
                    <img src="${filePath}" 
                         alt="${description}" 
                         style="max-width: 300px; max-height: 300px; border: 1px solid #ddd; border-radius: 8px; padding: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                    <div style="display: none; padding: 20px; background: #f5f5f5; border-radius: 8px;">
                        <p style="color: #999; margin: 0;">Image failed to load</p>
                        <a href="${filePath}" target="_blank" download style="color: #007bff; text-decoration: none;">📥 Download</a>
                    </div>
                </div>
            `;
        } else if (filePath) {

            const fileName = filePath.split('/').pop();
            contentHtml = `
                <div class="form-group" style="flex: 1;">
                    <label>Description</label>
                    <input type="text" value="${description}" readonly style="width: 100%;">
                </div>
                <div style="flex: 2;">
                    <label>File</label>
                    <div style="padding: 15px; background: #f5f5f5; border-radius: 8px; display: flex; align-items: center; gap: 10px;">
                        <span style="font-size: 2rem;">📄</span>
                        <div>
                            <div style="font-weight: 500; margin-bottom: 5px;">${fileName}</div>
                            <a href="${filePath}" target="_blank" download style="color: #007bff; text-decoration: none; font-size: 0.9rem;">📥 Download File</a>
                        </div>
                    </div>
                </div>
            `;
        } else {
            contentHtml = `
                <div class="form-group">
                    <label>Description</label>
                    <input type="text" value="${description}" readonly>
                </div>
                <div class="form-group">
                    <p style="color: #999;">No file attached</p>
                </div>
            `;
        }
        
        div.innerHTML = contentHtml;
        container.appendChild(div);
    });
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    try {
        return new Date(dateString).toLocaleDateString('en-US', { 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        });
    } catch (e) {
        return dateString;
    }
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