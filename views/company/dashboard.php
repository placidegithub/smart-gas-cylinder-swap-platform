<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
$currentUser = $_SESSION[Config::SESSION_USER_KEY] ?? null;
?>

<div class="row mb-4">
    <div class="col-12">
        <h4><i class="bi bi-building"></i> <?= htmlspecialchars($company['name']) ?> Dashboard</h4>
        <p class="text-muted">Welcome, <?= htmlspecialchars($currentUser['full_name']) ?></p>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card shadow-sm hover-card h-100 border-0">
            <div class="card-body text-center">
                <div class="display-4 text-primary mb-2">
                    <i class="bi bi-geo-alt"></i>
                </div>
                <h2 class="fw-bold"><?= $branchCount ?></h2>
                <p class="text-muted mb-0">Branches</p>
            </div>
            <div class="card-footer bg-transparent border-0 text-center">
                <a href="<?= $baseUrl ?>/company/branches" class="btn btn-sm btn-outline-primary">Manage</a>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card shadow-sm hover-card h-100 border-0">
            <div class="card-body text-center">
                <div class="display-4 text-info mb-2">
                    <i class="bi bi-people"></i>
                </div>
                <h2 class="fw-bold"><?= $staffCount ?></h2>
                <p class="text-muted mb-0">Staff Members</p>
            </div>
            <div class="card-footer bg-transparent border-0 text-center">
                <a href="<?= $baseUrl ?>/company/staff" class="btn btn-sm btn-outline-info">Manage</a>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card shadow-sm hover-card h-100 border-0">
            <div class="card-body text-center">
                <div class="display-4 text-success mb-2">
                    <i class="bi bi-ticket-perforated"></i>
                </div>
                <h2 class="fw-bold"><?= $voucherCount ?></h2>
                <p class="text-muted mb-0">Total Vouchers</p>
            </div>
            <div class="card-footer bg-transparent border-0 text-center">
                <span class="badge bg-success"><?= $redeemedCount ?> Redeemed</span>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card shadow-sm hover-card h-100 border-0">
            <div class="card-body text-center">
                <div class="display-4 text-warning mb-2">
                    <i class="bi bi-person-badge"></i>
                </div>
                <h2 class="fw-bold"><?= $customerCount ?></h2>
                <p class="text-muted mb-0">Customers</p>
            </div>
            <div class="card-footer bg-transparent border-0 text-center">
                <a href="<?= $baseUrl ?>/company/customers" class="btn btn-sm btn-outline-warning">View</a>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6 mb-3">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-lightning-charge"></i> Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="<?= $baseUrl ?>/company/branches/create" class="btn btn-outline-primary">
                        <i class="bi bi-plus-circle"></i> Add New Branch
                    </a>
                    <a href="<?= $baseUrl ?>/company/staff/create" class="btn btn-outline-info">
                        <i class="bi bi-person-plus"></i> Add Staff Member
                    </a>
                    <a href="<?= $baseUrl ?>/company/profile" class="btn btn-outline-secondary">
                        <i class="bi bi-gear"></i> Edit Company Profile
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6 mb-3">
        <div class="card shadow-sm">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Vouchers</h5>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentVouchers)): ?>
                    <p class="text-muted text-center py-4">No vouchers yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Customer</th>
                                    <th>Branch</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentVouchers as $voucher): ?>
                                    <tr>
                                        <td><code><?= htmlspecialchars(substr($voucher['voucher_code'], 0, 12)) ?>...</code></td>
                                        <td><?= htmlspecialchars($voucher['customer_name'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($voucher['branch_name']) ?></td>
                                        <td>
                                            <?php
                                            $statusBadges = [
                                                'pending' => 'warning',
                                                'redeemed' => 'success',
                                                'expired' => 'secondary',
                                            ];
                                            $badgeColor = $statusBadges[$voucher['status']] ?? 'secondary';
                                            ?>
                                            <span class="badge bg-<?= $badgeColor ?>">
                                                <?= ucfirst($voucher['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
