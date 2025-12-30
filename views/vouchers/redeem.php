<?php
use App\Config;
use App\Models\Branch;
use App\Models\District;

$baseUrl = rtrim(Config::BASE_URL, '/');
$user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
$branches = Branch::all();

// Load districts (if districts table exists, otherwise use empty array)
try {
    $districts = District::all();
    $provinces = District::getProvinces();
} catch (\Exception $e) {
    // If districts table doesn't exist yet, use empty arrays
    $districts = [];
    $provinces = [];
}
?>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">Redeem Swap Voucher</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>

                    <form method="post" action="<?= $baseUrl ?>/vouchers/redeem">
                        <div class="mb-3">
                            <label for="voucher_id" class="form-label">Voucher ID / QR Code <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-lg" id="voucher_id" name="voucher_id" 
                                   placeholder="Enter voucher ID or scan QR code" required autofocus>
                            <small class="form-text text-muted">Enter the voucher UUID or scan the QR code</small>
                        </div>

                        <div class="mb-3">
                            <label for="district_filter" class="form-label">Filter by District (Optional)</label>
                            <select class="form-select" id="district_filter" onchange="filterBranches(this.value)">
                                <option value="">All Districts</option>
                                <?php foreach ($provinces as $province): ?>
                                    <optgroup label="<?= htmlspecialchars($province) ?>">
                                        <?php 
                                        $provinceDistricts = array_filter($districts, function($d) use ($province) {
                                            return $d['province'] === $province;
                                        });
                                        foreach ($provinceDistricts as $district): 
                                        ?>
                                            <option value="<?= htmlspecialchars($district['name']) ?>">
                                                <?= htmlspecialchars($district['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="branch_id" class="form-label">Destination Branch <span class="text-danger">*</span></label>
                            <select class="form-select" id="branch_id" name="branch_id" required>
                                <option value="">Select Branch</option>
                                <?php foreach ($branches as $branch): ?>
                                    <option value="<?= $branch['id'] ?>" data-district="<?= htmlspecialchars($branch['district']) ?>">
                                        <?= htmlspecialchars($branch['company_name']) ?> - <?= htmlspecialchars($branch['name']) ?> (<?= htmlspecialchars($branch['district']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">
                                <i class="bi bi-info-circle"></i> Select any branch from any of Rwanda's 30 districts
                            </small>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="bi bi-check-circle"></i> Redeem Voucher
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
function filterBranches(districtName) {
    const branchSelect = document.getElementById('branch_id');
    const options = branchSelect.querySelectorAll('option');
    
    options.forEach(option => {
        if (option.value === '') {
            option.style.display = '';
            return;
        }
        
        const optionDistrict = option.getAttribute('data-district');
        if (districtName === '' || optionDistrict === districtName) {
            option.style.display = '';
        } else {
            option.style.display = 'none';
        }
    });
    
    // Reset selection if current selection is hidden
    if (districtName !== '' && branchSelect.value !== '') {
        const selectedOption = branchSelect.options[branchSelect.selectedIndex];
        if (selectedOption.style.display === 'none') {
            branchSelect.value = '';
        }
    }
}
</script>

