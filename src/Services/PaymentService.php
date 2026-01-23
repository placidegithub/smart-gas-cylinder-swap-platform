<?php

namespace App\Services;

use App\Config;
use App\Models\Payment;
use App\Models\Notification;
use App\Services\NotificationService;

/**
 * Payment Service for HdevPayment API Integration
 * Handles payment initiation, status updates, and SMS notifications
 */
class PaymentService
{
    private static ?string $apiId = null;
    private static ?string $apiKey = null;
    private static string $apiBaseUrl = 'https://payment.hdevtech.cloud/api_pay/api';

    /**
     * Set API credentials
     */
    public static function setApiCredentials(string $apiId, string $apiKey): void
    {
        self::$apiId = $apiId;
        self::$apiKey = $apiKey;
    }

    /**
     * Get payment amount based on cylinder capacity
     */
    public static function getAmountByCapacity(float $capacityKg): float
    {
        if ($capacityKg <= 6) {
            return 1000.00; // 6kg = 1,000 RWF
        } elseif ($capacityKg <= 12) {
            return 2000.00; // 12kg = 2,000 RWF
        } elseif ($capacityKg <= 15) {
            return 2500.00; // 15kg = 2,500 RWF
        } else {
            // Default for larger sizes
            return 2500.00;
        }
    }

    /**
     * Initiate payment and get payment URL
     */
    public static function initiatePayment(int $paymentId, string $customerPhone, float $amount, string $voucherId): ?string
    {
        if (empty(self::$apiId) || empty(self::$apiKey)) {
            error_log("PAYMENT ERROR: HdevPayment API credentials not configured");
            return null;
        }

        try {
            // Generate secure token for customer payment page
            $token = substr(md5($paymentId . Config::SESSION_USER_KEY), 0, 16);
            
            // Build customer payment page URL (internal system URL)
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $baseUrl = rtrim(Config::BASE_URL, '/');
            
            $customerPaymentUrl = sprintf(
                '%s://%s%s/public/payment?id=%d&token=%s',
                $protocol,
                $host,
                $baseUrl,
                $paymentId,
                $token
            );

            // Also prepare HdevPayment API URL (for actual payment processing)
            $hdevPaymentUrl = sprintf(
                '%s/%s/%s',
                self::$apiBaseUrl,
                urlencode(self::$apiId),
                urlencode(self::$apiKey)
            );

            // Add payment parameters for HdevPayment
            $params = [
                'amount' => $amount,
                'phone' => $customerPhone,
                'voucher_id' => $voucherId,
                'payment_id' => $paymentId,
                'callback_url' => self::getCallbackUrl(),
            ];

            $hdevFullUrl = $hdevPaymentUrl . '?' . http_build_query($params);

            // Update payment record with both URLs
            Payment::update($paymentId, [
                'payment_status' => 'initiated',
                'payment_url' => $customerPaymentUrl, // Customer-facing URL
                'hdev_payment_id' => $hdevFullUrl, // Store HdevPayment URL in hdev_payment_id field temporarily
                'initiated_at' => date('Y-m-d H:i:s'),
                'provider_response' => json_encode([
                    'customer_url' => $customerPaymentUrl,
                    'hdev_url' => $hdevFullUrl,
                    'amount' => $amount,
                    'phone' => $customerPhone,
                ]),
            ]);

            return $customerPaymentUrl;

        } catch (\Exception $e) {
            error_log("PAYMENT ERROR: Failed to initiate payment - " . $e->getMessage());
            Payment::update($paymentId, [
                'payment_status' => 'failed',
                'provider_response' => 'Error: ' . $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Send payment SMS to customer
     */
    public static function sendPaymentSMS(int $userId, string $voucherId, string $phone, string $paymentUrl, float $amount): bool
    {
        $message = self::getPaymentSMSMessage($voucherId, $paymentUrl, $amount);
        
        // Use NotificationService to send SMS
        return NotificationService::sendPaymentNotification($userId, $voucherId, $phone, $message, $paymentUrl);
    }

    /**
     * Get payment SMS message
     */
    private static function getPaymentSMSMessage(string $voucherId, string $paymentUrl, float $amount): string
    {
        $shortId = substr($voucherId, 0, 8);
        $amountFormatted = number_format($amount, 0, '.', ',');
        
        return sprintf(
            "Hello! Please pay your service charge of %s RWF for voucher %s.\n\nClick to pay: %s\n\nEnter your Mobile PIN to complete payment.\n\nThank you!",
            $amountFormatted,
            $shortId,
            $paymentUrl
        );
    }

    /**
     * Get callback URL for payment webhook
     */
    private static function getCallbackUrl(): string
    {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $baseUrl = rtrim(Config::BASE_URL, '/');
        
        return $protocol . '://' . $host . $baseUrl . '/public/webhook/payment-callback';
    }

    /**
     * Verify payment status from HdevPayment API
     */
    public static function verifyPayment(string $hdevPaymentId): ?array
    {
        if (empty(self::$apiId) || empty(self::$apiKey)) {
            return null;
        }

        try {
            // Build verification URL
            $verifyUrl = sprintf(
                '%s/%s/%s/verify',
                self::$apiBaseUrl,
                urlencode(self::$apiId),
                urlencode(self::$apiKey)
            );

            $params = ['payment_id' => $hdevPaymentId];
            $fullUrl = $verifyUrl . '?' . http_build_query($params);

            // Make API request
            $ch = curl_init($fullUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200 && $response) {
                $data = json_decode($response, true);
                return $data;
            }

            return null;

        } catch (\Exception $e) {
            error_log("PAYMENT ERROR: Failed to verify payment - " . $e->getMessage());
            return null;
        }
    }

    /**
     * Handle payment callback/webhook
     */
    public static function handleCallback(array $callbackData): bool
    {
        try {
            $paymentId = $callbackData['payment_id'] ?? null;
            $hdevPaymentId = $callbackData['hdev_payment_id'] ?? null;
            $status = $callbackData['status'] ?? null;

            if (!$paymentId) {
                return false;
            }

            $payment = Payment::findById((int)$paymentId);
            if (!$payment) {
                return false;
            }

            $updateData = [
                'hdev_payment_id' => $hdevPaymentId,
            ];

            if ($status === 'completed' || $status === 'success') {
                $updateData['payment_status'] = 'completed';
                $updateData['completed_at'] = date('Y-m-d H:i:s');
            } elseif ($status === 'failed' || $status === 'cancelled') {
                $updateData['payment_status'] = $status;
            }

            $updateData['provider_response'] = json_encode($callbackData);

            Payment::update((int)$paymentId, $updateData);

            return true;

        } catch (\Exception $e) {
            error_log("PAYMENT ERROR: Failed to handle callback - " . $e->getMessage());
            return false;
        }
    }
}

