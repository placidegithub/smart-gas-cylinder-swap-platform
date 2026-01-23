<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
?>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Create Swap Voucher</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>

                    <form method="post" action="<?= $baseUrl ?>/vouchers/create" id="voucherForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="company_id" class="form-label">Gas Company <span class="text-danger">*</span></label>
                                <select class="form-select" id="company_id" name="company_id" required onchange="loadBranchesAndTypes(this.value)">
                                    <option value="">Select Company</option>
                                    <?php foreach ($companies as $company): ?>
                                        <option value="<?= $company['id'] ?>" <?= (!empty($_GET['company_id']) && $_GET['company_id'] == $company['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($company['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="branch_id" class="form-label">Source Branch (District) <span class="text-danger">*</span></label>
                                <select class="form-select" id="branch_id" name="branch_id" required>
                                    <option value="">Select Branch</option>
                                    <?php 
                                    // Group branches by district
                                    $branchesByDistrict = [];
                                    foreach ($branches as $branch) {
                                        $district = $branch['district'];
                                        if (!isset($branchesByDistrict[$district])) {
                                            $branchesByDistrict[$district] = [];
                                        }
                                        $branchesByDistrict[$district][] = $branch;
                                    }
                                    ksort($branchesByDistrict); // Sort districts alphabetically
                                    foreach ($branchesByDistrict as $district => $districtBranches): 
                                    ?>
                                        <optgroup label="<?= htmlspecialchars($district) ?> District">
                                            <?php foreach ($districtBranches as $branch): ?>
                                                <option value="<?= $branch['id'] ?>">
                                                    <?= htmlspecialchars($branch['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">
                                    <i class="bi bi-info-circle"></i> All 30 districts of Rwanda are available. Select branch from any district.
                                </small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="cylinder_type_id" class="form-label">Cylinder Type <span class="text-danger">*</span></label>
                                <select class="form-select" id="cylinder_type_id" name="cylinder_type_id" required>
                                    <option value="">Select Cylinder Type</option>
                                    <?php foreach ($cylinderTypes as $type): ?>
                                        <option value="<?= $type['id'] ?>">
                                            <?= htmlspecialchars($type['name']) ?> (<?= $type['capacity_kg'] ?>kg)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="cylinder_serial" class="form-label">Cylinder Serial Number</label>
                                <input type="text" class="form-control" id="cylinder_serial" name="cylinder_serial" 
                                       placeholder="Enter serial number (optional)">
                                <small class="form-text text-muted">Leave blank to auto-assign available cylinder</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="customer_phone" class="form-label">Customer Phone <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" id="customer_phone" name="customer_phone" 
                                       placeholder="+250788123456" 
                                       pattern="^\+250[0-9]{9}$"
                                       title="Rwanda format: +250 followed by exactly 9 digits (e.g., +250788123456)"
                                       required>
                                <small class="form-text text-muted">Format: +250 followed by exactly 9 digits (e.g., +250788123456)</small>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="customer_name" class="form-label">Customer Name</label>
                                <input type="text" class="form-control" id="customer_name" name="customer_name" 
                                       placeholder="Customer full name (optional)">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="customer_email" class="form-label">Customer Email <span class="text-info">(Recommended)</span></label>
                                <input type="email" class="form-control" id="customer_email" name="customer_email" 
                                       placeholder="customer@example.com">
                                <small class="form-text text-muted">
                                    <i class="bi bi-info-circle"></i> Email will be sent with QR code voucher (works on smartphones)
                                </small>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-plus-circle"></i> Create Voucher
                            </button>
                            <a href="<?= $baseUrl ?>/dashboard" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function loadBranchesAndTypes(companyId) {
    if (!companyId) {
        document.getElementById('branch_id').innerHTML = '<option value="">Select Branch</option>';
        document.getElementById('cylinder_type_id').innerHTML = '<option value="">Select Cylinder Type</option>';
        return;
    }

    // Reload page with company_id parameter
    window.location.href = '<?= $baseUrl ?>/vouchers/create?company_id=' + companyId;
}
</script>

