<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
?>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-0 pb-0">
                <h4 class="mb-0">
                    <i class="bi bi-credit-card text-primary"></i> Create Payment
                </h4>
                <p class="text-muted mb-0">Initiate service charge payment for customer</p>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle"></i> <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= $baseUrl ?>/payments/create">
                    <div class="mb-3">
                        <label for="voucher_id" class="form-label">
                            <i class="bi bi-ticket-perforated"></i> Voucher ID <span class="text-danger">*</span>
                        </label>
                        <input type="text" 
                               class="form-control" 
                               id="voucher_id" 
                               name="voucher_id" 
                               value="<?= htmlspecialchars($voucher['id'] ?? $_POST['voucher_id'] ?? '') ?>" 
                               required
                               placeholder="Enter voucher ID">
                        <small class="form-text text-muted">
                            Enter the voucher ID for which payment should be created
                        </small>
                    </div>

                    <?php if ($voucher): ?>
                        <div class="alert alert-info">
                            <h6><i class="bi bi-info-circle"></i> Voucher Details</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <strong>Customer:</strong> <?= htmlspecialchars($voucher['customer_name'] ?? 'N/A') ?><br>
                                    <strong>Phone:</strong> <?= htmlspecialchars($voucher['customer_phone'] ?? 'N/A') ?><br>
                                    <strong>Company:</strong> <?= htmlspecialchars($voucher['company_name'] ?? 'N/A') ?>
                                </div>
                                <div class="col-md-6">
                                    <strong>Cylinder Type:</strong> <?= htmlspecialchars($voucher['cylinder_type_name'] ?? 'N/A') ?><br>
                                    <strong>Capacity:</strong> <?= htmlspecialchars($voucher['capacity_kg'] ?? 'N/A') ?> kg<br>
                                    <strong>Service Charge:</strong> 
                                    <span class="badge bg-primary">
                                        <?php
                                        $amount = match((float)($voucher['capacity_kg'] ?? 0)) {
                                            6.0 => 1000,
                                            12.0 => 2000,
                                            15.0 => 2500,
                                            default => 2500
                                        };
                                        echo number_format($amount, 0) . ' RWF';
                                        ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="customer_phone" class="form-label">
                            <i class="bi bi-phone"></i> Customer Phone Number
                        </label>
                        <input type="text" 
                               class="form-control" 
                               id="customer_phone" 
                               name="customer_phone" 
                               value="<?= htmlspecialchars($voucher['customer_phone'] ?? $_POST['customer_phone'] ?? '') ?>" 
                               placeholder="+250788123456">
                        <small class="form-text text-muted">
                            Customer phone number (will use voucher's phone if not provided)
                        </small>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Create Payment & Send SMS
                        </button>
                        <a href="<?= $baseUrl ?>/payments/list" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

