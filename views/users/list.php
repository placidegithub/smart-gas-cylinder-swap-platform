<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
$currentUser = $_SESSION[Config::SESSION_USER_KEY] ?? null;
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
            <h4><i class="bi bi-people-fill"></i> System Users</h4>
            <div>
                <a href="<?= $baseUrl ?>/users/customers" class="btn btn-outline-secondary me-2">
                    <i class="bi bi-person-badge"></i> View Customers
                </a>
                <a href="<?= $baseUrl ?>/users/create" class="btn btn-primary">
                    <i class="bi bi-person-plus"></i> Create New User
                </a>
            </div>
        </div>
        <p class="text-muted">Manage platform administrators, company admins, and staff accounts</p>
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
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted">No system users found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                    <?php 
                                    $isSuperAdmin = ($user['id'] == 1 && $user['role'] === 'platform_admin');
                                    $isCurrentUser = ($currentUser && $currentUser['id'] == $user['id']);
                                    ?>
                                    <tr class="<?= !$user['is_active'] ? 'table-secondary' : '' ?>">
                                        <td><?= $user['id'] ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($user['full_name']) ?></strong>
                                            <?php if ($isSuperAdmin): ?>
                                                <span class="badge bg-dark ms-1">Super Admin</span>
                                            <?php endif; ?>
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
                                                <span class="badge bg-secondary">Disabled</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small><?= date('Y-m-d', strtotime($user['created_at'])) ?></small>
                                        </td>
                                        <td>
                                            <?php if (!$isSuperAdmin): ?>
                                                <div class="btn-group" role="group">
                                                    <a href="<?= $baseUrl ?>/users/edit?id=<?= $user['id'] ?>" 
                                                       class="btn btn-sm btn-outline-primary" title="Edit">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    
                                                    <?php if (!$isCurrentUser): ?>
                                                        <a href="<?= $baseUrl ?>/users/toggle?id=<?= $user['id'] ?>" 
                                                           class="btn btn-sm <?= $user['is_active'] ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                                                           title="<?= $user['is_active'] ? 'Disable' : 'Enable' ?>"
                                                           onclick="return confirm('Are you sure you want to <?= $user['is_active'] ? 'disable' : 'enable' ?> this user?')">
                                                            <i class="bi bi-<?= $user['is_active'] ? 'pause-circle' : 'play-circle' ?>"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    
                                                    <!-- Role change dropdown -->
                                                    <div class="btn-group" role="group">
                                                        <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" 
                                                                data-bs-toggle="dropdown" title="Change Role">
                                                            <i class="bi bi-person-gear"></i>
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li><h6 class="dropdown-header">Change Role</h6></li>
                                                            <?php 
                                                            $roles = ['platform_admin' => 'Platform Admin', 'company_admin' => 'Company Admin', 'staff' => 'Staff'];
                                                            foreach ($roles as $roleKey => $roleName): 
                                                                if ($roleKey !== $user['role']):
                                                            ?>
                                                                <li>
                                                                    <form action="<?= $baseUrl ?>/users/change-role" method="POST" style="display:inline;">
                                                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                                        <input type="hidden" name="role" value="<?= $roleKey ?>">
                                                                        <button type="submit" class="dropdown-item" 
                                                                                onclick="return confirm('Change role to <?= $roleName ?>?')">
                                                                            <?= $roleName ?>
                                                                        </button>
                                                                    </form>
                                                                </li>
                                                            <?php 
                                                                endif;
                                                            endforeach; 
                                                            ?>
                                                        </ul>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted small">Protected</span>
                                            <?php endif; ?>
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
