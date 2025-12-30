<?php
// Test image path
require_once __DIR__ . '/src/bootstrap.php';
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
$imagePath = $baseUrl . '/public/assets/images/sp-gas.jpg';

echo "<h2>Image Path Test</h2>";
echo "<p><strong>BASE_URL:</strong> " . htmlspecialchars(Config::BASE_URL) . "</p>";
echo "<p><strong>Full Image Path:</strong> " . htmlspecialchars($imagePath) . "</p>";
echo "<p><strong>File Exists:</strong> " . (file_exists(__DIR__ . '/public/assets/images/sp-gas.jpg') ? 'YES' : 'NO') . "</p>";
echo "<hr>";
echo "<h3>Test Image Display:</h3>";
echo "<img src='" . htmlspecialchars($imagePath) . "' alt='Test' style='max-width: 200px; border: 2px solid red;'>";
echo "<hr>";
echo "<h3>Direct URL Test:</h3>";
echo "<p>Try this URL directly in browser:</p>";
echo "<a href='" . htmlspecialchars($imagePath) . "' target='_blank'>" . htmlspecialchars($imagePath) . "</a>";
?>

