<?php
// Test the image.php script
require_once __DIR__ . '/src/bootstrap.php';
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
$imageScript = $baseUrl . '/public/assets/images/image.php';

echo "<h2>Image Script Test</h2>";
echo "<p><strong>Image Script URL:</strong> " . htmlspecialchars($imageScript) . "</p>";
echo "<hr>";

// Test sp-gas.jpg
echo "<h3>Test sp-gas.jpg</h3>";
$testUrl = $imageScript . '?img=sp-gas.jpg';
echo "<p>URL: <a href='" . htmlspecialchars($testUrl) . "' target='_blank'>" . htmlspecialchars($testUrl) . "</a></p>";
echo "<p>File exists: " . (file_exists(__DIR__ . '/public/assets/images/sp-gas.jpg') ? 'YES' : 'NO') . "</p>";
echo "<img src='" . htmlspecialchars($testUrl) . "' alt='Test' style='max-width: 200px; border: 2px solid red;' onerror='alert(\"Failed to load\")'>";
echo "<hr>";

// Test oryx-energies.webp
echo "<h3>Test oryx-energies.webp</h3>";
$testUrl2 = $imageScript . '?img=oryx-energies.webp';
echo "<p>URL: <a href='" . htmlspecialchars($testUrl2) . "' target='_blank'>" . htmlspecialchars($testUrl2) . "</a></p>";
echo "<p>File exists: " . (file_exists(__DIR__ . '/public/assets/images/oryx-energies.webp') ? 'YES' : 'NO') . "</p>";
echo "<img src='" . htmlspecialchars($testUrl2) . "' alt='Test' style='max-width: 200px; border: 2px solid red;'>";
?>

