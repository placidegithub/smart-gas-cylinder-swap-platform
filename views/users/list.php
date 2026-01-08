<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
?>
<div class="row mb-3">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <h4><i class="bi bi-people"></i> All Users</h4>
            <a href="<?= $baseUrl ?>/users/create" class="btn btn-primary">
                <i class="bi bi-person-plus"></i> Create New User
            </a>
        </div>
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
                                <th>Role</th>
                                <th>Company</th>
                                <th>Status</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted">No users found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?= $user['id'] ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($user['full_name']) ?></strong>
                                            <?php if ($user['national_id']): ?>
                                                <br><small class="text-muted">ID: <?= htmlspecialchars($user['national_id']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($user['phone']) ?></td>
                                        <td><?= htmlspecialchars($user['email'] ?: '-') ?></td>
                                        <td>
                                            <?php
                                            $roleBadges = [
                                                'platform_admin' => 'danger',
                                                'company_admin' => 'warning',
                                                'staff' => 'info',
                                                'customer' => 'secondary',
                                            ];
                                            $badgeColor = $roleBadges[$user['role']] ?? 'secondary';
                                            ?>
                                            <span class="badge bg-<?= $badgeColor ?>">
                                                <?= ucfirst(str_replace('_', ' ', $user['role'])) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($user['company_name'] ?: '-') ?></td>
                                        <td>
                                            <?php if ($user['is_active']): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small><?= date('Y-m-d', strtotime($user['created_at'])) ?></small>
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

