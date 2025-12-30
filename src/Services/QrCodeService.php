<?php

namespace App\Services;

use App\Config;

class QrCodeService
{
    public static function generate(string $voucherId): string
    {
        // Create QR code storage directory if it doesn't exist
        $storagePath = Config::QR_STORAGE_PATH;
        if (!is_dir($storagePath)) {
            mkdir($storagePath, 0755, true);
        }

        // QR code data (URL to short redirect page that opens voucher details)
        $baseUrl = rtrim(Config::BASE_URL, '/');
        $qrData = $baseUrl . '/public/v.php?id=' . urlencode($voucherId);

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
        $baseUrl = rtrim(Config::BASE_URL, '/');
        // Use short URL that redirects to voucher details (easier for QR scanners)
        return $baseUrl . '/public/v.php?id=' . urlencode($voucherId);
    }

    public static function getQRImageUrl(string $voucherId): string
    {
        // Return URL for QR code image (for display in views)
        $baseUrl = rtrim(Config::BASE_URL, '/');
        $qrData = self::getQRUrl($voucherId);
        
        // Use QR Server API for on-the-fly QR code generation
        return 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($qrData);
    }
}
