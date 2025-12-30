<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
?>
<div class="row mb-3">
    <div class="col-12">
        <a href="<?= $baseUrl ?>/dashboard" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">
            <i class="bi bi-geo-alt"></i> All Branches
        </h5>
    </div>
    <div class="card-body">
        <div class="mb-3">
            <span class="badge bg-info">Total: <?= count($branches) ?> branch(es)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Branch Name</th>
                        <th>Company</th>
                        <th>District</th>
                        <th>Sector</th>
                        <th>Address</th>
                        <th>Contact</th>
                        <th>Vouchers Created</th>
                        <th>Vouchers Redeemed</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($branches)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                <i class="bi bi-inbox"></i><br>
                                No branches found
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($branches as $branch): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($branch['name']) ?></strong>
                                </td>
                                <td>
                                    <span class="badge bg-primary">
                                        <?= htmlspecialchars($branch['company_name']) ?>
                                    </span>
                                </td>
                                <td>
                                    <i class="bi bi-geo-alt-fill text-primary"></i>
                                    <?= htmlspecialchars($branch['district']) ?>
                                </td>
                                <td><?= htmlspecialchars($branch['sector'] ?? 'N/A') ?></td>
                                <td>
                                    <small><?= htmlspecialchars($branch['address'] ?? 'N/A') ?></small>
                                </td>
                                <td>
                                    <?php if (!empty($branch['contact_phone'])): ?>
                                        <i class="bi bi-telephone"></i>
                                        <?= htmlspecialchars($branch['contact_phone']) ?>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-info">
                                        <?= $branch['vouchers_created'] ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-success">
                                        <?= $branch['vouchers_redeemed'] ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $branch['is_active'] ? 'success' : 'secondary' ?>">
                                        <?= $branch['is_active'] ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

