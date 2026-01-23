<?php

namespace App\Services;

use App\Config;
use App\Models\Payment;
use App\Models\Notification;
use App\Services\NotificationService;

/**
 * Payment Service for HdevPayment API Integration
 * Handles payment initiation, verification, and automatic database updates
 */
class PaymentService
{
    private static ?string $apiId = null;
    private static ?string $apiKey = null;
    private static string $apiBaseUrl = 'https://payment.hdevtech.cloud/api_pay/api';
    
    // Payment status constants
    const STATUS_PENDING = 'pending';
    const STATUS_INITIATED = 'initiated';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';
    const STATUS_CANCELLED = 'cancelled';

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
            return 2500.00;
        }
    }

    /**
     * Initiate payment via HdevPayment API
     * API URL format: https://payment.hdevtech.cloud/api_pay/api/{api_id}/{api_key}
     */
    public static function initiatePayment(int $paymentId, string $customerPhone, float $amount, string $voucherId): ?array
    {
        if (empty(self::$apiId) || empty(self::$apiKey)) {
            error_log("PAYMENT ERROR: HdevPayment API credentials not configured");
            return ['success' => false, 'message' => 'Payment API not configured'];
        }

        try {
            // Format phone number for Rwanda (250XXXXXXXXX)
            $formattedPhone = self::formatPhoneNumber($customerPhone);
            
            // Build HdevPayment API URL
            $apiUrl = sprintf(
                '%s/%s/%s',
                self::$apiBaseUrl,
                self::$apiId,
                self::$apiKey
            );

            // Prepare payment data for HdevPayment API
            // Based on the official Python SDK format
            $txRef = 'SWAP-' . $paymentId . '-' . time();
            $paymentData = [
                'ref' => 'pay',                    // Required: action type
                'tel' => $formattedPhone,          // Phone number to charge
                'tx_ref' => $txRef,                // Transaction reference
                'amount' => (int) $amount,         // Amount in RWF
                'link' => self::getCallbackUrl(),  // Callback URL
            ];

            error_log("HDEV PAYMENT REQUEST: URL=$apiUrl, Data=" . json_encode($paymentData));

            // Make API request to HdevPayment (form-encoded, not JSON)
            $ch = curl_init($apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($paymentData)); // Form-encoded
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/x-www-form-urlencoded',
                'Accept: application/json',
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 60);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            $curlInfo = curl_getinfo($ch);
            curl_close($ch);

            // Log full response for debugging
            error_log("HDEV PAYMENT RESPONSE: HTTP $httpCode");
            error_log("HDEV PAYMENT RESPONSE BODY: " . $response);
            
            if ($curlError) {
                error_log("PAYMENT CURL ERROR: " . $curlError);
                return [
                    'success' => false, 
                    'message' => 'Connection error: ' . $curlError
                ];
            }

            $responseData = json_decode($response, true);
            
            // Check for success based on HdevPayment response
            // Success response typically contains transaction details
            $isSuccess = false;
            $hdevPaymentId = $txRef; // Use our tx_ref as the identifier
            $message = 'Payment request sent';
            
            // HdevPayment returns various formats - check for success indicators
            if ($httpCode >= 200 && $httpCode < 300) {
                // Check if response indicates success (not an error message)
                $responseStr = is_string($response) ? strtolower($response) : '';
                $hasError = strpos($responseStr, 'invalid') !== false 
                         || strpos($responseStr, 'error') !== false
                         || strpos($responseStr, 'failed') !== false;
                
                if (!$hasError) {
                    $isSuccess = true;
                    $message = 'Payment request sent to customer phone. Please enter your Mobile Money PIN.';
                    
                    // Extract transaction ID if available
                    if (is_array($responseData)) {
                        $hdevPaymentId = $responseData['tx_ref'] 
                            ?? $responseData['transaction_id'] 
                            ?? $responseData['id'] 
                            ?? $txRef;
                    }
                } else {
                    $message = is_string($response) ? $response : 'Payment service error';
                }
            } else {
                $message = is_array($responseData) 
                    ? ($responseData['message'] ?? $responseData['error'] ?? 'API error')
                    : (is_string($response) ? $response : 'API returned error code: ' . $httpCode);
            }

            // Update payment record
            Payment::update($paymentId, [
                'payment_status' => $isSuccess ? 'initiated' : 'failed',
                'hdev_payment_id' => $hdevPaymentId,
                'initiated_at' => date('Y-m-d H:i:s'),
                'provider_response' => json_encode([
                    'http_code' => $httpCode,
                    'response' => $responseData ?? $response,
                    'request' => $paymentData,
                    'url' => $apiUrl,
                    'tx_ref' => $txRef,
                ]),
            ]);

            return [
                'success' => $isSuccess,
                'payment_id' => $paymentId,
                'hdev_payment_id' => $hdevPaymentId,
                'message' => $message,
            ];

        } catch (\Exception $e) {
            error_log("PAYMENT ERROR: " . $e->getMessage());
            Payment::update($paymentId, [
                'payment_status' => 'failed',
                'provider_response' => json_encode(['error' => $e->getMessage()]),
            ]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Get callback URL for payment webhook
     */
    private static function getCallbackUrl(): string
    {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $baseUrl = rtrim(\App\Config::BASE_URL, '/');
        
        return $protocol . '://' . $host . $baseUrl . '/payments/webhook';
    }

    /**
     * Process cash payment (mark as completed immediately)
     */
    public static function processCashPayment(int $paymentId, int $staffId): bool
    {
        try {
            Payment::update($paymentId, [
                'payment_status' => 'completed',
                'completed_at' => date('Y-m-d H:i:s'),
                'provider_response' => json_encode([
                    'method' => 'cash',
                    'processed_by' => $staffId,
                    'processed_at' => date('Y-m-d H:i:s'),
                ]),
            ]);
            return true;
        } catch (\Exception $e) {
            error_log("CASH PAYMENT ERROR: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create payment record for voucher
     */
    public static function createPaymentForVoucher(array $voucher, int $staffId): int
    {
        $amount = self::getAmountByCapacity((float) ($voucher['capacity_kg'] ?? 6));
        
        return Payment::create([
            'swap_voucher_id' => $voucher['id'],
            'user_id' => $voucher['user_id'],
            'cylinder_type_id' => $voucher['cylinder_type_id'],
            'amount' => $amount,
            'payment_status' => 'pending',
            'customer_phone' => $voucher['customer_phone'] ?? '',
            'created_by_user_id' => $staffId,
            'notes' => 'Service charge for cylinder swap',
        ]);
    }

    /**
     * Format phone number for HdevPayment API
     */
    private static function formatPhoneNumber(string $phone): string
    {
        // Remove any spaces, dashes, parentheses
        $phone = preg_replace('/[\s\-\(\)]+/', '', $phone);
        
        // Remove leading + if present
        if (strpos($phone, '+') === 0) {
            $phone = substr($phone, 1);
        }
        
        // If starts with 0, replace with 250
        if (strpos($phone, '0') === 0) {
            $phone = '250' . substr($phone, 1);
        }
        
        // If doesn't start with 250, add it
        if (strpos($phone, '250') !== 0) {
            $phone = '250' . $phone;
        }
        
        return $phone;
    }

    /**
     * Verify payment status from HdevPayment API and update database
     * Uses the get_pay format from the Python SDK
     */
    public static function verifyPayment(string $hdevPaymentId, int $paymentId = null): ?array
    {
        if (empty(self::$apiId) || empty(self::$apiKey)) {
            error_log("PAYMENT VERIFY: API credentials not configured");
            return null;
        }

        try {
            // Build verification URL for HdevPayment API
            $verifyUrl = sprintf(
                '%s/%s/%s',
                self::$apiBaseUrl,
                self::$apiId,
                self::$apiKey
            );

            // Use the 'read' ref to check payment status (from Python SDK)
            $postData = [
                'ref' => 'read',
                'tx_ref' => $hdevPaymentId,
            ];

            $ch = curl_init($verifyUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/x-www-form-urlencoded',
                'Accept: application/json',
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($curlError) {
                error_log("PAYMENT VERIFY CURL ERROR: " . $curlError);
                return null;
            }

            error_log("PAYMENT VERIFY RESPONSE: HTTP $httpCode - " . $response);

            if ($httpCode === 200 && $response) {
                $data = json_decode($response, true);
                
                // If payment ID provided, auto-update database based on response
                if ($paymentId && $data) {
                    self::updatePaymentFromApiResponse($paymentId, $data);
                }
                
                return $data;
            }

            return null;

        } catch (\Exception $e) {
            error_log("PAYMENT VERIFY ERROR: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Update payment record based on API response
     */
    private static function updatePaymentFromApiResponse(int $paymentId, array $apiResponse): bool
    {
        try {
            $status = strtolower($apiResponse['status'] ?? $apiResponse['payment_status'] ?? '');
            $hdevPaymentId = $apiResponse['payment_id'] ?? $apiResponse['transaction_id'] ?? null;
            
            $updateData = [
                'provider_response' => json_encode($apiResponse),
            ];
            
            if ($hdevPaymentId) {
                $updateData['hdev_payment_id'] = $hdevPaymentId;
            }

            // Map API status to our status
            if (in_array($status, ['completed', 'success', 'successful', 'paid', 'approved'])) {
                $updateData['payment_status'] = self::STATUS_COMPLETED;
                $updateData['completed_at'] = date('Y-m-d H:i:s');
                error_log("PAYMENT AUTO-UPDATE: Payment $paymentId marked as COMPLETED");
            } elseif (in_array($status, ['failed', 'rejected', 'declined', 'error'])) {
                $updateData['payment_status'] = self::STATUS_FAILED;
                error_log("PAYMENT AUTO-UPDATE: Payment $paymentId marked as FAILED");
            } elseif (in_array($status, ['cancelled', 'canceled', 'expired'])) {
                $updateData['payment_status'] = self::STATUS_CANCELLED;
                error_log("PAYMENT AUTO-UPDATE: Payment $paymentId marked as CANCELLED");
            } elseif (in_array($status, ['pending', 'processing', 'initiated'])) {
                $updateData['payment_status'] = self::STATUS_INITIATED;
            }

            return Payment::update($paymentId, $updateData);
            
        } catch (\Exception $e) {
            error_log("PAYMENT UPDATE ERROR: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Check and update status for all pending/initiated payments
     * Call this periodically (e.g., via cron job or AJAX polling)
     */
    public static function checkPendingPayments(): array
    {
        $results = [];
        
        try {
            $pdo = \App\Core\Database::connection();
            $stmt = $pdo->query("
                SELECT id, hdev_payment_id 
                FROM payments 
                WHERE payment_status IN ('pending', 'initiated') 
                AND hdev_payment_id IS NOT NULL
                AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ");
            
            $pendingPayments = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            foreach ($pendingPayments as $payment) {
                $result = self::verifyPayment($payment['hdev_payment_id'], $payment['id']);
                $results[$payment['id']] = $result ? 'checked' : 'error';
            }
            
        } catch (\Exception $e) {
            error_log("CHECK PENDING PAYMENTS ERROR: " . $e->getMessage());
        }
        
        return $results;
    }

    /**
     * Handle payment callback/webhook from HdevPayment API
     * This is called automatically when payment status changes
     */
    public static function handleCallback(array $callbackData): bool
    {
        try {
            error_log("PAYMENT WEBHOOK RECEIVED: " . json_encode($callbackData));
            
            // Try to find payment by various possible fields
            $paymentId = $callbackData['payment_id'] ?? $callbackData['reference'] ?? null;
            $hdevPaymentId = $callbackData['hdev_payment_id'] ?? $callbackData['transaction_id'] ?? $callbackData['id'] ?? null;
            $status = $callbackData['status'] ?? $callbackData['payment_status'] ?? null;
            $amount = $callbackData['amount'] ?? null;

            // If payment_id looks like our reference format (SWAP-xxxxxxxx), extract voucher reference
            if ($paymentId && strpos($paymentId, 'SWAP-') === 0) {
                // Find payment by voucher reference
                $pdo = \App\Core\Database::connection();
                $voucherRef = substr($paymentId, 5); // Remove 'SWAP-' prefix
                $stmt = $pdo->prepare("
                    SELECT p.id FROM payments p 
                    JOIN swap_vouchers sv ON p.swap_voucher_id = sv.id 
                    WHERE sv.id LIKE :ref
                    ORDER BY p.created_at DESC LIMIT 1
                ");
                $stmt->execute(['ref' => $voucherRef . '%']);
                $result = $stmt->fetch(\PDO::FETCH_ASSOC);
                if ($result) {
                    $paymentId = $result['id'];
                }
            }

            // Try to find by hdev_payment_id if payment_id not found
            if (!$paymentId && $hdevPaymentId) {
                $pdo = \App\Core\Database::connection();
                $stmt = $pdo->prepare("SELECT id FROM payments WHERE hdev_payment_id = :hdev_id LIMIT 1");
                $stmt->execute(['hdev_id' => $hdevPaymentId]);
                $result = $stmt->fetch(\PDO::FETCH_ASSOC);
                if ($result) {
                    $paymentId = $result['id'];
                }
            }

            if (!$paymentId) {
                error_log("PAYMENT WEBHOOK ERROR: Could not identify payment from callback data");
                return false;
            }

            $payment = Payment::findById((int)$paymentId);
            if (!$payment) {
                error_log("PAYMENT WEBHOOK ERROR: Payment not found with ID: $paymentId");
                return false;
            }

            // Update payment using the API response
            return self::updatePaymentFromApiResponse((int)$paymentId, $callbackData);

        } catch (\Exception $e) {
            error_log("PAYMENT CALLBACK ERROR: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get payment status (for AJAX polling from frontend)
     */
    public static function getPaymentStatus(int $paymentId): ?array
    {
        $payment = Payment::findById($paymentId);
        if (!$payment) {
            return null;
        }

        // If payment is still pending/initiated and has hdev_payment_id, verify with API
        if (in_array($payment['payment_status'], ['pending', 'initiated']) && !empty($payment['hdev_payment_id'])) {
            self::verifyPayment($payment['hdev_payment_id'], $paymentId);
            // Reload payment after verification
            $payment = Payment::findById($paymentId);
        }

        return [
            'id' => $payment['id'],
            'status' => $payment['payment_status'],
            'amount' => $payment['amount'],
            'completed_at' => $payment['completed_at'],
            'is_completed' => $payment['payment_status'] === self::STATUS_COMPLETED,
        ];
    }
}
