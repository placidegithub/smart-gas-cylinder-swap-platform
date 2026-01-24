<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
$isEdit = !empty($staff);
?>

<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="bi bi-person-plus"></i> <?= $isEdit ? 'Edit Staff Member' : 'Add Staff Member' ?>
                </h5>
            </div>
            <div class="card-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= $baseUrl ?>/company/staff/<?= $isEdit ? 'update' : 'create' ?>">
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="staff_id" value="<?= $staff['id'] ?>">
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="full_name" class="form-label">
                                <i class="bi bi-person"></i> Full Name <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                   value="<?= htmlspecialchars($staff['full_name'] ?? $_POST['full_name'] ?? '') ?>" required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">
                                <i class="bi bi-phone"></i> Phone Number <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="phone" name="phone" 
                                   placeholder="+2507..." 
                                   value="<?= htmlspecialchars($staff['phone'] ?? $_POST['phone'] ?? '') ?>" required>
                            <small class="form-text text-muted">Format: +2507XXXXXXXX</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">
                                <i class="bi bi-envelope"></i> Email Address
                            </label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?= htmlspecialchars($staff['email'] ?? $_POST['email'] ?? '') ?>">
                            <small class="form-text text-muted">Optional - for notifications</small>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="national_id" class="form-label">
                                <i class="bi bi-card-text"></i> National ID
                            </label>
                            <input type="text" class="form-control" id="national_id" name="national_id" 
                                   value="<?= htmlspecialchars($staff['national_id'] ?? $_POST['national_id'] ?? '') ?>">
                            <small class="form-text text-muted">Optional</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="branch_id" class="form-label">
                                <i class="bi bi-geo-alt"></i> Assigned Branch
                            </label>
                            <select class="form-select" id="branch_id" name="branch_id">
                                <option value="">-- No specific branch --</option>
                                <?php 
                                // Get current branch assignment for editing
                                $currentBranchId = null;
                                if ($isEdit && isset($staff['id'])) {
                                    $pdo = \App\Core\Database::connection();
                                    $stmt = $pdo->prepare('SELECT branch_id FROM branch_staff WHERE user_id = :user_id AND is_active = 1 LIMIT 1');
                                    $stmt->execute(['user_id' => $staff['id']]);
                                    $branchAssignment = $stmt->fetch(PDO::FETCH_ASSOC);
                                    $currentBranchId = $branchAssignment['branch_id'] ?? null;
                                }
                                ?>
                                <?php foreach ($branches as $branch): ?>
                                    <option value="<?= $branch['id'] ?>" 
                                            <?= ($currentBranchId == $branch['id']) || 
                                                (isset($_POST['branch_id']) && $_POST['branch_id'] == $branch['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($branch['name']) ?> (<?= htmlspecialchars($branch['district']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Optional - assign staff to a specific branch</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="position" class="form-label">
                                <i class="bi bi-briefcase"></i> Position/Title
                            </label>
                            <input type="text" class="form-control" id="position" name="position" 
                                   placeholder="e.g., Manager, Clerk, Operator"
                                   value="<?= htmlspecialchars($staff['position'] ?? $_POST['position'] ?? 'Staff') ?>">
                            <small class="form-text text-muted">Staff position at the branch</small>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">
                                <i class="bi bi-lock"></i> Password <?= $isEdit ? '' : '<span class="text-danger">*</span>' ?>
                            </label>
                            <input type="password" class="form-control" id="password" name="password" 
                                   <?= $isEdit ? '' : 'required' ?>>
                            <?php if ($isEdit): ?>
                                <small class="form-text text-muted">Leave blank to keep current password</small>
                            <?php else: ?>
                                <small class="form-text text-muted">Minimum 6 characters</small>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label">
                                <i class="bi bi-lock-fill"></i> Confirm Password <?= $isEdit ? '' : '<span class="text-danger">*</span>' ?>
                            </label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                   <?= $isEdit ? '' : 'required' ?>>
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                        <a href="<?= $baseUrl ?>/company/staff" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> <?= $isEdit ? 'Update Staff' : 'Create Staff' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
