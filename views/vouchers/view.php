<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
$currentUser = $_SESSION[Config::SESSION_USER_KEY] ?? null;

$statusColors = [
    'created' => 'warning',
    'used' => 'success',
    'expired' => 'danger',
    'cancelled' => 'secondary',
];

$paymentStatusColors = [
    'completed' => 'success',
    'pending' => 'warning',
    'initiated' => 'info',
    'failed' => 'danger',
    'cancelled' => 'secondary',
];

// Generate receipt number
$receiptNumber = 'RCP-' . strtoupper(substr($voucher['id'], 0, 8));
$receiptDate = date('Y-m-d H:i:s');

// Build QR URL
$publicUrl = \App\Services\QrCodeService::getQRUrl($voucher['id']);

// Build SMS preview
$smsPreview = sprintf(
    'Hello %s, your gas cylinder swap voucher is ready. Voucher ID: %s. Company: %s. Type: %s (%skg). Valid until: %s. Link: %s',
    $voucher['customer_name'] ?: 'Customer',
    $voucher['id'],
    $voucher['company_name'],
    $voucher['cylinder_type_name'],
    $voucher['capacity_kg'],
    date('Y-m-d', strtotime($voucher['expires_at'])),
    $publicUrl
);
?>

<style>
@media print {
    .no-print {
        display: none !important;
    }
    .print-only {
        display: block !important;
    }
    body {
        font-size: 12px;
    }
    .receipt-container {
        max-width: 100% !important;
        margin: 0 !important;
        padding: 10px !important;
        box-shadow: none !important;
        border: 1px solid #000 !important;
    }
    .card {
        border: none !important;
        box-shadow: none !important;
    }
    .table {
        font-size: 11px;
    }
}

.receipt-container {
    max-width: 900px;
    margin: 0 auto;
    background: white;
}

.receipt-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 1.5rem;
    border-radius: 10px 10px 0 0;
}

.company-logo {
    width: 60px;
    height: 60px;
    background: white;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: #667eea;
    font-weight: bold;
}

.receipt-title {
    font-size: 1.5rem;
    font-weight: 700;
    letter-spacing: 2px;
}

.receipt-number {
    background: rgba(255,255,255,0.2);
    padding: 0.5rem 1rem;
    border-radius: 5px;
    font-family: monospace;
    font-size: 0.9rem;
}

.info-section {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 1rem;
}

.info-section h6 {
    color: #667eea;
    font-weight: 600;
    margin-bottom: 0.75rem;
    border-bottom: 2px solid #667eea;
    padding-bottom: 0.5rem;
}

.payment-box {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    color: white;
    border-radius: 10px;
    padding: 1.5rem;
    text-align: center;
}

.payment-box.pending {
    background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
    color: #000;
}

.payment-box.failed {
    background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
}

.payment-box.no-payment {
    background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
}

.payment-amount {
    font-size: 2rem;
    font-weight: 700;
}

.qr-section {
    text-align: center;
    padding: 1rem;
    background: #fff;
    border: 2px dashed #667eea;
    border-radius: 10px;
}

.receipt-footer {
    background: #f8f9fa;
    padding: 1rem;
    border-radius: 0 0 10px 10px;
    text-align: center;
    font-size: 0.85rem;
    color: #6c757d;
}

.divider {
    border-top: 2px dashed #dee2e6;
    margin: 1.5rem 0;
}

.stamp {
    display: inline-block;
    padding: 0.5rem 1rem;
    border: 3px solid;
    border-radius: 5px;
    font-weight: bold;
    text-transform: uppercase;
    transform: rotate(-5deg);
    font-size: 1.2rem;
}

.stamp.paid {
    border-color: #28a745;
    color: #28a745;
}

.stamp.pending {
    border-color: #ffc107;
    color: #856404;
}

.stamp.cancelled {
    border-color: #dc3545;
    color: #dc3545;
}

