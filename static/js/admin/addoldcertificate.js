let documentCounter = 0;

function addDocumentUpload() {
    documentCounter++;
    const container = document.getElementById('document-uploads');
    const div = document.createElement('div');
    div.className = 'document-upload-item';
    div.id = `doc-item-${documentCounter}`;
    div.innerHTML = `
        <div class="form-group">
            <label>Document File</label>
            <input type="file" name="documents[file][${documentCounter}]" accept="image/*,application/pdf" required>
        </div>
        <div class="form-group">
            <label>Description</label>
            <input type="text" name="documents[description][${documentCounter}]" placeholder="e.g., Certificate Copy" required>
        </div>
        <button type="button" class="btn btn-danger btn-sm" onclick="removeDocumentUpload(${documentCounter})">Remove</button>
    `;
    container.appendChild(div);
}

function removeDocumentUpload(id) {
    const item = document.getElementById(`doc-item-${id}`);
    if (item) item.remove();
}

async function saveCertificate() {
    const form = document.getElementById('oldCertificateForm');
    const formData = new FormData(form);
    

    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    

    const docItems = document.querySelectorAll('.document-upload-item');
    if (docItems.length === 0) {
        showNotification({ type: 'error', message: 'Please add at least one document' });
        return;
    }
    

    const saveBtn = document.querySelector('button[onclick="saveCertificate()"]');
    saveBtn.disabled = true;
    saveBtn.textContent = 'Saving...';
    
    try {
        const response = await ApiService.create('oldcertificate', formData);
        showNotification({ type: 'success', message: 'Certificate added successfully' });
        

        setTimeout(() => {
            window.location.href = '/oldcertificates';
        }, 1000);
    } catch (error) {
        showNotification({ type: 'error', message: 'Failed to save: ' + error.message });
        

        saveBtn.disabled = false;
        saveBtn.textContent = 'Save Certificate';
    }
}


document.addEventListener('DOMContentLoaded', function() {
    addDocumentUpload();
    

    document.querySelectorAll('.form-group').forEach(wrapper => {
        const dateInput = wrapper.querySelector('input[type="date"]');
        if (dateInput) {
            wrapper.addEventListener('click', (e) => {

                if (e.target !== dateInput) {
                    try { 
                        dateInput.showPicker(); 
                    } catch { 
                        dateInput.focus(); 
                    }
                }
            });
            

            dateInput.addEventListener('click', function() {
                try { 
                    this.showPicker(); 
                } catch { 
                    this.focus(); 
                }
            });
        }
    });
});