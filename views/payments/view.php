<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
?>

<div class="row">
    <div class="col-lg-10 mx-auto">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1">
                    <i class="bi bi-credit-card text-primary"></i> Payment Details
                </h2>
                <p class="text-muted mb-0">Payment ID: #<?= $payment['id'] ?></p>
            </div>
            <div>
                <a href="<?= $baseUrl ?>/payments/list" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back to List
                </a>
            </div>
        </div>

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

        <div class="row g-4">
            <!-- Payment Information -->
            <div class="col-md-6">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0"><i class="bi bi-info-circle"></i> Payment Information</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-borderless">
                            <tr>
                                <th width="40%">Payment ID:</th>
                                <td><strong>#<?= $payment['id'] ?></strong></td>
                            </tr>
                            <tr>
                                <th>Amount:</th>
                                <td><strong class="text-primary" style="font-size: 1.2rem;"><?= number_format($payment['amount'], 0) ?> RWF</strong></td>
                            </tr>
                            <tr>
                                <th>Status:</th>
                                <td>
                                    <?php
                                    $statusClass = match($payment['payment_status']) {
                                        'completed' => 'success',
                                        'initiated' => 'info',
                                        'pending' => 'warning',
                                        'failed' => 'danger',
                                        'cancelled' => 'secondary',
                                        default => 'secondary'
                                    };
                                    ?>
                                    <span class="badge bg-<?= $statusClass ?> fs-6">
                                        <?= ucfirst($payment['payment_status']) ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th>Cylinder Type:</th>
                                <td><?= htmlspecialchars($payment['cylinder_type_name'] ?? 'N/A') ?> (<?= htmlspecialchars($payment['capacity_kg'] ?? 'N/A') ?> kg)</td>
                            </tr>
                            <tr>
                                <th>Created At:</th>
                                <td><?= date('F d, Y H:i:s', strtotime($payment['created_at'])) ?></td>
                            </tr>
                            <?php if ($payment['initiated_at']): ?>
                            <tr>
                                <th>Initiated At:</th>
                                <td><?= date('F d, Y H:i:s', strtotime($payment['initiated_at'])) ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($payment['completed_at']): ?>
                            <tr>
                                <th>Completed At:</th>
                                <td><?= date('F d, Y H:i:s', strtotime($payment['completed_at'])) ?></td>
                            </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Customer Information -->
            <div class="col-md-6">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0"><i class="bi bi-person"></i> Customer Information</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-borderless">
                            <tr>
                                <th width="40%">Name:</th>
                                <td><?= htmlspecialchars($payment['customer_name'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th>Phone:</th>
                                <td><?= htmlspecialchars($payment['customer_phone'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th>Voucher ID:</th>
                                <td><code><?= htmlspecialchars($payment['swap_voucher_id']) ?></code></td>
                            </tr>
                            <tr>
                                <th>Company:</th>
                                <td><?= htmlspecialchars($payment['company_name'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th>Created By:</th>
                                <td><?= htmlspecialchars($payment['created_by_name'] ?? 'N/A') ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Payment URL -->
            <?php if ($payment['payment_url']): ?>
            <div class="col-12">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0"><i class="bi bi-link-45deg"></i> Payment Link</h5>
                    </div>
                    <div class="card-body">
                        <div class="input-group">
                            <input type="text" 
                                   class="form-control" 
                                   value="<?= htmlspecialchars($payment['payment_url']) ?>" 
                                   readonly>
                            <button class="btn btn-outline-primary" 
                                    type="button" 
                                    onclick="navigator.clipboard.writeText(this.previousElementSibling.value); alert('Copied!');">
                                <i class="bi bi-clipboard"></i> Copy
                            </button>
                        </div>
                        <small class="text-muted mt-2 d-block">
                            This link was sent to the customer via SMS. They can click it to complete payment.
                        </small>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Provider Response -->
            <?php if ($payment['provider_response']): ?>
            <div class="col-12">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0"><i class="bi bi-code-square"></i> Provider Response</h5>
                    </div>
                    <div class="card-body">
                        <pre class="bg-light p-3 rounded" style="max-height: 200px; overflow-y: auto;"><?= htmlspecialchars($payment['provider_response']) ?></pre>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

