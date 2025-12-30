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
<div class="row mb-3">
    <div class="col-12">
        <a href="<?= $baseUrl ?>/dashboard" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">
            <i class="bi bi-ticket-perforated"></i> 
            <?= $filter === 'used' ? 'Used Vouchers' : 'All Vouchers' ?>
        </h5>
        <div>
            <?php if ($filter === 'all'): ?>
                <a href="<?= $baseUrl ?>/dashboard/vouchers/used" class="btn btn-light btn-sm me-2">
                    View Used Only
                </a>
            <?php else: ?>
                <a href="<?= $baseUrl ?>/dashboard/vouchers" class="btn btn-light btn-sm me-2">
                    View All
                </a>
            <?php endif; ?>
            <a href="<?= $baseUrl ?>/vouchers/create" class="btn btn-light btn-sm">
                <i class="bi bi-plus-circle"></i> Create New
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="mb-3">
            <span class="badge bg-info">Total: <?= count($vouchers) ?> voucher(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Voucher ID</th>
                        <th>Customer</th>
                        <th>Company</th>
                        <th>Cylinder Type</th>
                        <th>Source Branch</th>
                        <?php if ($filter === 'used'): ?>
                            <th>Destination Branch</th>
                            <th>Redeemed At</th>
                        <?php endif; ?>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($vouchers)): ?>
                        <tr>
                            <td colspan="<?= $filter === 'used' ? '10' : '8' ?>" class="text-center text-muted py-4">
                                <i class="bi bi-inbox"></i><br>
                                No vouchers found
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($vouchers as $v): ?>
                            <tr>
                                <td>
                                    <code class="small"><?= substr($v['id'], 0, 8) ?>...</code>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($v['customer_name'] ?? 'N/A') ?></strong><br>
                                    <small class="text-muted">
                                        <i class="bi bi-telephone"></i> <?= htmlspecialchars($v['customer_phone'] ?? 'N/A') ?>
                                    </small>
                                </td>
                                <td><?= htmlspecialchars($v['company_name'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($v['cylinder_type_name'] ?? 'N/A') ?></td>
                                <td>
                                    <?= htmlspecialchars($v['source_branch_name'] ?? 'N/A') ?>
                                    <?php if (!empty($v['source_district'])): ?>
                                        <br><small class="text-muted"><?= htmlspecialchars($v['source_district']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <?php if ($filter === 'used'): ?>
                                    <td>
                                        <?= htmlspecialchars($v['destination_branch_name'] ?? 'N/A') ?>
                                    </td>
                                    <td>
                                        <?= $v['redeemed_at'] ? date('Y-m-d H:i', strtotime($v['redeemed_at'])) : 'N/A' ?>
                                    </td>
                                <?php endif; ?>
                                <td>
                                    <span class="badge bg-<?= $statusColors[$v['status']] ?? 'secondary' ?>">
                                        <?= strtoupper($v['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <small><?= date('Y-m-d', strtotime($v['created_at'])) ?></small><br>
                                    <small class="text-muted"><?= date('H:i', strtotime($v['created_at'])) ?></small>
                                </td>
                                <td>
                                    <a href="<?= $baseUrl ?>/vouchers/view?id=<?= $v['id'] ?>" 
                                       class="btn btn-sm btn-outline-primary" 
                                       title="View Details">
                                        <i class="bi bi-eye"></i> View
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