.stamp.redeemed {
    border-color: #28a745;
    color: #28a745;
}
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <!-- Action Buttons -->
            <div class="mb-3 no-print">
                <a href="<?= $baseUrl ?>/dashboard" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                </a>
                <button class="btn btn-primary" onclick="window.print()">
                    <i class="bi bi-printer"></i> Print Receipt
                </button>
                <a href="<?= $baseUrl ?>/vouchers/list" class="btn btn-outline-info">
                    <i class="bi bi-list"></i> All Vouchers
                </a>
            </div>

            <!-- Receipt Container -->
            <div class="receipt-container shadow">
                <!-- Receipt Header -->
                <div class="receipt-header">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <div class="company-logo">
                                <?= strtoupper(substr($company['name'] ?? $voucher['company_name'], 0, 2)) ?>
                            </div>
                        </div>
                        <div class="col">
                            <div class="receipt-title"><?= htmlspecialchars($company['name'] ?? $voucher['company_name']) ?></div>
                            <div class="small opacity-75">Gas Cylinder Swap Receipt</div>
                        </div>
                        <div class="col-auto text-end">
                            <div class="receipt-number">
                                <strong>Receipt #:</strong> <?= $receiptNumber ?>
                            </div>
                            <div class="small mt-1"><?= date('M j, Y - H:i') ?></div>
                        </div>
                    </div>
                </div>

                <div class="card-body p-4">
                    <div class="row">
                        <!-- Left Column -->
                        <div class="col-md-8">
                            <!-- Customer Information -->
                            <div class="info-section">
                                <h6><i class="bi bi-person-fill me-2"></i>Customer Information</h6>
                                <div class="row">
                                    <div class="col-sm-6">
                                        <p class="mb-1"><strong>Name:</strong></p>
                                        <p class="mb-2"><?= htmlspecialchars($voucher['customer_name'] ?? 'N/A') ?></p>
                                    </div>
                                    <div class="col-sm-6">
                                        <p class="mb-1"><strong>Phone:</strong></p>
                                        <p class="mb-2"><?= htmlspecialchars($voucher['customer_phone'] ?? 'N/A') ?></p>
                                    </div>
                                </div>
                            </div>

                            <!-- Voucher Information -->
                            <div class="info-section">
                                <h6><i class="bi bi-ticket-perforated-fill me-2"></i>Voucher Details</h6>
                                <table class="table table-sm table-borderless mb-0">
                                    <tr>
                                        <td width="40%"><strong>Voucher ID:</strong></td>
                                        <td><code><?= htmlspecialchars($voucher['id']) ?></code></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status:</strong></td>
                                        <td>
                                            <span class="badge bg-<?= $statusColors[$voucher['status']] ?? 'secondary' ?>">
                                                <?= strtoupper($voucher['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Company:</strong></td>
                                        <td><?= htmlspecialchars($voucher['company_name']) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Cylinder Type:</strong></td>
                                        <td><?= htmlspecialchars($voucher['cylinder_type_name']) ?> (<?= $voucher['capacity_kg'] ?>kg)</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Source Branch:</strong></td>
                                        <td><?= htmlspecialchars($voucher['source_branch_name']) ?> - <?= htmlspecialchars($voucher['source_district'] ?? '') ?></td>
                                    </tr>
                                    <?php if (!empty($voucher['destination_branch_name'])): ?>
                                    <tr>
                                        <td><strong>Destination:</strong></td>
                                        <td><?= htmlspecialchars($voucher['destination_branch_name']) ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <tr>
                                        <td><strong>Created:</strong></td>
                                        <td><?= date('M j, Y H:i', strtotime($voucher['created_at'])) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Expires:</strong></td>
                                        <td><?= date('M j, Y H:i', strtotime($voucher['expires_at'])) ?></td>
                                    </tr>
                                    <?php if (!empty($voucher['redeemed_at'])): ?>
                                    <tr>
                                        <td><strong>Redeemed:</strong></td>
                                        <td><?= date('M j, Y H:i', strtotime($voucher['redeemed_at'])) ?></td>
                                    </tr>
                                    <?php endif; ?>
                                </table>
                            </div>

                            <!-- Payment Information -->
                            <?php if ($payment): ?>
                            <div class="info-section">
                                <h6><i class="bi bi-credit-card-fill me-2"></i>Payment Details</h6>
                                <table class="table table-sm table-borderless mb-0">
                                    <tr>
                                        <td width="40%"><strong>Payment ID:</strong></td>
                                        <td>#<?= $payment['id'] ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Amount:</strong></td>
                                        <td><strong class="text-success"><?= number_format($payment['amount']) ?> RWF</strong></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Payment Status:</strong></td>
                                        <td>
                                            <span class="badge bg-<?= $paymentStatusColors[$payment['payment_status']] ?? 'secondary' ?>">
                                                <?= strtoupper($payment['payment_status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Payment Method:</strong></td>
                                        <td>
                                            <?php if (!empty($payment['hdev_payment_id'])): ?>
                                                <span class="badge bg-info"><i class="bi bi-phone me-1"></i>Mobile Money</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary"><i class="bi bi-cash me-1"></i>Cash</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php if (!empty($payment['completed_at'])): ?>
                                    <tr>
                                        <td><strong>Payment Date:</strong></td>
                                        <td><?= date('M j, Y H:i', strtotime($payment['completed_at'])) ?></td>
                                    </tr>
                                    <?php endif; ?>
                                </table>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Right Column -->
                        <div class="col-md-4">
                            <!-- Payment Amount Box -->
                            <?php if ($payment): ?>
                            <div class="payment-box <?= $payment['payment_status'] !== 'completed' ? ($payment['payment_status'] === 'failed' || $payment['payment_status'] === 'cancelled' ? 'failed' : 'pending') : '' ?> mb-3">
                                <div class="small mb-1">Total Amount</div>
                                <div class="payment-amount"><?= number_format($payment['amount']) ?> RWF</div>
                                <div class="small mt-1">
                                    <?php if ($payment['payment_status'] === 'completed'): ?>
                                        <i class="bi bi-check-circle-fill"></i> PAID
                                    <?php elseif ($payment['payment_status'] === 'pending' || $payment['payment_status'] === 'initiated'): ?>
                                        <i class="bi bi-hourglass-split"></i> AWAITING PAYMENT
                                    <?php else: ?>
                                        <i class="bi bi-x-circle-fill"></i> <?= strtoupper($payment['payment_status']) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="payment-box no-payment mb-3">
                                <div class="small mb-1">Payment</div>
                                <div class="payment-amount">N/A</div>
                                <div class="small mt-1">No payment record</div>
                            </div>
                            <?php endif; ?>

                            <!-- QR Code -->
                            <div class="qr-section mb-3">
                                <h6 class="mb-2"><i class="bi bi-qr-code me-1"></i> Scan to Redeem</h6>
                                <?php
                                $qrImageUrl = \App\Services\QrCodeService::getQRImageUrl($voucher['id']);
                                ?>
                                <img src="<?= htmlspecialchars($qrImageUrl) ?>" 
                                     alt="QR Code" 
                                     style="max-width: 150px; height: auto;"
                                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'150\' height=\'150\'%3E%3Crect fill=\'%23f0f0f0\' width=\'150\' height=\'150\'/%3E%3Ctext x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dy=\'.3em\' font-size=\'12\'%3EQR Code%3C/text%3E%3C/svg%3E'">
                                <p class="small text-muted mt-2 mb-1">
                                    Present at destination branch
                                </p>
                                <a href="<?= $qrUrl ?>" target="_blank" class="btn btn-sm btn-outline-primary no-print">
                                    View Public Link
                                </a>
                            </div>

                            <!-- Status Stamp -->
                            <div class="text-center">
                                <?php if ($voucher['status'] === 'used'): ?>
                                    <div class="stamp redeemed">
                                        <i class="bi bi-check-circle"></i> REDEEMED
                                    </div>
                                <?php elseif ($payment && $payment['payment_status'] === 'completed'): ?>
                                    <div class="stamp paid">
                                        <i class="bi bi-check-circle"></i> PAID
                                    </div>
                                <?php elseif ($voucher['status'] === 'cancelled' || $voucher['status'] === 'expired'): ?>
                                    <div class="stamp cancelled">
                                        <i class="bi bi-x-circle"></i> <?= strtoupper($voucher['status']) ?>
                                    </div>
                                <?php else: ?>
                                    <div class="stamp pending">
                                        <i class="bi bi-clock"></i> PENDING
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="divider"></div>

                    <!-- Notification Status -->
                    <?php if (!empty($notifications)): ?>
                    <div class="info-section">
                        <h6><i class="bi bi-bell-fill me-2"></i>Notification Status (Proof of Delivery)</h6>
                        <p class="small text-muted mb-2">
                            This shows the actual notifications sent to the customer as proof/evidence.
                        </p>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Channel</th>
                                        <th>Recipient</th>
                                        <th>Status</th>
                                        <th>Sent At</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($notifications as $notif): ?>
                                    <tr>
                                        <td>
                                            <?php if ($notif['channel'] === 'sms'): ?>
                                                <span class="badge bg-info">SMS</span>
                                            <?php else: ?>
                                                <span class="badge bg-primary">Email</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><small><?= htmlspecialchars($notif['recipient']) ?></small></td>
                                        <td>
                                            <?php
                                            $notifStatus = [
                                                'sent' => 'success',
                                                'pending' => 'warning',
                                                'failed' => 'danger',
                                                'delivered' => 'success'
                                            ];
                                            ?>
                                            <span class="badge bg-<?= $notifStatus[$notif['status']] ?? 'secondary' ?>">
                                                <?= strtoupper($notif['status']) ?>
                                            </span>
                                            <?php if ($notif['status'] === 'failed' && !empty($notif['provider_response'])): ?>
                                                <br><small class="text-danger"><?= htmlspecialchars(substr($notif['provider_response'], 0, 50)) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small>
                                                <?= $notif['sent_at'] ? date('M j, H:i', strtotime($notif['sent_at'])) : 'N/A' ?>
                                            </small>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <small>No notifications have been sent yet for this voucher.</small>
                    </div>
                    <?php endif; ?>

                    <!-- SMS Preview -->
                    <div class="info-section">
                        <h6><i class="bi bi-chat-text-fill me-2"></i>Customer Proof (SMS Preview)</h6>
                        <p class="small text-muted mb-1">
                            This is the exact SMS text the system sends to the customer's phone.
                        </p>
                        <div class="border rounded p-2 bg-light">
                            <small><?= nl2br(htmlspecialchars($smsPreview)) ?></small>
                        </div>
                    </div>

                    <!-- Terms & Conditions -->
                    <div class="mt-3">
                        <h6 class="small text-muted"><i class="bi bi-info-circle me-1"></i>Terms & Conditions</h6>
                        <ul class="small text-muted mb-0" style="font-size: 0.75rem;">
                            <li>This receipt is valid proof of your gas cylinder swap transaction.</li>
                            <li>Present this receipt, QR code, or SMS at the destination branch to collect your cylinder.</li>
                            <li>Voucher is valid until the expiration date shown above.</li>
                            <li>For queries, contact: <?= htmlspecialchars($company['contact_phone'] ?? 'Customer Service') ?></li>
                        </ul>
                    </div>
                </div>

                <!-- Receipt Footer -->
                <div class="receipt-footer">
                    <div class="row align-items-center">
                        <div class="col-md-4">
                            <strong><?= htmlspecialchars($company['name'] ?? $voucher['company_name']) ?></strong><br>
                            <?php if (!empty($company['contact_phone'])): ?>
                                <i class="bi bi-telephone"></i> <?= htmlspecialchars($company['contact_phone']) ?>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4">
                            <small>Receipt generated on</small><br>
                            <strong><?= date('F j, Y \a\t H:i:s') ?></strong>
                        </div>
                        <div class="col-md-4">
                            <small>Served by</small><br>
                            <strong><?= htmlspecialchars($currentUser['full_name'] ?? 'Staff') ?></strong>
                        </div>
                    </div>
                    <hr class="my-2">
                    <small>Thank you for choosing <?= htmlspecialchars($company['name'] ?? $voucher['company_name']) ?>. Safe & reliable gas services.</small>
                </div>
            </div>

            <!-- Print Again Button -->
            <div class="text-center mt-4 no-print">
                <button class="btn btn-lg btn-primary" onclick="window.print()">
                    <i class="bi bi-printer"></i> Print Receipt
                </button>
                <a href="<?= $baseUrl ?>/dashboard" class="btn btn-lg btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                </a>
                <a href="<?= $baseUrl ?>/vouchers/list" class="btn btn-lg btn-outline-info">
                    <i class="bi bi-list"></i> All Vouchers
                </a>
            </div>
        </div>
    </div>
</div>
