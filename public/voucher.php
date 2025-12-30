<?php
// Public voucher viewer - handles /voucher/{id} URLs
require_once __DIR__ . '/../src/bootstrap.php';

use App\Models\Voucher;
use App\Services\QrCodeService;

session_start();

// Extract voucher ID from URL - support multiple formats
$voucherId = null;

// Method 1: Check query parameter (e.g., ?id=xxx)
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $voucherId = trim($_GET['id']);
}
// Method 2: Extract from URL path (e.g., /public/voucher.php/xxx)
else {
    // Get the full request URI
    $path = $_SERVER['REQUEST_URI'];
    
    // Decode URL encoding (%20 -> space, etc.)
    $path = urldecode($path);
    
    // Get just the path part (remove query string if any)
    $path = parse_url($path, PHP_URL_PATH);
    
    // Split into parts
    $parts = explode('/', trim($path, '/'));
    
    // Find voucher.php in path and get next part
    $voucherIndex = false;
    foreach ($parts as $index => $part) {
        if (strpos($part, 'voucher.php') !== false) {
            $voucherIndex = $index;
            break;
        }
    }
    
    if ($voucherIndex !== false && isset($parts[$voucherIndex + 1])) {
        $voucherId = trim($parts[$voucherIndex + 1]);
    } else {
        // Try last part as voucher ID (most common case)
        $lastPart = end($parts);
        // Only use if it looks like a UUID (has dashes and is long enough)
        if (strpos($lastPart, '-') !== false && strlen($lastPart) > 20) {
            $voucherId = trim($lastPart);
        }
    }
    
    // Clean up - remove .php extension if present
    if ($voucherId) {
        $voucherId = str_replace('.php', '', $voucherId);
        $voucherId = trim($voucherId);
    }
}

