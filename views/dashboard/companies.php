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
            <i class="bi bi-building"></i> All Gas Companies
        </h5>
    </div>
    <div class="card-body">
        <div class="mb-3">
            <span class="badge bg-info">Total: <?= count($companies) ?> company(ies)</span>
        </div>
        <div class="row g-3">
            <?php if (empty($companies)): ?>
                <div class="col-12 text-center text-muted py-5">
                    <i class="bi bi-inbox" style="font-size: 3rem;"></i><br>
                    No companies found
                </div>
            <?php else: ?>
                <?php foreach ($companies as $company): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 border">
                            <div class="card-body">
                                <h5 class="card-title">
                                    <i class="bi bi-building text-primary"></i>
                                    <?= htmlspecialchars($company['name']) ?>
                                </h5>
                                <p class="card-text">
                                    <small class="text-muted">Code: <strong><?= htmlspecialchars($company['code']) ?></strong></small>
                                </p>
                                <?php if (!empty($company['description'])): ?>
                                    <p class="card-text small text-muted">
                                        <?= htmlspecialchars(substr($company['description'], 0, 100)) ?>
                                        <?= strlen($company['description']) > 100 ? '...' : '' ?>
                                    </p>
                                <?php endif; ?>
                                <hr>
                                <div class="row text-center">
                                    <div class="col-6">
                                        <div class="text-muted small">Branches</div>
                                        <div class="h5 mb-0 text-primary"><?= $company['branch_count'] ?></div>
                                    </div>
                                    <div class="col-6">
                                        <div class="text-muted small">Vouchers</div>
                                        <div class="h5 mb-0 text-success"><?= $company['voucher_count'] ?></div>
                                    </div>
                                </div>
                                <?php if (!empty($company['contact_phone'])): ?>
                                    <hr>
                                    <p class="mb-0 small">
                                        <i class="bi bi-telephone"></i> 
                                        <?= htmlspecialchars($company['contact_phone']) ?>
                                    </p>
                                <?php endif; ?>
                                <?php if (!empty($company['contact_email'])): ?>
                                    <p class="mb-0 small">
                                        <i class="bi bi-envelope"></i> 
                                        <?= htmlspecialchars($company['contact_email']) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                            <div class="card-footer bg-light">
                                <small class="text-muted">
                                    Status: 
                                    <span class="badge bg-<?= $company['is_active'] ? 'success' : 'secondary' ?>">
                                        <?= $company['is_active'] ? 'Active' : 'Inactive' ?>
                                    </span>
                                </small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

