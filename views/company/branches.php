<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
?>

<?php if (!empty($success)): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($success) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (!empty($error)): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row mb-3">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <h4><i class="bi bi-geo-alt-fill"></i> Manage Branches</h4>
            <div>
                <a href="<?= $baseUrl ?>/company/dashboard" class="btn btn-outline-secondary me-2">
                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                </a>
                <a href="<?= $baseUrl ?>/company/branches/create" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Add New Branch
                </a>
            </div>
        </div>
        <p class="text-muted">Manage your company's branch locations</p>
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
                                <th>District</th>
                                <th>Address</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($branches)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">No branches found. Create your first branch!</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($branches as $branch): ?>
                                    <tr class="<?= !$branch['is_active'] ? 'table-secondary' : '' ?>">
                                        <td><?= $branch['id'] ?></td>
                                        <td><strong><?= htmlspecialchars($branch['name']) ?></strong></td>
                                        <td>
                                            <span class="badge bg-info">
                                                <i class="bi bi-geo-alt"></i> <?= htmlspecialchars($branch['district']) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($branch['address'] ?: '-') ?></td>
                                        <td><?= htmlspecialchars($branch['contact_phone'] ?: '-') ?></td>
                                        <td>
                                            <?php if ($branch['is_active']): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="<?= $baseUrl ?>/company/branches/edit?id=<?= $branch['id'] ?>" 
                                                   class="btn btn-sm btn-outline-primary" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <?php if ($branch['is_active']): ?>
                                                    <a href="<?= $baseUrl ?>/company/branches/delete?id=<?= $branch['id'] ?>" 
                                                       class="btn btn-sm btn-outline-danger"
                                                       title="Delete"
                                                       onclick="return confirm('Are you sure you want to delete this branch? This action cannot be undone.')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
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