// Validate voucher ID (should be UUID format - has dashes and is 36 chars)
if (!$voucherId || $voucherId === 'voucher' || strlen($voucherId) < 20 || strpos($voucherId, '-') === false) {
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Voucher Not Found</title>
        <style>
            body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background: #f8f9fa; }
            .error-box { max-width: 500px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            h1 { color: #dc3545; }
            code { background: #f0f0f0; padding: 2px 6px; border-radius: 3px; }
        </style>
    </head>
    <body>
        <div class="error-box">
            <h1>❌ Voucher Not Found</h1>
            <p>The voucher ID is missing or invalid.</p>
            <p><small>URL: <code><?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? 'N/A') ?></code></small></p>
            <p><small>Please scan the QR code again or check the URL.</small></p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

$voucher = Voucher::findById($voucherId);
if (!$voucher) {
    http_response_code(404);
    echo 'Voucher not found';
    exit;
}

$qrUrl = QrCodeService::getQRUrl($voucherId);
$baseUrl = rtrim(\App\Config::BASE_URL, '/');

$statusColors = [
    'created' => 'warning',
    'used' => 'success',
    'expired' => 'danger',
    'cancelled' => 'secondary',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voucher - <?= htmlspecialchars(substr($voucher['id'], 0, 8)) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; padding: 20px; }
        .voucher-card { max-width: 700px; margin: 0 auto; }
        .qr-code-container { background: white; padding: 20px; border-radius: 10px; display: inline-block; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <div class="container">
        <div class="voucher-card card shadow">
            <div class="card-header bg-primary text-white text-center">
                <h4 class="mb-0"><i class="bi bi-ticket-perforated"></i> Gas Cylinder Swap Voucher</h4>
                <small>Staff Verification - All Voucher Details</small>
            </div>
            <div class="card-body text-center">
                <div class="mb-4">
                    <div class="qr-code-container">
                        <?php
                        $qrImageUrl = \App\Services\QrCodeService::getQRImageUrl($voucherId);
                        ?>
                        <img src="<?= htmlspecialchars($qrImageUrl) ?>" 
                             alt="QR Code" 
                             class="img-fluid"
                             style="max-width: 250px;"
                             onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'300\' height=\'300\'%3E%3Ctext x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dy=\'.3em\'%3EQR Code%3C/text%3E%3C/svg%3E'">
                    </div>
                    <p class="mt-3 mb-0"><strong>Scan this QR code to view voucher details</strong></p>
                    <p class="small text-muted">Voucher ID: <code><?= htmlspecialchars($voucher['id']) ?></code></p>
                </div>
                
                <hr>
                
                <div class="text-start">
                    <h6 class="text-primary mb-3">Customer Information</h6>
                    <p><strong>Customer Name:</strong> <?= htmlspecialchars($voucher['customer_name'] ?? 'N/A') ?></p>
                    <p><strong>Phone Number:</strong> <?= htmlspecialchars($voucher['customer_phone'] ?? 'N/A') ?></p>
                    
                    <hr>
                    
                    <h6 class="text-primary mb-3">Voucher Details</h6>
                    <p><strong>Voucher ID:</strong> <code><?= htmlspecialchars($voucher['id']) ?></code></p>
                    <p><strong>Company:</strong> <?= htmlspecialchars($voucher['company_name'] ?? 'N/A') ?></p>
                    <p><strong>Cylinder Type:</strong> <?= htmlspecialchars($voucher['cylinder_type_name'] ?? 'N/A') ?>
                        <?php if (!empty($voucher['capacity_kg'])): ?>
                            (<?= htmlspecialchars($voucher['capacity_kg']) ?>kg)
                        <?php endif; ?>
                    </p>
                    <p><strong>Source Branch:</strong> <?= htmlspecialchars($voucher['source_branch_name'] ?? 'N/A') ?></p>
                    <?php if (!empty($voucher['source_district'])): ?>
                        <p><strong>Source District:</strong> <?= htmlspecialchars($voucher['source_district']) ?></p>
                    <?php endif; ?>
                    
                    <hr>
                    
                    <h6 class="text-primary mb-3">Status & Validity</h6>
                    <p><strong>Status:</strong> 
                        <span class="badge bg-<?= $statusColors[$voucher['status']] ?? 'secondary' ?>">
                            <?= strtoupper($voucher['status']) ?>
                        </span>
                    </p>
                    <p><strong>Created:</strong> <?= date('F j, Y g:i A', strtotime($voucher['created_at'])) ?></p>
                    <p><strong>Expires:</strong> <?= date('F j, Y', strtotime($voucher['expires_at'])) ?></p>
                    
                    <?php if ($voucher['status'] === 'used' && !empty($voucher['destination_branch_name'])): ?>
                        <hr>
                        <h6 class="text-success mb-3">Redemption Information</h6>
                        <p><strong>Redeemed At:</strong> <?= htmlspecialchars($voucher['destination_branch_name']) ?></p>
                        <?php if (!empty($voucher['redeemed_at'])): ?>
                            <p><strong>Redeemed On:</strong> <?= date('F j, Y g:i A', strtotime($voucher['redeemed_at'])) ?></p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                
                <div class="alert alert-success mt-3">
                    <strong><i class="bi bi-check-circle"></i> Staff Verification:</strong><br>
                    <small>This page displays all voucher information created by the admin. Staff at destination branch can verify all details before processing redemption.</small>
                </div>
                
                <div class="alert alert-info">
                    <strong><i class="bi bi-info-circle"></i> Instructions:</strong><br>
                    <small>Customer should present this QR code at any branch of <strong><?= htmlspecialchars($voucher['company_name']) ?></strong> to redeem their cylinder. Staff can scan this QR code to view all details.</small>
                </div>
                
                <?php if ($voucher['status'] === 'created'): ?>
                    <div class="alert alert-warning">
                        <strong><i class="bi bi-exclamation-triangle"></i> Important:</strong><br>
                        <small>This voucher is valid for 30 days from creation date. Make sure to redeem it before the expiration date.</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>

