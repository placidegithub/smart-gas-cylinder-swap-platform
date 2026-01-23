<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">
            <i class="bi bi-credit-card text-primary"></i> Payment Management
        </h2>
        <p class="text-muted mb-0">Manage service charge payments for gas cylinder swaps</p>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0 hover-card h-100" style="border-left: 4px solid #667eea !important;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="bg-primary bg-opacity-10 rounded p-3">
                        <i class="bi bi-credit-card text-primary" style="font-size: 2rem;"></i>
                    </div>
                    <span class="badge bg-primary">Total</span>
                </div>
                <h3 class="mb-1"><?= (int)$stats['total'] ?></h3>
                <p class="text-muted small mb-0">All Payments</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0 hover-card h-100" style="border-left: 4px solid #10b981 !important;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="bg-success bg-opacity-10 rounded p-3">
                        <i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
                    </div>
                    <span class="badge bg-success">Completed</span>
                </div>
                <h3 class="mb-1 text-success"><?= (int)$stats['completed'] ?></h3>
                <p class="text-muted small mb-0">Completed Payments</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0 hover-card h-100" style="border-left: 4px solid #f59e0b !important;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="bg-warning bg-opacity-10 rounded p-3">
                        <i class="bi bi-clock-history text-warning" style="font-size: 2rem;"></i>
                    </div>
                    <span class="badge bg-warning text-dark">Pending</span>
                </div>
                <h3 class="mb-1"><?= (int)$stats['pending'] ?></h3>
                <p class="text-muted small mb-0">Pending Payments</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0 hover-card h-100" style="border-left: 4px solid #8b5cf6 !important;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="bg-purple bg-opacity-10 rounded p-3" style="background-color: rgba(139, 92, 246, 0.1) !important;">
                        <i class="bi bi-cash-coin text-purple" style="font-size: 2rem; color: #8b5cf6;"></i>
                    </div>
                    <span class="badge" style="background-color: #8b5cf6;">Total</span>
                </div>
                <h3 class="mb-1"><?= number_format($stats['total_amount'], 0) ?> RWF</h3>
                <p class="text-muted small mb-0">Total Revenue</p>
            </div>
        </div>
    </div>
</div>

<!-- Filter Tabs -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <ul class="nav nav-pills">
            <li class="nav-item">
                <a class="nav-link <?= !$filter ? 'active' : '' ?>" href="<?= $baseUrl ?>/payments/list">
                    All Payments
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $filter === 'pending' ? 'active' : '' ?>" href="<?= $baseUrl ?>/payments/list?status=pending">
                    Pending
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $filter === 'completed' ? 'active' : '' ?>" href="<?= $baseUrl ?>/payments/list?status=completed">
                    Completed
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $filter === 'failed' ? 'active' : '' ?>" href="<?= $baseUrl ?>/payments/list?status=failed">
                    Failed
                </a>
            </li>
        </ul>
    </div>
</div>

<!-- Payments Table -->
<div class="card shadow-sm border-0">
    <div class="card-body">
        <?php if (empty($payments)): ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                <p class="text-muted mt-3">No payments found.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>Customer</th>
                            <th>Voucher ID</th>
                            <th>Cylinder Type</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Created By</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td><strong>#<?= $payment['id'] ?></strong></td>
                                <td>
                                    <div><?= htmlspecialchars($payment['customer_name'] ?? 'N/A') ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($payment['customer_phone'] ?? '') ?></small>
                                </td>
                                <td>
                                    <code><?= htmlspecialchars(substr($payment['swap_voucher_id'], 0, 8)) ?></code>
                                </td>
                                <td><?= htmlspecialchars($payment['cylinder_type_name'] ?? 'N/A') ?></td>
                                <td><strong><?= number_format($payment['amount'], 0) ?> RWF</strong></td>
                                <td>
                                    <?php
                                    $statusClass = match($payment['payment_status']) {
                                        'completed' => 'success',
                                        'initiated' => 'info',
                                        'pending' => 'warning',
                                        'failed' => 'danger',
                                        'cancelled' => 'secondary',
                                        default => 'secondary'
                                    };
                                    ?>
                                    <span class="badge bg-<?= $statusClass ?>">
                                        <?= ucfirst($payment['payment_status']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($payment['created_by_name'] ?? 'N/A') ?></td>
                                <td><?= date('M d, Y H:i', strtotime($payment['created_at'])) ?></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="<?= $baseUrl ?>/payments/view?id=<?= $payment['id'] ?>" class="btn btn-sm btn-outline-primary" title="View">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php if (in_array($payment['payment_status'], ['pending', 'initiated', 'failed'])): ?>
                                            <a href="<?= $baseUrl ?>/payments/process?voucher_id=<?= urlencode($payment['swap_voucher_id']) ?>&payment_id=<?= $payment['id'] ?>" class="btn btn-sm btn-success" title="Pay">
                                                <i class="bi bi-credit-card"></i> Pay
                                            </a>
                                            <button type="button" class="btn btn-sm btn-danger" title="Cancel" onclick="cancelPayment(<?= $payment['id'] ?>)">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function cancelPayment(paymentId) {
    if (confirm('Are you sure you want to cancel this payment?')) {
        window.location.href = '<?= $baseUrl ?>/payments/cancel?id=' + paymentId;
    }
}
</script>

