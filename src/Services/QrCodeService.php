<?php

namespace App\Services;

use App\Config;

class QrCodeService
{
    /**
     * Get the local network IP address (for mobile device access)
     * Returns IP like 192.168.1.100 instead of localhost
     */
    private static function getLocalIP(): string
    {
        // Try to get local IP address for mobile device access
        // This allows phones on the same network to access the server
        
        // Method 1: Check SERVER_ADDR (most reliable)
        if (!empty($_SERVER['SERVER_ADDR']) && $_SERVER['SERVER_ADDR'] !== '127.0.0.1' && $_SERVER['SERVER_ADDR'] !== '::1') {
            return $_SERVER['SERVER_ADDR'];
        }
        
        // Method 2: Get from network interfaces (Windows/Linux)
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // Windows: Use ipconfig
            $output = @shell_exec('ipconfig');
            if ($output) {
                if (preg_match('/IPv4 Address[.\s]+:\s*(\d+\.\d+\.\d+\.\d+)/', $output, $matches)) {
                    $ip = $matches[1];
                    // Skip 127.0.0.1 and 169.254.x.x (APIPA)
                    if ($ip !== '127.0.0.1' && strpos($ip, '169.254.') !== 0) {
                        return $ip;
                    }
                }
            }
        } else {
            // Linux/Mac: Use hostname -I
            $output = @shell_exec('hostname -I 2>/dev/null');
            if ($output) {
                $ips = explode(' ', trim($output));
                foreach ($ips as $ip) {
                    $ip = trim($ip);
                    // Skip 127.0.0.1
                    if ($ip !== '127.0.0.1' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                        return $ip;
                    }
                }
            }
        }
        
        // Fallback: Use localhost (will work on same device only)
        return 'localhost';
    }

    /**
     * Get the full absolute URL for QR codes (works on all devices)
     * Automatically detects protocol and host from current request
     * Uses local IP address for mobile device compatibility
     */
    private static function getFullBaseUrl(): string
    {
        // Check if we have a full URL configured (for production)
        // If BASE_URL already starts with http:// or https://, use it as-is
        if (strpos(Config::BASE_URL, 'http://') === 0 || strpos(Config::BASE_URL, 'https://') === 0) {
            return rtrim(Config::BASE_URL, '/');
        }
        
        // Auto-detect protocol and host from current request
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        
        // For QR codes, use local IP address instead of localhost
        // This allows mobile devices on the same network to access the server
        $host = self::getLocalIP();
        
        // If we got localhost, try HTTP_HOST as fallback
        if ($host === 'localhost' && !empty($_SERVER['HTTP_HOST'])) {
            $httpHost = $_SERVER['HTTP_HOST'];
            // Only use if it's not localhost
            if ($httpHost !== 'localhost' && $httpHost !== '127.0.0.1') {
                $host = $httpHost;
            }
        }
        
        // Get the base path
        $basePath = rtrim(Config::BASE_URL, '/');
        
        // Build full URL
        return $protocol . $host . $basePath;
    }

    public static function generate(string $voucherId): string
    {
        // Create QR code storage directory if it doesn't exist
        $storagePath = Config::QR_STORAGE_PATH;
        if (!is_dir($storagePath)) {
            mkdir($storagePath, 0755, true);
        }

        // QR code data - MUST be absolute URL (with http:// or https://) for QR scanners to work
        $fullBaseUrl = self::getFullBaseUrl();
        $qrData = $fullBaseUrl . '/public/v.php?id=' . urlencode($voucherId);

        // Generate QR code using QR Server API (free and reliable)
        $filename = $voucherId . '.png';
        $filepath = $storagePath . '/' . $filename;

        // Use QR Server API (free, no API key needed)
        $qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($qrData);
        
        $image = @file_get_contents($qrApiUrl);
        
        if ($image !== false && strlen($image) > 0) {
            file_put_contents($filepath, $image);
        } else {
            // If API fails, create a simple text file with voucher ID
            // The view will display the voucher ID as a fallback
            file_put_contents($filepath, $voucherId);
        }

        return Config::BASE_URL . '/public/qr_codes/' . $filename;
    }

    public static function getQRUrl(string $voucherId): string
    {
        // Return absolute URL for QR code (works on all devices)
        $fullBaseUrl = self::getFullBaseUrl();
        return $fullBaseUrl . '/public/v.php?id=' . urlencode($voucherId);
    }

    public static function getQRImageUrl(string $voucherId): string
    {
        // Return URL for QR code image (for display in views)
        $qrData = self::getQRUrl($voucherId);
        
        // Use QR Server API for on-the-fly QR code generation
        return 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($qrData);
    }
}
