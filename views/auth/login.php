<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
?>
<div class="auth-container">
    <div class="card shadow-sm">
        <div class="card-body">
            <h4 class="card-title mb-3 text-center">Staff Login</h4>
            <p class="text-muted small text-center mb-4">
                Use your phone number and password to access the system.
            </p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger py-2">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= $baseUrl ?>/login">
                <div class="mb-3">
                    <label for="phone" class="form-label">Phone number</label>
                    <input type="text" class="form-control" id="phone" name="phone"
                           placeholder="+2507..." required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password"
                           placeholder="Enter password" required>
                    <div class="form-text">
                        For the default admin user, use password: <strong>Admin@123</strong>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                    Login
                </button>
            </form>
        </div>
    </div>
</div>


