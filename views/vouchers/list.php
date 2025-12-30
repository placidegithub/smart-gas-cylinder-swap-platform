<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
$statusColors = [
    'created' => 'warning',
    'used' => 'success',
    'expired' => 'danger',
    'cancelled' => 'secondary',
];
?>
<div class="container-fluid">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">All Vouchers</h5>
            <a href="<?= $baseUrl ?>/vouchers/create" class="btn btn-light btn-sm">
                <i class="bi bi-plus-circle"></i> Create New
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Voucher ID</th>
                            <th>Customer</th>
                            <th>Company</th>
                            <th>Type</th>
                            <th>Source Branch</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($vouchers)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted">No vouchers found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($vouchers as $v): ?>
                                <tr>
                                    <td><code><?= substr($v['id'], 0, 8) ?>...</code></td>
                                    <td>
                                        <?= htmlspecialchars($v['customer_name']) ?><br>
                                        <small class="text-muted"><?= htmlspecialchars($v['customer_phone']) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($v['company_name']) ?></td>
                                    <td><?= htmlspecialchars($v['cylinder_type_name']) ?></td>
                                    <td><?= htmlspecialchars($v['source_branch_name']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $statusColors[$v['status']] ?? 'secondary' ?>">
                                            <?= strtoupper($v['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('Y-m-d H:i', strtotime($v['created_at'])) ?></td>
                                    <td>
                                        <a href="<?= $baseUrl ?>/vouchers/view?id=<?= $v['id'] ?>" class="btn btn-sm btn-outline-primary">
                                            View
                                        </a>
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

