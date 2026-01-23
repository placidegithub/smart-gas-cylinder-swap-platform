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
                                   placeholder="Enter voucher ID or scan QR code" required autofocus
                                   onchange="loadVoucherDetails(this.value)">
                            <small class="form-text text-muted">Enter the voucher UUID or scan the QR code</small>
                            <div id="voucher_info" class="mt-2" style="display: none;"></div>
                        </div>

                        <div class="mb-3" id="district_filter_container" style="display: none;">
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

                        <div class="mb-3" id="branch_container" style="display: none;">
                            <label for="branch_id" class="form-label">Destination Branch <span class="text-danger">*</span></label>
                            <select class="form-select" id="branch_id" name="branch_id" required>
                                <option value="">Select Branch</option>
                            </select>
                            <small class="form-text text-muted">
                                <i class="bi bi-info-circle"></i> Select any branch from any of Rwanda's 30 districts
                            </small>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success btn-lg" id="submit_btn" disabled>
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
let allBranches = []; // Store all branches for the voucher's company

function loadVoucherDetails(voucherId) {
    if (!voucherId || voucherId.trim() === '') {
        resetForm();
        return;
    }

    const voucherInfoDiv = document.getElementById('voucher_info');
    const branchContainer = document.getElementById('branch_container');
    const districtFilterContainer = document.getElementById('district_filter_container');
    const branchSelect = document.getElementById('branch_id');
    const submitBtn = document.getElementById('submit_btn');

    // Show loading
    voucherInfoDiv.innerHTML = '<div class="alert alert-info"><i class="bi bi-hourglass-split"></i> Loading voucher details...</div>';
    voucherInfoDiv.style.display = 'block';
    branchContainer.style.display = 'none';
    districtFilterContainer.style.display = 'none';
    branchSelect.innerHTML = '<option value="">Select Branch</option>';
    submitBtn.disabled = true;

    // Fetch voucher details
    fetch('<?= $baseUrl ?>/api/vouchers/details?voucher_id=' + encodeURIComponent(voucherId))
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                voucherInfoDiv.innerHTML = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> ' + data.error + '</div>';
                return;
            }

            const voucher = data.voucher;
            allBranches = data.branches || [];

            // Check voucher status
            if (voucher.status !== 'created') {
                voucherInfoDiv.innerHTML = '<div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> Voucher status: ' + voucher.status.toUpperCase() + '. Cannot redeem this voucher.</div>';
                return;
            }

            // Check expiry
            const expiresAt = new Date(voucher.expires_at);
            const now = new Date();
            if (expiresAt < now) {
                voucherInfoDiv.innerHTML = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> This voucher has expired on ' + expiresAt.toLocaleString() + '</div>';
                return;
            }

            // Show voucher info
            voucherInfoDiv.innerHTML = '<div class="alert alert-success">' +
                '<strong>Voucher Found!</strong><br>' +
                '<small>Company: <strong>' + voucher.company_name + '</strong> | Expires: ' + expiresAt.toLocaleString() + '</small>' +
                '</div>';

            // Populate branches dropdown
            populateBranches(allBranches);
            
            // Show branch and district selectors
            branchContainer.style.display = 'block';
            districtFilterContainer.style.display = 'block';
            submitBtn.disabled = false;
        })
        .catch(error => {
            voucherInfoDiv.innerHTML = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> Error loading voucher details. Please try again.</div>';
            console.error('Error:', error);
        });
}

function populateBranches(branches) {
    const branchSelect = document.getElementById('branch_id');
    branchSelect.innerHTML = '<option value="">Select Branch</option>';
    
    branches.forEach(branch => {
        const option = document.createElement('option');
        option.value = branch.id;
        option.setAttribute('data-district', branch.district);
        option.textContent = branch.name + ' - ' + branch.district;
        branchSelect.appendChild(option);
    });
}

function filterBranches(districtName) {
    if (districtName === '') {
        // Show all branches
        populateBranches(allBranches);
    } else {
        // Filter by district
        const filtered = allBranches.filter(branch => branch.district === districtName);
        populateBranches(filtered);
    }
}

function resetForm() {
    document.getElementById('voucher_info').style.display = 'none';
    document.getElementById('branch_container').style.display = 'none';
    document.getElementById('district_filter_container').style.display = 'none';
    document.getElementById('branch_id').innerHTML = '<option value="">Select Branch</option>';
    document.getElementById('district_filter').value = '';
    document.getElementById('submit_btn').disabled = true;
    allBranches = [];
}
</script>

