<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
?>

<div class="row mb-3">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <h4><i class="bi bi-person-gear"></i> Edit User</h4>
            <a href="<?= $baseUrl ?>/users/list" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Users
            </a>
        </div>
    </div>
</div>

<?php if (!empty($error)): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0">User Information</h5>
            </div>
            <div class="card-body">
                <form action="<?= $baseUrl ?>/users/update" method="POST">
                    <input type="hidden" name="user_id" value="<?= $editUser['id'] ?>">
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                   value="<?= htmlspecialchars($editUser['full_name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone Number <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   value="<?= htmlspecialchars($editUser['phone']) ?>" required>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?= htmlspecialchars($editUser['email'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="national_id" class="form-label">National ID</label>
                            <input type="text" class="form-control" id="national_id" name="national_id" 
                                   value="<?= htmlspecialchars($editUser['national_id'] ?? '') ?>" readonly>
                            <small class="text-muted">National ID cannot be changed</small>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="staff" <?= $editUser['role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
                                <option value="company_admin" <?= $editUser['role'] === 'company_admin' ? 'selected' : '' ?>>Company Admin</option>
                                <option value="platform_admin" <?= $editUser['role'] === 'platform_admin' ? 'selected' : '' ?>>Platform Admin</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="company_id" class="form-label">Company</label>
                            <select class="form-select" id="company_id" name="company_id">
                                <option value="">-- No Company (Platform Admin) --</option>
                                <?php foreach ($companies as $company): ?>
                                    <option value="<?= $company['id'] ?>" <?= $editUser['company_id'] == $company['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($company['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Required for Staff and Company Admin roles</small>
                        </div>
                    </div>

                    <hr>
                    
                    <h6 class="mb-3">Change Password (Optional)</h6>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="password" name="password" 
                                   minlength="6" placeholder="Leave blank to keep current">
                        </div>
                        <div class="col-md-6">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                   placeholder="Leave blank to keep current">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="<?= $baseUrl ?>/users/list" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0">User Status</h5>
            </div>
            <div class="card-body">
                <p>
                    <strong>Status:</strong>
                    <?php if ($editUser['is_active']): ?>
                        <span class="badge bg-success">Active</span>
                    <?php else: ?>
                        <span class="badge bg-secondary">Disabled</span>
                    <?php endif; ?>
                </p>
                <p><strong>Created:</strong> <?= date('M d, Y H:i', strtotime($editUser['created_at'])) ?></p>
                
                <hr>
                
                <a href="<?= $baseUrl ?>/users/toggle?id=<?= $editUser['id'] ?>" 
                   class="btn btn-<?= $editUser['is_active'] ? 'warning' : 'success' ?> w-100"
                   onclick="return confirm('Are you sure you want to <?= $editUser['is_active'] ? 'disable' : 'enable' ?> this user?')">
                    <i class="bi bi-<?= $editUser['is_active'] ? 'pause-circle' : 'play-circle' ?>"></i>
                    <?= $editUser['is_active'] ? 'Disable Account' : 'Enable Account' ?>
                </a>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('role').addEventListener('change', function() {
    const companySelect = document.getElementById('company_id');
    if (this.value === 'platform_admin') {
        companySelect.value = '';
        companySelect.disabled = true;
    } else {
        companySelect.disabled = false;
    }
});

// Initialize on page load
if (document.getElementById('role').value === 'platform_admin') {
    document.getElementById('company_id').disabled = true;
}
</script>
