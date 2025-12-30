<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
$statusColors = [
    'created' => 'warning',
    'used' => 'success',
    'expired' => 'danger',
    'cancelled' => 'secondary',
];

// Build a human-readable SMS preview for demo/printing
$publicUrl = \App\Services\QrCodeService::getQRUrl($voucher['id']);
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
    .print-border {
        border: 1px solid #000 !important;
    }
}
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-10 mx-auto">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Voucher Details / Customer Receipt</h5>
                    <button class="btn btn-light btn-sm no-print" onclick="window.print()">
                        <i class="bi bi-printer"></i> Print
                    </button>
                </div>
                <div class="card-body print-border">
                    <div class="row">
                        <div class="col-md-8">
                            <table class="table table-bordered">
                                <tr>
                                    <th width="200">Voucher ID</th>
                                    <td><code><?= htmlspecialchars($voucher['id']) ?></code></td>
                                </tr>
                                <tr>
                                    <th>Status</th>
                                    <td>
                                        <span class="badge bg-<?= $statusColors[$voucher['status']] ?? 'secondary' ?>">
                                            <?= strtoupper($voucher['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Company</th>
                                    <td><?= htmlspecialchars($voucher['company_name']) ?></td>
                                </tr>
                                <tr>
                                    <th>Cylinder Type</th>
                                    <td><?= htmlspecialchars($voucher['cylinder_type_name']) ?> (<?= $voucher['capacity_kg'] ?>kg)</td>
                                </tr>
                                <tr>
                                    <th>Customer</th>
                                    <td>
                                        <?= htmlspecialchars($voucher['customer_name']) ?><br>
                                        <small class="text-muted"><?= htmlspecialchars($voucher['customer_phone']) ?></small>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Source Branch</th>
                                    <td><?= htmlspecialchars($voucher['source_branch_name']) ?> - <?= htmlspecialchars($voucher['source_district']) ?></td>
                                </tr>
                                <?php if ($voucher['destination_branch_name']): ?>
                                <tr>
                                    <th>Destination Branch</th>
                                    <td><?= htmlspecialchars($voucher['destination_branch_name']) ?></td>
                                </tr>
                                <?php endif; ?>
                                <tr>
                                    <th>Created At</th>
                                    <td><?= date('Y-m-d H:i:s', strtotime($voucher['created_at'])) ?></td>
                                </tr>
                                <tr>
                                    <th>Expires At</th>
                                    <td><?= date('Y-m-d H:i:s', strtotime($voucher['expires_at'])) ?></td>
                                </tr>
                                <?php if ($voucher['redeemed_at']): ?>
                                <tr>
                                    <th>Redeemed At</th>
                                    <td><?= date('Y-m-d H:i:s', strtotime($voucher['redeemed_at'])) ?></td>
                                </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                        <div class="col-md-4 text-center">
                            <h6>QR Code</h6>
                            <div class="border p-3 mb-3">
                                <?php
                                $qrImageUrl = \App\Services\QrCodeService::getQRImageUrl($voucher['id']);
                                ?>
                                <img src="<?= htmlspecialchars($qrImageUrl) ?>" 
                                     alt="QR Code" class="img-fluid" 
                                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'200\' height=\'200\'%3E%3Ctext x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dy=\'.3em\'%3EQR Code%3C/text%3E%3C/svg%3E'">
                            </div>
                            <p class="small text-muted">Scan this QR code at destination branch</p>
                            <p class="small"><strong>Voucher ID:</strong><br><code><?= htmlspecialchars($voucher['id']) ?></code></p>
                            <a href="<?= $qrUrl ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                View Public Link
                            </a>
                        </div>
                    </div>

                    <hr class="mt-4">

                    <div class="row">
                        <div class="col-md-8">
                            <h6>Notification Status (Proof of Delivery)</h6>
                            <p class="small text-muted mb-2">
                                This shows the actual notifications sent to the customer as proof/evidence.
                            </p>
                            <?php if (!empty($notifications)): ?>
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered">
                                        <thead>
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
                                                    <td>
                                                        <small><?= htmlspecialchars($notif['recipient']) ?></small>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $statusBadge = [
                                                            'sent' => 'success',
                                                            'pending' => 'warning',
                                                            'failed' => 'danger',
                                                            'delivered' => 'success'
                                                        ];
                                                        $badgeColor = $statusBadge[$notif['status']] ?? 'secondary';
                                                        ?>
                                                        <span class="badge bg-<?= $badgeColor ?>">
                                                            <?= strtoupper($notif['status']) ?>
                                                        </span>
                                                        <?php if ($notif['status'] === 'failed' && !empty($notif['provider_response'])): ?>
                                                            <br><small class="text-danger"><?= htmlspecialchars(substr($notif['provider_response'], 0, 50)) ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($notif['sent_at']): ?>
                                                            <small><?= date('Y-m-d H:i:s', strtotime($notif['sent_at'])) ?></small>
                                                        <?php else: ?>
                                                            <small class="text-muted">Not sent</small>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    <small>No notifications have been sent yet for this voucher.</small>
                                </div>
                            <?php endif; ?>

                            <hr class="my-3">

                            <h6>Customer Proof (SMS Preview)</h6>
                            <p class="small text-muted mb-1">
                                This is the exact SMS text the system sends to the customer's phone
                                (via the configured SMS gateway in production).
                            </p>
                            <div class="border rounded p-2 bg-light">
                                <small><?= nl2br(htmlspecialchars($smsPreview)) ?></small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <h6>Staff Notes</h6>
                            <p class="small text-muted mb-1">
                                Customer must present either this printed receipt, the SMS/Email notification on their phone,
                                or the QR code at the destination branch as proof.
                            </p>
                            <?php if (!empty($notifications)): ?>
                                <?php
                                $sentCount = 0;
                                foreach ($notifications as $notif) {
                                    if ($notif['status'] === 'sent' || $notif['status'] === 'delivered') {
                                        $sentCount++;
                                    }
                                }
                                ?>
                                <div class="alert alert-<?= $sentCount > 0 ? 'success' : 'warning' ?> mt-3">
                                    <small>
                                        <strong>Notifications:</strong> <?= $sentCount ?> of <?= count($notifications) ?> sent successfully
                                    </small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mt-3 no-print">
                        <a href="<?= $baseUrl ?>/dashboard" class="btn btn-secondary">Back to Dashboard</a>
                        <a href="<?= $baseUrl ?>/vouchers/list" class="btn btn-outline-primary">View All Vouchers</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

