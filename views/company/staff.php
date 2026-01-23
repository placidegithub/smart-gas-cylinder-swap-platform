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
            <h4><i class="bi bi-people-fill"></i> Manage Staff</h4>
            <div>
                <a href="<?= $baseUrl ?>/company/dashboard" class="btn btn-outline-secondary me-2">
                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                </a>
                <a href="<?= $baseUrl ?>/company/staff/create" class="btn btn-primary">
                    <i class="bi bi-person-plus"></i> Add Staff Member
                </a>
            </div>
        </div>
        <p class="text-muted">Manage your company's staff members</p>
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
                                <th>Branch</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($staffList)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">No staff members found. Add your first staff member!</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($staffList as $staff): ?>
                                    <tr class="<?= !$staff['is_active'] ? 'table-secondary' : '' ?>">
                                        <td><?= $staff['id'] ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($staff['full_name']) ?></strong>
                                            <?php if ($staff['national_id']): ?>
                                                <br><small class="text-muted">ID: <?= htmlspecialchars($staff['national_id']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($staff['phone']) ?></td>
                                        <td><?= htmlspecialchars($staff['email'] ?: '-') ?></td>
                                        <td>
                                            <?php if ($staff['branch_name']): ?>
                                                <span class="badge bg-info">
                                                    <i class="bi bi-geo-alt"></i> <?= htmlspecialchars($staff['branch_name']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($staff['is_active']): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Disabled</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="<?= $baseUrl ?>/company/staff/edit?id=<?= $staff['id'] ?>" 
                                                   class="btn btn-sm btn-outline-primary" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="<?= $baseUrl ?>/company/staff/toggle?id=<?= $staff['id'] ?>" 
                                                   class="btn btn-sm <?= $staff['is_active'] ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                                                   title="<?= $staff['is_active'] ? 'Disable' : 'Enable' ?>"
                                                   onclick="return confirm('Are you sure you want to <?= $staff['is_active'] ? 'disable' : 'enable' ?> this staff member?')">
                                                    <i class="bi bi-<?= $staff['is_active'] ? 'pause-circle' : 'play-circle' ?>"></i>
                                                </a>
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
