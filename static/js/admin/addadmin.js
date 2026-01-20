async function saveAdmin() {
    const form = document.getElementById('adminForm');
    const formData = new FormData(form);
    

    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    

    const password = formData.get('password');
    if (!password || password.length < 8) {
        showNotification({ type: 'error', message: 'Password must be at least 8 characters' });
        return;
    }
    

    const permissions = [];
    document.querySelectorAll('input[name="permissions[]"]:checked').forEach(cb => {
        permissions.push(cb.value);
    });
    

    formData.delete('permissions[]');
    formData.append('permissions', JSON.stringify(permissions));
    
    try {
        const response = await ApiService.create('admin', formData);
        showNotification({ type: 'success', message: 'Administrator added successfully' });
        

        setTimeout(() => {
            window.location.href = '/admins';
        }, 1000);
    } catch (error) {
        showNotification({ type: 'error', message: 'Failed to save: ' + error.message });
    }
}

function resetForm() {
    document.getElementById('adminForm').reset();
    document.querySelectorAll('input[name="permissions[]"]').forEach(cb => cb.checked = false);
}