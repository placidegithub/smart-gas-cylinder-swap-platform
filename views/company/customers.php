<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
?>

<div class="row mb-3">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <h4><i class="bi bi-person-badge-fill"></i> Company Customers</h4>
            <a href="<?= $baseUrl ?>/company/dashboard" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>
        <p class="text-muted">Customers who have used vouchers from your company</p>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Total Vouchers</th>
                                <th>Redeemed</th>
                                <th>Last Activity</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($customers)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">No customers found yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($customers as $customer): ?>
                                    <tr>
                                        <td><?= $customer['id'] ?></td>
                                        <td><strong><?= htmlspecialchars($customer['full_name']) ?></strong></td>
                                        <td><?= htmlspecialchars($customer['phone']) ?></td>
                                        <td><?= htmlspecialchars($customer['email'] ?: '-') ?></td>
                                        <td>
                                            <span class="badge bg-primary"><?= $customer['voucher_count'] ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-success"><?= $customer['redeemed_count'] ?></span>
                                        </td>
                                        <td>
                                            <small><?= $customer['last_voucher_date'] ? date('Y-m-d H:i', strtotime($customer['last_voucher_date'])) : '-' ?></small>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-6">
        <div class="card shadow-sm border-info">
            <div class="card-body text-center">
                <h3 class="text-info"><?= count($customers) ?></h3>
                <p class="text-muted mb-0">Total Unique Customers</p>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm border-success">
            <div class="card-body text-center">
                <h3 class="text-success">
                    <?= array_sum(array_column($customers, 'redeemed_count')) ?>
                </h3>
                <p class="text-muted mb-0">Total Redeemed Vouchers</p>
            </div>
        </div>
    </div>
</div>
