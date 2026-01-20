<link rel="stylesheet" href="/static/css/desktop/admin/institutionaladmin.css">
<link rel="stylesheet" href="/static/css/desktop/client/layout/form.css">
<script src="/static/js/admin/addadmin.js"></script>

<?php
$controller = new Controller();
$controller->header('Add Administrator');
?>

<div class="admin-header">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2>Add New Administrator</h2>
            <p>Create a new admin account with specific permissions</p>
        </div>
        <button onclick="window.location.href='/admins'" class="btn btn-secondary">
            ← Back to List
        </button>
    </div>
</div>

<div class="form-container">
    <form id="adminForm" onsubmit="return false;">
        <h2>Admin Information</h2>
        
        <div class="form-section">
            <div class="form-group">
                <label for="name">Full Name <span class="required-star">*</span></label>
                <input type="text" id="name" name="name" required placeholder="Enter full name">
            </div>
            
            <div class="form-group">
                <label for="email">Email <span class="required-star">*</span></label>
                <input type="email" id="email" name="email" required placeholder="admin@example.com">
            </div>
            
            <div class="form-group">
                <label for="password">Password <span class="required-star">*</span></label>
                <input type="password" id="password" name="password" required placeholder="Min 8 characters" minlength="8">
            </div>
            
            <div class="form-group">
                <label for="role">Role <span class="required-star">*</span></label>
                <select id="role" name="role" required onchange="togglePermissions()">
                    <option value="admin">Admin</option>
                    <option value="viewer">Viewer (Read-only)</option>
                    <option value="super_admin">Super Admin</option>
                </select>
                <small style="color: #666; margin-top: 5px; display: block;">
                    All roles can view data. Admins need permissions for edit/delete actions.
                </small>
            </div>
        </div>
        
        <div id="permissionsSection" style="margin-top: 2rem;">
            <h2>Action Permissions</h2>
            <p style="color: #666; margin-bottom: 15px;">Select which actions this admin can perform:</p>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                <label style="display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" name="permissions[]" value="edit"> Edit Applications
                </label>
                <label style="display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" name="permissions[]" value="delete"> Delete Applications
                </label>
                <label style="display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" name="permissions[]" value="manage_old_certificates"> Manage Old Certificates
                </label>
                <label style="display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" name="permissions[]" value="payment_management"> Payment Management
                </label>
            </div>
        </div>
        
        <div class="form-actions" style="margin-top: 2rem;">
            <button type="button" class="btn btn-primary" onclick="saveAdmin()">Save Administrator</button>
            <button type="button" class="btn btn-secondary" onclick="resetForm()">Reset</button>
            <button type="button" class="btn btn-secondary" onclick="window.location.href='/admins'">Cancel</button>
        </div>
    </form>
</div>

<script>
function togglePermissions() {
    const role = document.getElementById('role').value;
    const section = document.getElementById('permissionsSection');
    

    if (role === 'super_admin' || role === 'viewer') {
        section.style.display = 'none';

        document.querySelectorAll('input[name="permissions[]"]').forEach(cb => cb.checked = false);
    } else {
        section.style.display = 'block';
    }
}


document.addEventListener('DOMContentLoaded', togglePermissions);
</script>

<style>
.required-star {
    color: var(--error-color);
}

input[type="checkbox"] {
    width: auto;
    margin: 0;
}
</style>