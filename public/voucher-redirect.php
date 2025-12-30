<?php
// QR Code Redirect Handler - Auto-redirects to voucher details
// This ensures QR scanners open the page directly instead of showing just a link

require_once __DIR__ . '/../src/bootstrap.php';

use App\Models\Voucher;

// Get voucher ID from query parameter
$voucherId = $_GET['id'] ?? $_GET['v'] ?? '';

// Also try to get from URL path (handles /public/voucher.php/xxx format)
if (empty($voucherId)) {
    $path = $_SERVER['REQUEST_URI'];
    
    // Decode URL encoding (%20 -> space, etc.)
    $path = urldecode($path);
    
    // Get just the path part
    $path = parse_url($path, PHP_URL_PATH);
    $parts = explode('/', trim($path, '/'));
    
    // Find voucher-redirect.php or voucher.php in path and get next part
    $index = false;
    foreach ($parts as $i => $part) {
        if (strpos($part, 'voucher') !== false && strpos($part, '.php') !== false) {
            $index = $i;
            break;
        }
    }
    
    if ($index !== false && isset($parts[$index + 1])) {
        $voucherId = trim($parts[$index + 1]);
    } else {
        // Try last part if it looks like a UUID
        $lastPart = end($parts);
        if (strpos($lastPart, '-') !== false && strlen($lastPart) > 20) {
            $voucherId = trim($lastPart);
        }
    }
    
    // Clean up
    if ($voucherId) {
        $voucherId = str_replace('.php', '', $voucherId);
        $voucherId = trim($voucherId);
    }
}

// Validate voucher ID
if (empty($voucherId) || strlen($voucherId) < 8) {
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
        </style>
    </head>
    <body>
        <div class="error-box">
            <h1>❌ Voucher Not Found</h1>
            <p>The voucher ID is missing or invalid.</p>
            <p><small>Please scan the QR code again or check the URL.</small></p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Check if voucher exists
$voucher = Voucher::findById($voucherId);
if (!$voucher) {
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
        </style>
    </head>
    <body>
        <div class="error-box">
            <h1>❌ Voucher Not Found</h1>
            <p>The voucher with ID <code><?= htmlspecialchars($voucherId) ?></code> was not found.</p>
            <p><small>Please verify the QR code is correct.</small></p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Auto-redirect to voucher details page
$baseUrl = rtrim(\App\Config::BASE_URL, '/');
$redirectUrl = $baseUrl . '/public/voucher.php?id=' . urlencode($voucherId);

// Use JavaScript redirect for immediate redirect, with meta refresh as fallback
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="0;url=<?= htmlspecialchars($redirectUrl) ?>">
    <title>Loading Voucher...</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: center;
            padding: 50px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            margin: 0;
        }
        .loading-box {
            max-width: 400px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.1);
            padding: 40px;
            border-radius: 15px;
            backdrop-filter: blur(10px);
        }
        .spinner {
            border: 4px solid rgba(255, 255, 255, 0.3);
            border-top: 4px solid white;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        a {
            color: white;
            text-decoration: underline;
            display: inline-block;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="loading-box">
        <div class="spinner"></div>
        <h2>Loading Voucher Details...</h2>
        <p>Redirecting to voucher information...</p>
        <p><small>If you are not redirected automatically, <a href="<?= htmlspecialchars($redirectUrl) ?>">click here</a></small></p>
    </div>
    <script>
        // Immediate redirect
        window.location.href = <?= json_encode($redirectUrl) ?>;
    </script>
</body>
</html>

