<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
?>
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="bi bi-person-plus"></i> Create New User Account
                </h5>
            </div>
            <div class="card-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle"></i> <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= $baseUrl ?>/users/create">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="full_name" class="form-label">
                                <i class="bi bi-person"></i> Full Name <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                   value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">
                                <i class="bi bi-phone"></i> Phone Number <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="phone" name="phone" 
                                   placeholder="+2507..." 
                                   value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
                            <small class="form-text text-muted">Format: +2507XXXXXXXX</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">
                                <i class="bi bi-envelope"></i> Email Address
                            </label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                            <small class="form-text text-muted">Optional - for notifications</small>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="national_id" class="form-label">
                                <i class="bi bi-card-text"></i> National ID
                            </label>
                            <input type="text" class="form-control" id="national_id" name="national_id" 
                                   value="<?= htmlspecialchars($_POST['national_id'] ?? '') ?>">
                            <small class="form-text text-muted">Optional</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="role" class="form-label">
                                <i class="bi bi-shield-check"></i> Role <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="staff" <?= ($_POST['role'] ?? '') === 'staff' ? 'selected' : '' ?>>Staff</option>
                                <option value="company_admin" <?= ($_POST['role'] ?? '') === 'company_admin' ? 'selected' : '' ?>>Company Admin</option>
                                <option value="platform_admin" <?= ($_POST['role'] ?? '') === 'platform_admin' ? 'selected' : '' ?>>Platform Admin</option>
                            </select>
                            <small class="form-text text-muted">
                                <strong>Staff:</strong> Branch staff member<br>
                                <strong>Company Admin:</strong> Manages one company<br>
                                <strong>Platform Admin:</strong> Full system access
                            </small>
                        </div>

                        <div class="col-md-6 mb-3" id="company-field">
                            <label for="company_id" class="form-label">
                                <i class="bi bi-building"></i> Company
                            </label>
                            <select class="form-select" id="company_id" name="company_id">
                                <option value="">-- Select Company --</option>
                                <?php foreach ($companies as $company): ?>
                                    <option value="<?= $company['id'] ?>" 
                                            <?= (isset($_POST['company_id']) && $_POST['company_id'] == $company['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($company['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Required for Staff and Company Admin</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">
                                <i class="bi bi-lock"></i> Password <span class="text-danger">*</span>
                            </label>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <small class="form-text text-muted">Minimum 6 characters</small>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label">
                                <i class="bi bi-lock-fill"></i> Confirm Password <span class="text-danger">*</span>
                            </label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                        <a href="<?= $baseUrl ?>/dashboard" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Create User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Show/hide company field based on role
document.getElementById('role').addEventListener('change', function() {
    const role = this.value;
    const companyField = document.getElementById('company-field');
    const companySelect = document.getElementById('company_id');
    
    if (role === 'platform_admin') {
        companyField.style.display = 'none';
        companySelect.value = '';
        companySelect.removeAttribute('required');
    } else {
        companyField.style.display = 'block';
        companySelect.setAttribute('required', 'required');
    }
});

// Trigger on page load
document.getElementById('role').dispatchEvent(new Event('change'));
</script>

