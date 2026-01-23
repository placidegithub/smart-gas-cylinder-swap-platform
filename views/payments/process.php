<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
$amount = (float)($payment['amount'] ?? 0);
$amountFormatted = number_format($amount, 0, '.', ',');
?>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <!-- Success Message -->
        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Voucher Summary Card -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">
                    <i class="bi bi-check-circle-fill"></i> Voucher Created Successfully
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Voucher ID:</strong> <code><?= htmlspecialchars(substr($voucher['id'], 0, 8)) ?>...</code></p>
                        <p><strong>Customer:</strong> <?= htmlspecialchars($voucher['customer_name'] ?? 'N/A') ?></p>
                        <p><strong>Phone:</strong> <?= htmlspecialchars($voucher['customer_phone'] ?? 'N/A') ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Company:</strong> <?= htmlspecialchars($voucher['company_name'] ?? 'N/A') ?></p>
                        <p><strong>Cylinder:</strong> <?= htmlspecialchars($voucher['cylinder_type_name'] ?? 'N/A') ?></p>
                        <p><strong>Branch:</strong> <?= htmlspecialchars($voucher['source_branch_name'] ?? 'N/A') ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Card -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="bi bi-credit-card-fill"></i> Collect Service Charge Payment
                </h5>
            </div>
            <div class="card-body">
                <div class="text-center mb-4">
                    <h2 class="text-primary mb-0"><?= $amountFormatted ?> RWF</h2>
                    <p class="text-muted">Service charge for cylinder swap</p>
                </div>

                <div class="row g-4">
                    <!-- Cash Payment Option -->
                    <div class="col-md-6">
                        <div class="card h-100 border-success">
                            <div class="card-header bg-success text-white text-center">
                                <i class="bi bi-cash-coin fs-1"></i>
                                <h5 class="mb-0 mt-2">Cash Payment</h5>
                            </div>
                            <div class="card-body text-center">
                                <p class="text-muted">Customer pays <?= $amountFormatted ?> RWF in cash</p>
                                <form method="POST" action="<?= $baseUrl ?>/payments/cash">
                                    <input type="hidden" name="payment_id" value="<?= htmlspecialchars($payment['id']) ?>">
                                    <input type="hidden" name="voucher_id" value="<?= htmlspecialchars($voucher['id']) ?>">
                                    <button type="submit" class="btn btn-success btn-lg w-100">
                                        <i class="bi bi-check-circle"></i> Confirm Cash Received
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Mobile Money Payment Option -->
                    <div class="col-md-6">
                        <div class="card h-100 border-primary">
                            <div class="card-header bg-primary text-white text-center">
                                <i class="bi bi-phone fs-1"></i>
                                <h5 class="mb-0 mt-2">Mobile Money</h5>
                            </div>
                            <div class="card-body">
                                <p class="text-muted text-center">Pay via MTN MoMo or Airtel Money</p>
                                <form method="POST" action="<?= $baseUrl ?>/payments/mobile">
                                    <input type="hidden" name="payment_id" value="<?= htmlspecialchars($payment['id']) ?>">
                                    <input type="hidden" name="voucher_id" value="<?= htmlspecialchars($voucher['id']) ?>">
                                    <div class="mb-3">
                                        <label for="customer_phone" class="form-label">Phone Number</label>
                                        <input type="text" 
                                               class="form-control" 
                                               id="customer_phone" 
                                               name="customer_phone" 
                                               value="<?= htmlspecialchars($voucher['customer_phone'] ?? '') ?>"
                                               placeholder="0788123456"
                                               required>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-lg w-100">
                                        <i class="bi bi-send"></i> Send Payment Request
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="my-4">

                <!-- Skip Payment (for testing/demo) -->
                <div class="text-center">
                    <a href="<?= $baseUrl ?>/vouchers/view?id=<?= urlencode($voucher['id']) ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-right"></i> Skip Payment (View Voucher)
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.card.border-success:hover, .card.border-primary:hover {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    transform: translateY(-2px);
    transition: all 0.2s ease;
}
</style>
