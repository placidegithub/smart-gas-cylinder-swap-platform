<?php
// Test script to debug voucher URL parsing
require_once __DIR__ . '/src/bootstrap.php';

$testUrl = '/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/public/voucher.php/6fa3c9d7-6e1b-4932-8e7a-bee971b15187';

echo "<h2>Voucher URL Parsing Test</h2>";
echo "<p><strong>Test URL:</strong> " . htmlspecialchars($testUrl) . "</p>";

// Simulate what voucher.php does
$path = $testUrl;
$path = urldecode($path);
$path = parse_url($path, PHP_URL_PATH);
$parts = explode('/', trim($path, '/'));

echo "<p><strong>Decoded Path:</strong> " . htmlspecialchars($path) . "</p>";
echo "<p><strong>Parts:</strong></p><pre>";
print_r($parts);
echo "</pre>";

// Find voucher.php
$voucherIndex = false;
foreach ($parts as $index => $part) {
    if (strpos($part, 'voucher.php') !== false) {
        $voucherIndex = $index;
        break;
    }
}

echo "<p><strong>Voucher.php Index:</strong> " . ($voucherIndex !== false ? $voucherIndex : 'Not found') . "</p>";

if ($voucherIndex !== false && isset($parts[$voucherIndex + 1])) {
    $voucherId = trim($parts[$voucherIndex + 1]);
    echo "<p><strong>Extracted Voucher ID:</strong> " . htmlspecialchars($voucherId) . "</p>";
} else {
    $lastPart = end($parts);
    echo "<p><strong>Last Part:</strong> " . htmlspecialchars($lastPart) . "</p>";
    if (strpos($lastPart, '-') !== false && strlen($lastPart) > 20) {
        echo "<p><strong>Using Last Part as Voucher ID:</strong> " . htmlspecialchars($lastPart) . "</p>";
    }
}

?>

