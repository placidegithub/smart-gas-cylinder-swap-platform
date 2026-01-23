<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
?>

<div class="row mb-3">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <h4><i class="bi bi-person-badge"></i> Customers</h4>
            <a href="<?= $baseUrl ?>/users/list" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to System Users
            </a>
        </div>
        <p class="text-muted">View all registered customers</p>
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
                                <th>National ID</th>
                                <th>Vouchers</th>
                                <th>Status</th>
                                <th>Registered</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($customers)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted">No customers found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($customers as $customer): ?>
                                    <tr class="<?= !$customer['is_active'] ? 'table-secondary' : '' ?>">
                                        <td><?= $customer['id'] ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($customer['full_name']) ?></strong>
                                        </td>
                                        <td><?= htmlspecialchars($customer['phone']) ?></td>
                                        <td><?= htmlspecialchars($customer['email'] ?: '-') ?></td>
                                        <td><?= htmlspecialchars($customer['national_id'] ?: '-') ?></td>
                                        <td>
                                            <span class="badge bg-info"><?= (int)$customer['voucher_count'] ?> vouchers</span>
                                        </td>
                                        <td>
                                            <?php if ($customer['is_active']): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small><?= date('Y-m-d', strtotime($customer['created_at'])) ?></small>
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
