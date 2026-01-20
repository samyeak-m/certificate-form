async function loadSettings() {
    try {
        const response = await fetch('/api?resource=settings', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json'
            }
        });
        
        const result = await response.json();
        
        if (result.status === 'success' && result.data) {
            return result.data;
        }
        return null;
    } catch (error) {
        console.error('Error loading settings:', error);
        return null;
    }
}

async function saveSetting(key, value) {
    try {
        const response = await fetch('/api?resource=settings', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                key: key,
                value: value
            })
        });
        
        const result = await response.json();
        
        if (result.status !== 'success') {
            throw new Error(result.message || 'Failed to save setting');
        }
        
        return true;
    } catch (error) {
        console.error('Error saving setting:', error);
        throw error;
    }
}

async function deleteSetting(key) {
    try {
        const response = await fetch('/api?resource=settings&id=' + encodeURIComponent(key), {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json'
            }
        });
        
        const result = await response.json();
        
        if (result.status !== 'success') {
            throw new Error(result.message || 'Failed to delete setting');
        }
        
        return true;
    } catch (error) {
        console.error('Error deleting setting:', error);
        throw error;
    }
}

async function getPaymentQRCode() {
    const settings = await loadSettings();
    if (settings && settings.payment_qr_code) {
        return settings.payment_qr_code;
    }
    return null;
}
if (typeof window !== 'undefined') {
    window.SettingsManager = {
        loadSettings,
        saveSetting,
        deleteSetting,
        getPaymentQRCode
    };
}

