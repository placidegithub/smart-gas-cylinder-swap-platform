<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
$currentUser = $_SESSION[Config::SESSION_USER_KEY] ?? null;

// Get payment stats if available
$paymentStats = $paymentStats ?? ['total' => 0, 'completed' => 0, 'pending' => 0, 'total_amount' => 0];
?>

<style>
.stat-card {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    border-radius: 12px;
    overflow: hidden;
}
.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15) !important;
}
.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}
.quick-action-btn {
    transition: all 0.2s ease;
    border-radius: 10px;
    padding: 1rem;
}
.quick-action-btn:hover {
    transform: scale(1.02);
}
.welcome-banner {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 15px;
    color: white;
}
.table-modern th {
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.75rem;
    letter-spacing: 0.5px;
    color: #6c757d;
}
</style>

<!-- Welcome Banner -->
<div class="welcome-banner p-4 mb-4 shadow">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h3 class="mb-1"><i class="bi bi-building me-2"></i><?= htmlspecialchars($company['name']) ?></h3>
            <p class="mb-0 opacity-75">Welcome back, <?= htmlspecialchars($currentUser['full_name']) ?>! Here's your company overview.</p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <a href="<?= $baseUrl ?>/company/profile" class="btn btn-light btn-sm">
                <i class="bi bi-gear"></i> Company Settings
            </a>
        </div>
    </div>
</div>

<!-- Stats Cards -->
<div class="row mb-4 g-3">
    <div class="col-lg-3 col-md-6">
        <div class="card stat-card shadow-sm h-100 border-0">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary me-3">
                        <i class="bi bi-geo-alt-fill"></i>
                    </div>
                    <div>
                        <h2 class="fw-bold mb-0"><?= $branchCount ?></h2>
                        <p class="text-muted mb-0 small">Active Branches</p>
                    </div>
                </div>
            </div>
            <a href="<?= $baseUrl ?>/company/branches" class="card-footer bg-primary bg-opacity-10 text-primary text-center text-decoration-none py-2">
                <small>Manage Branches <i class="bi bi-arrow-right"></i></small>
            </a>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="card stat-card shadow-sm h-100 border-0">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-info bg-opacity-10 text-info me-3">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div>
                        <h2 class="fw-bold mb-0"><?= $staffCount ?></h2>
                        <p class="text-muted mb-0 small">Staff Members</p>
                    </div>
                </div>
            </div>
            <a href="<?= $baseUrl ?>/company/staff" class="card-footer bg-info bg-opacity-10 text-info text-center text-decoration-none py-2">
                <small>Manage Staff <i class="bi bi-arrow-right"></i></small>
            </a>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="card stat-card shadow-sm h-100 border-0">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-success bg-opacity-10 text-success me-3">
                        <i class="bi bi-ticket-perforated-fill"></i>
                    </div>
                    <div>
                        <h2 class="fw-bold mb-0"><?= $voucherCount ?></h2>
                        <p class="text-muted mb-0 small">Total Vouchers</p>
                    </div>
                </div>
                <div class="mt-2">
                    <span class="badge bg-success"><?= $redeemedCount ?> Redeemed</span>
                    <span class="badge bg-warning text-dark"><?= $voucherCount - $redeemedCount ?> Pending</span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="card stat-card shadow-sm h-100 border-0">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning me-3">
                        <i class="bi bi-person-badge-fill"></i>
                    </div>
                    <div>
                        <h2 class="fw-bold mb-0"><?= $customerCount ?></h2>
                        <p class="text-muted mb-0 small">Customers Served</p>
                    </div>
                </div>
            </div>
            <a href="<?= $baseUrl ?>/company/customers" class="card-footer bg-warning bg-opacity-10 text-warning text-center text-decoration-none py-2">
                <small>View Customers <i class="bi bi-arrow-right"></i></small>
            </a>
        </div>
    </div>
</div>

