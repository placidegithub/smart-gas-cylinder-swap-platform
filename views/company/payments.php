<?php
$baseUrl = \App\Config::BASE_URL;
?>

<style>
.action-btn {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
    margin: 0.1rem;
}
.payment-row:hover {
    background-color: #f8f9fa;
}
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2><i class="bi bi-credit-card"></i> Company Payments</h2>
        <p class="text-muted mb-0">Payment transactions for <?= htmlspecialchars($company['name']) ?></p>
    </div>
</div>

<?php if (!empty($_SESSION['company_success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($_SESSION['company_success']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['company_success']); ?>
<?php endif; ?>

<?php if (!empty($_SESSION['company_error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($_SESSION['company_error']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['company_error']); ?>
<?php endif; ?>

<!-- Stats Cards -->
<div class="row mb-4">
    <div class="col-md-3 col-6 mb-2">
        <div class="card bg-primary text-white h-100">
            <div class="card-body py-3">
                <h6 class="card-title mb-1">Total Payments</h6>
                <h3 class="mb-0"><?= number_format($stats['total']) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-2">
        <div class="card bg-success text-white h-100">
            <div class="card-body py-3">
                <h6 class="card-title mb-1">Completed</h6>
                <h3 class="mb-0"><?= number_format($stats['completed']) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-2">
        <div class="card bg-warning text-dark h-100">
            <div class="card-body py-3">
                <h6 class="card-title mb-1">Pending</h6>
                <h3 class="mb-0"><?= number_format($stats['pending']) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-2">
        <div class="card bg-info text-white h-100">
            <div class="card-body py-3">
                <h6 class="card-title mb-1">Total Revenue</h6>
                <h3 class="mb-0"><?= number_format($stats['total_amount']) ?> RWF</h3>
            </div>
        </div>
    </div>
</div>

<!-- Filter Tabs -->
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link <?= !$filter ? 'active' : '' ?>" href="<?= $baseUrl ?>/company/payments">
            <i class="bi bi-list"></i> All
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filter === 'pending' ? 'active' : '' ?>" href="<?= $baseUrl ?>/company/payments?status=pending">
            <i class="bi bi-hourglass-split"></i> Pending
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filter === 'initiated' ? 'active' : '' ?>" href="<?= $baseUrl ?>/company/payments?status=initiated">
            <i class="bi bi-arrow-repeat"></i> Initiated
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filter === 'completed' ? 'active' : '' ?>" href="<?= $baseUrl ?>/company/payments?status=completed">
            <i class="bi bi-check-circle"></i> Completed
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filter === 'failed' ? 'active' : '' ?>" href="<?= $baseUrl ?>/company/payments?status=failed">
            <i class="bi bi-x-circle"></i> Failed
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filter === 'cancelled' ? 'active' : '' ?>" href="<?= $baseUrl ?>/company/payments?status=cancelled">
            <i class="bi bi-slash-circle"></i> Cancelled
        </a>
    </li>
</ul>

<!-- Payments Table -->
<div class="card">
    <div class="card-body">
        <?php if (empty($payments)): ?>
            <div class="text-center py-5">
                <i class="bi bi-credit-card display-1 text-muted"></i>
                <p class="text-muted mt-3">No payments found<?= $filter ? ' with status: ' . htmlspecialchars($filter) : '' ?>.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Branch</th>
                            <th>Cylinder</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Method</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $payment): ?>
                            <tr class="payment-row">
                                <td><strong>#<?= $payment['id'] ?></strong></td>
                                <td>
                                    <small><?= date('M j, Y', strtotime($payment['created_at'])) ?></small>
                                    <br><small class="text-muted"><?= date('H:i', strtotime($payment['created_at'])) ?></small>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($payment['customer_name'] ?? 'N/A') ?></strong>
                                    <br><small class="text-muted"><?= htmlspecialchars($payment['customer_phone'] ?? '') ?></small>
                                </td>
                                <td><?= htmlspecialchars($payment['branch_name'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($payment['cylinder_type_name'] ?? 'N/A') ?></td>
                                <td><strong><?= number_format($payment['amount']) ?> RWF</strong></td>
                                <td>
                                    <?php
                                    $statusConfig = match($payment['payment_status']) {
                                        'completed' => ['class' => 'bg-success', 'icon' => 'check-circle'],
                                        'pending' => ['class' => 'bg-warning text-dark', 'icon' => 'hourglass-split'],
                                        'initiated' => ['class' => 'bg-info', 'icon' => 'arrow-repeat'],
                                        'failed' => ['class' => 'bg-danger', 'icon' => 'x-circle'],
                                        'cancelled' => ['class' => 'bg-secondary', 'icon' => 'slash-circle'],
                                        default => ['class' => 'bg-secondary', 'icon' => 'question-circle']
                                    };
                                    ?>
                                    <span class="badge <?= $statusConfig['class'] ?>">
                                        <i class="bi bi-<?= $statusConfig['icon'] ?> me-1"></i>
                                        <?= ucfirst($payment['payment_status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($payment['hdev_payment_id']): ?>
                                        <span class="badge bg-info"><i class="bi bi-phone me-1"></i>Mobile</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><i class="bi bi-cash me-1"></i>Cash</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if (in_array($payment['payment_status'], ['pending', 'initiated', 'failed'])): ?>
                                        <!-- Pay Now Button -->
                                        <a href="<?= $baseUrl ?>/company/payments/pay?id=<?= $payment['id'] ?>" 
                                           class="btn btn-success btn-sm action-btn" 
                                           title="Mark as Paid (Cash)">
                                            <i class="bi bi-cash-coin"></i> Pay
                                        </a>
                                        
                                        <!-- Cancel Button -->
                                        <a href="<?= $baseUrl ?>/company/payments/cancel?id=<?= $payment['id'] ?>" 
                                           class="btn btn-danger btn-sm action-btn"
                                           onclick="return confirm('Are you sure you want to cancel this payment?')"
                                           title="Cancel Payment">
                                            <i class="bi bi-x-lg"></i> Cancel
                                        </a>
                                    <?php elseif ($payment['payment_status'] === 'completed'): ?>
                                        <span class="text-success"><i class="bi bi-check-circle-fill"></i> Paid</span>
                                    <?php elseif ($payment['payment_status'] === 'cancelled'): ?>
                                        <span class="text-muted"><i class="bi bi-slash-circle"></i> Cancelled</span>
                                    <?php endif; ?>
                                    
                                    <!-- View Receipt -->
                                    <a href="<?= $baseUrl ?>/company/payments/receipt?id=<?= $payment['id'] ?>" 
                                       class="btn btn-outline-secondary btn-sm action-btn"
                                       title="View/Print Receipt">
                                        <i class="bi bi-receipt"></i>
                                    </a>
                                    
                                    <!-- View Voucher -->
                                    <?php if (!empty($payment['voucher_id'])): ?>
                                        <a href="<?= $baseUrl ?>/vouchers/view?id=<?= urlencode($payment['voucher_id']) ?>" 
                                           class="btn btn-outline-primary btn-sm action-btn"
                                           title="View Voucher">
                                            <i class="bi bi-ticket"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="mt-3 text-muted small">
                <i class="bi bi-info-circle me-1"></i>
                Showing <?= count($payments) ?> payment(s)<?= $filter ? ' with status: ' . ucfirst($filter) : '' ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Legend -->
<div class="card mt-3">
    <div class="card-body py-2">
        <small class="text-muted">
            <strong>Status Legend:</strong>
            <span class="badge bg-warning text-dark ms-2"><i class="bi bi-hourglass-split"></i> Pending</span> - Awaiting payment
            <span class="badge bg-info ms-2"><i class="bi bi-arrow-repeat"></i> Initiated</span> - Mobile payment sent
            <span class="badge bg-success ms-2"><i class="bi bi-check-circle"></i> Completed</span> - Payment received
            <span class="badge bg-danger ms-2"><i class="bi bi-x-circle"></i> Failed</span> - Payment failed
            <span class="badge bg-secondary ms-2"><i class="bi bi-slash-circle"></i> Cancelled</span> - Payment cancelled
        </small>
    </div>
</div>
