<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voucher - <?= htmlspecialchars($voucher['id']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; padding: 20px; }
        .voucher-card { max-width: 600px; margin: 0 auto; }
    </style>
</head>
<body>
    <div class="container">
        <div class="voucher-card card shadow">
            <div class="card-header bg-primary text-white text-center">
                <h4 class="mb-0">Gas Cylinder Swap Voucher</h4>
            </div>
            <div class="card-body text-center">
                <div class="mb-4">
                    <?php
                    require_once __DIR__ . '/../../src/bootstrap.php';
                    $qrImageUrl = \App\Services\QrCodeService::getQRImageUrl($voucher['id']);
                    ?>
                    <img src="<?= htmlspecialchars($qrImageUrl) ?>" 
                         alt="QR Code" class="img-fluid"
                         onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'300\' height=\'300\'%3E%3Ctext x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dy=\'.3em\'%3EQR Code%3C/text%3E%3C/svg%3E'">
                </div>
                <h5>Voucher ID</h5>
                <p class="lead"><code><?= htmlspecialchars($voucher['id']) ?></code></p>
                
                <hr>
                
                <div class="text-start">
                    <p><strong>Company:</strong> <?= htmlspecialchars($voucher['company_name']) ?></p>
                    <p><strong>Type:</strong> <?= htmlspecialchars($voucher['cylinder_type_name']) ?></p>
                    <p><strong>Source:</strong> <?= htmlspecialchars($voucher['source_branch_name']) ?></p>
                    <p><strong>Status:</strong> 
                        <span class="badge bg-<?= $voucher['status'] === 'used' ? 'success' : 'warning' ?>">
                            <?= strtoupper($voucher['status']) ?>
                        </span>
                    </p>
                    <p><strong>Expires:</strong> <?= date('Y-m-d', strtotime($voucher['expires_at'])) ?></p>
                </div>
                
                <div class="alert alert-info mt-3">
                    <small>Present this QR code at any branch of <strong><?= htmlspecialchars($voucher['company_name']) ?></strong> to redeem your cylinder.</small>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