<!-- Payment Stats Row -->
<div class="row mb-4 g-3">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center py-3">
                <h5 class="mb-0"><i class="bi bi-credit-card-2-front text-success me-2"></i>Payment Overview</h5>
                <a href="<?= $baseUrl ?>/company/payments" class="btn btn-sm btn-outline-success">View All Payments</a>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-3 col-6 mb-3 mb-md-0">
                        <div class="p-3 rounded bg-light">
                            <h3 class="fw-bold text-primary mb-0"><?= number_format($paymentStats['total']) ?></h3>
                            <small class="text-muted">Total Payments</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3 mb-md-0">
                        <div class="p-3 rounded bg-light">
                            <h3 class="fw-bold text-success mb-0"><?= number_format($paymentStats['completed']) ?></h3>
                            <small class="text-muted">Completed</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="p-3 rounded bg-light">
                            <h3 class="fw-bold text-warning mb-0"><?= number_format($paymentStats['pending']) ?></h3>
                            <small class="text-muted">Pending</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="p-3 rounded bg-light">
                            <h3 class="fw-bold text-info mb-0"><?= number_format($paymentStats['total_amount']) ?></h3>
                            <small class="text-muted">Revenue (RWF)</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions & Recent Vouchers -->
<div class="row mb-4 g-3">
    <div class="col-lg-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="mb-0"><i class="bi bi-lightning-charge-fill text-warning me-2"></i>Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="<?= $baseUrl ?>/company/branches/create" class="btn btn-outline-primary quick-action-btn text-start">
                        <i class="bi bi-plus-circle me-2"></i> Add New Branch
                    </a>
                    <a href="<?= $baseUrl ?>/company/staff/create" class="btn btn-outline-info quick-action-btn text-start">
                        <i class="bi bi-person-plus me-2"></i> Add Staff Member
                    </a>
                    <a href="<?= $baseUrl ?>/company/payments" class="btn btn-outline-success quick-action-btn text-start">
                        <i class="bi bi-credit-card me-2"></i> View Payments
                    </a>
                    <a href="<?= $baseUrl ?>/company/customers" class="btn btn-outline-warning quick-action-btn text-start">
                        <i class="bi bi-people me-2"></i> View Customers
                    </a>
                    <a href="<?= $baseUrl ?>/company/profile" class="btn btn-outline-secondary quick-action-btn text-start">
                        <i class="bi bi-gear me-2"></i> Company Settings
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center py-3">
                <h5 class="mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Recent Vouchers</h5>
                <span class="badge bg-primary"><?= count($recentVouchers) ?> Recent</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentVouchers)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-ticket-perforated display-4 text-muted"></i>
                        <p class="text-muted mt-3">No vouchers created yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-modern mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-3">Voucher ID</th>
                                    <th>Customer</th>
                                    <th>Branch</th>
                                    <th>Date</th>
                                    <th class="pe-3">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentVouchers as $voucher): ?>
                                    <tr>
                                        <td class="ps-3">
                                            <code class="bg-light px-2 py-1 rounded"><?= htmlspecialchars(substr($voucher['id'] ?? '', 0, 8)) ?>...</code>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($voucher['customer_name'] ?? 'N/A') ?></strong>
                                        </td>
                                        <td><?= htmlspecialchars($voucher['branch_name']) ?></td>
                                        <td>
                                            <small class="text-muted"><?= date('M j, H:i', strtotime($voucher['created_at'])) ?></small>
                                        </td>
                                        <td class="pe-3">
                                            <?php
                                            $statusConfig = [
                                                'created' => ['class' => 'warning', 'icon' => 'hourglass-split'],
                                                'used' => ['class' => 'success', 'icon' => 'check-circle'],
                                                'expired' => ['class' => 'secondary', 'icon' => 'x-circle'],
                                                'cancelled' => ['class' => 'danger', 'icon' => 'slash-circle'],
                                            ];
                                            $config = $statusConfig[$voucher['status']] ?? ['class' => 'secondary', 'icon' => 'circle'];
                                            ?>
                                            <span class="badge bg-<?= $config['class'] ?>">
                                                <i class="bi bi-<?= $config['icon'] ?> me-1"></i>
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

<!-- Company Info Footer -->
<div class="row">
    <div class="col-12">
        <div class="card bg-light border-0">
            <div class="card-body py-3">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <small class="text-muted">
                            <i class="bi bi-building me-1"></i> <?= htmlspecialchars($company['name']) ?>
                            <?php if (!empty($company['contact_phone'])): ?>
                                | <i class="bi bi-telephone me-1"></i> <?= htmlspecialchars($company['contact_phone']) ?>
                            <?php endif; ?>
                            <?php if (!empty($company['contact_email'])): ?>
                                | <i class="bi bi-envelope me-1"></i> <?= htmlspecialchars($company['contact_email']) ?>
                            <?php endif; ?>
                        </small>
                    </div>
                    <div class="col-md-6 text-md-end mt-2 mt-md-0">
                        <small class="text-muted">
                            <i class="bi bi-clock me-1"></i> Last updated: <?= date('M j, Y H:i') ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
