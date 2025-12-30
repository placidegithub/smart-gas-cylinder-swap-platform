<?php
// Short URL handler for vouchers - makes QR codes easier to scan
// Usage: /public/v.php?id=xxx or /public/v.php/xxx

require_once __DIR__ . '/../src/bootstrap.php';

use App\Models\Voucher;

// Get voucher ID
$voucherId = $_GET['id'] ?? '';

// If not in query, try path format
if (empty($voucherId)) {
    $path = $_SERVER['REQUEST_URI'];
    $path = urldecode($path);
    $path = parse_url($path, PHP_URL_PATH);
    $parts = explode('/', trim($path, '/'));
    
    // Find v.php and get next part, or use last part
    $index = array_search('v.php', $parts);
    if ($index !== false && isset($parts[$index + 1])) {
        $voucherId = trim($parts[$index + 1]);
    } else {
        $lastPart = end($parts);
        if (strpos($lastPart, '-') !== false && strlen($lastPart) > 20) {
            $voucherId = trim($lastPart);
        }
    }
}

// Clean up
$voucherId = str_replace('.php', '', $voucherId);
$voucherId = trim($voucherId);

// Validate
if (empty($voucherId) || strlen($voucherId) < 20 || strpos($voucherId, '-') === false) {
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Voucher Not Found</title>
        <style>
            body { font-family: Arial; text-align: center; padding: 50px; background: #f8f9fa; }
            .box { max-width: 500px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; }
        </style>
    </head>
    <body>
        <div class="box">
            <h1>❌ Voucher Not Found</h1>
            <p>Invalid voucher ID.</p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Redirect to full voucher page
$baseUrl = rtrim(\App\Config::BASE_URL, '/');
header('Location: ' . $baseUrl . '/public/voucher.php?id=' . urlencode($voucherId));
exit;

