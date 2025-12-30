<?php
// Image serving script - serves images from this directory
$imageName = $_GET['img'] ?? '';

// Security: Only allow alphanumeric, dash, underscore, and dot
if (!preg_match('/^[a-zA-Z0-9._-]+\.(jpg|jpeg|png|gif|webp)$/i', $imageName)) {
    http_response_code(400);
    die('Invalid image name');
}

$imagePath = __DIR__ . '/' . basename($imageName);

// Check if file exists
if (!file_exists($imagePath)) {
    http_response_code(404);
    die('Image not found');
}

// Get MIME type
$mimeTypes = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
];

$ext = strtolower(pathinfo($imageName, PATHINFO_EXTENSION));
$mimeType = $mimeTypes[$ext] ?? 'image/jpeg';

// Set headers
header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($imagePath));
header('Cache-Control: max-age=31536000, public');

// Output image
readfile($imagePath);
exit;

