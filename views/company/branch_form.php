<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
$isEdit = !empty($branch);
?>

<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="bi bi-geo-alt"></i> <?= $isEdit ? 'Edit Branch' : 'Add New Branch' ?>
                </h5>
            </div>
            <div class="card-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= $baseUrl ?>/company/branches/<?= $isEdit ? 'update' : 'create' ?>">
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="branch_id" value="<?= $branch['id'] ?>">
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">
                                <i class="bi bi-building"></i> Branch Name <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?= htmlspecialchars($branch['name'] ?? $_POST['name'] ?? '') ?>" required>
                            <small class="form-text text-muted">e.g., Kigali Main Branch, Nyarugenge Center</small>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="district" class="form-label">
                                <i class="bi bi-geo-alt"></i> District <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="district" name="district" required>
                                <option value="">-- Select District --</option>
                                <?php foreach ($districts as $district): ?>
                                    <option value="<?= $district ?>" 
                                            <?= (isset($branch['district']) && $branch['district'] === $district) || 
                                                (isset($_POST['district']) && $_POST['district'] === $district) ? 'selected' : '' ?>>
                                        <?= $district ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="address" class="form-label">
                                <i class="bi bi-pin-map"></i> Address
                            </label>
                            <input type="text" class="form-control" id="address" name="address" 
                                   value="<?= htmlspecialchars($branch['address'] ?? $_POST['address'] ?? '') ?>">
                            <small class="form-text text-muted">Street address or location description</small>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">
                                <i class="bi bi-telephone"></i> Phone Number
                            </label>
                            <input type="text" class="form-control" id="phone" name="phone" 
                                   placeholder="+2507..."
                                   value="<?= htmlspecialchars($branch['contact_phone'] ?? $_POST['phone'] ?? '') ?>">
                            <small class="form-text text-muted">Branch contact number</small>
                        </div>
                    </div>

                    <?php if ($isEdit): ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                       <?= $branch['is_active'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="is_active">
                                    Branch is active
                                </label>
                            </div>
                            <small class="form-text text-muted">Inactive branches won't appear in voucher creation</small>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                        <a href="<?= $baseUrl ?>/company/branches" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> <?= $isEdit ? 'Update Branch' : 'Create Branch' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
