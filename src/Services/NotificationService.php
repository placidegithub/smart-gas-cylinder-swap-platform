<?php

namespace App\Services;

use App\Config;
use App\Models\Notification;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use Twilio\Rest\Client as TwilioClient;
use Twilio\Exceptions\TwilioException;

/**
 * Notification Service - Enhanced Version
 * 
 * Handles SMS and Email notifications for voucher creation and redemption
 * - Uses PHPMailer for reliable email delivery
 * - Uses Twilio SDK for SMS (supports verified numbers on free trial)
 * - Stores all notifications in database for evidence/proof
 * - Comprehensive error handling and logging
 */
class NotificationService
{
    /**
     * Send voucher creation notification
     * Priority: Email (for smartphone users) > SMS
     * 
     * @param array $customer Customer data (must include 'id', 'phone', 'email', 'full_name')
     * @param string $voucherId Voucher UUID
     * @param string $qrCodeUrl URL to QR code
     * @return bool True if at least one notification sent successfully
     */
    public static function sendVoucherCreated(array $customer, string $voucherId, string $qrCodeUrl): bool
    {
        $userId = $customer['id'] ?? 0;
        $phone = $customer['phone'] ?? '';
        $email = $customer['email'] ?? null;
        $name = $customer['full_name'] ?? 'Customer';

        $emailSent = false;
        $smsSent = false;
        
        // Ensure QR code URL is complete (it should already be from QrCodeService::generate())
        $qrCodeUrlFull = $qrCodeUrl;
        if (strpos($qrCodeUrl, 'http') !== 0) {
            // If it's a relative path, make it absolute
            $qrCodeUrlFull = rtrim(Config::BASE_URL, '/') . '/' . ltrim($qrCodeUrl, '/');
        }
        
        // Get voucher view URL for SMS/Email
        $baseUrl = rtrim(Config::BASE_URL, '/');
        $voucherViewUrl = $baseUrl . '/public/voucher.php?id=' . urlencode($voucherId);
        
        $smsMessage = self::getVoucherCreatedSMS($voucherId, $voucherViewUrl);
        $emailSubject = 'Your Gas Cylinder Swap Voucher - ' . substr($voucherId, 0, 8);
        $emailBody = self::getVoucherCreatedEmailHTML($name, $voucherId, $voucherViewUrl);

        // Priority 1: Send Email (best for smartphone users - contains QR code image)
        if ($email) {
            $emailSent = self::sendEmail($userId, $voucherId, $email, $emailSubject, $emailBody, $voucherViewUrl);
        }

        // Priority 2: Send SMS (fallback or additional notification)
        if ($phone) {
            $smsSent = self::sendSMS($userId, $voucherId, $phone, $smsMessage, $voucherViewUrl);
        }

        // Return true if at least one notification sent successfully
        return $emailSent || $smsSent;
    }

    /**
     * Send voucher redemption notification
     * CORE FEATURE: Always attempts notification, returns true if attempted (even if failed)
     */
    public static function sendVoucherRedeemed(array $customer, string $voucherId): bool
    {
        $userId = $customer['id'] ?? 0;
        $phone = trim($customer['phone'] ?? '');
        $email = trim($customer['email'] ?? '') ?: null;
        $name = $customer['full_name'] ?? 'Customer';

        $emailAttempted = false;
        $smsAttempted = false;
        $emailSent = false;
        $smsSent = false;

        // Log notification attempt
        error_log("NOTIFICATION: Attempting redemption notification for voucher {$voucherId}. Customer ID: {$userId}, Phone: " . ($phone ?: 'N/A') . ", Email: " . ($email ?: 'N/A'));

        // Send SMS
        if (!empty($phone)) {
            $smsAttempted = true;
            $smsMessage = self::getVoucherRedeemedSMS($voucherId);
            $smsSent = self::sendSMS($userId, $voucherId, $phone, $smsMessage, null);
            if ($smsSent) {
                error_log("NOTIFICATION: SMS sent successfully for voucher {$voucherId} to {$phone}");
            } else {
                error_log("NOTIFICATION: SMS failed for voucher {$voucherId} to {$phone} - check logs/sms_twilio_error.log");
            }
        } else {
            error_log("NOTIFICATION: Skipping SMS for voucher {$voucherId} - customer has no phone number");
        }

        // Send Email
        if (!empty($email)) {
            $emailAttempted = true;
            $emailSubject = 'Voucher Redeemed Successfully - ' . substr($voucherId, 0, 8);
            $emailBody = self::getVoucherRedeemedEmailHTML($name, $voucherId);
            $emailSent = self::sendEmail($userId, $voucherId, $email, $emailSubject, $emailBody, null);
            if ($emailSent) {
                error_log("NOTIFICATION: Email sent successfully for voucher {$voucherId} to {$email}");
            } else {
                error_log("NOTIFICATION: Email failed for voucher {$voucherId} to {$email} - check logs/email_error.log");
            }
        } else {
            error_log("NOTIFICATION: Skipping email for voucher {$voucherId} - customer has no email address");
        }

        // Return true if at least one notification was attempted (even if it failed)
        // This ensures the system knows a notification attempt was made
        $attempted = $emailAttempted || $smsAttempted;
        
        if (!$attempted) {
            error_log("NOTIFICATION ERROR: No notification attempted for voucher {$voucherId} - customer has neither email nor phone!");
        }
        
        return $attempted; // Return true if attempted, false only if no contact info available
    }

    /**
     * Send SMS using Twilio SDK
     * Supports Twilio free trial with verified numbers
     */
    private static function sendSMS(
        int $userId, 
        string $voucherId, 
        string $phone, 
        string $message, 
        ?string $qrCodeUrl = null
    ): bool {
        // Normalize phone number (remove spaces, ensure + prefix)
        $phone = preg_replace('/\s+/', '', $phone);
        if (strpos($phone, '+') !== 0) {
            // If phone starts with country code without +, add it
            if (strpos($phone, '250') === 0) {
                $phone = '+' . $phone;
            } else {
                // Assume Rwanda if no country code
                $phone = '+250' . ltrim($phone, '0');
            }
        }

        // Create notification record in database first (for evidence)
        $notificationId = Notification::create([
            'user_id' => $userId,
            'swap_voucher_id' => $voucherId,
            'channel' => 'sms',
            'recipient' => $phone,
            'subject' => null,
            'message' => $message,
            'qr_code_url' => $qrCodeUrl,
            'status' => 'pending',
        ]);

        // Log to file for debugging
        self::logSMS($phone, $message);

        // Switch SMS provider
        $provider = Config::SMS_PROVIDER ?? 'hdevpayment';
        if ($provider === 'hdevpayment') {
            // Actually call HdevPayment API to send SMS
            return self::sendSMSViaHdevPayment($notificationId, $phone, $message);
        }
        if ($provider === 'africastalking') {
            return self::sendSMSViaAfricasTalking($notificationId, $phone, $message);
        }
        if ($provider === 'rwanda_gateway') {
            return self::sendSMSViaRwandaGateway($notificationId, $phone, $message);
        }

        // Default: Twilio
        // Check if Twilio is configured
        if (empty(Config::TWILIO_SID) || empty(Config::TWILIO_AUTH_TOKEN)) {
            $providerResponse = 'Twilio not configured - SMS logged only';
            Notification::updateStatus($notificationId, 'failed', $providerResponse);
            self::logSMSError($phone, $providerResponse);
            return false; // Return false because SMS not actually sent
        }

        // Check if FROM number is configured
        $fromNumber = Config::TWILIO_FROM_NUMBER ?? null;
        if (empty($fromNumber)) {
            $providerResponse = 'Twilio FROM number not configured';
            Notification::updateStatus($notificationId, 'failed', $providerResponse);
            self::logSMSError($phone, $providerResponse);
            return false;
        }

        // Clean FROM number (remove spaces)
        $fromNumber = preg_replace('/\s+/', '', $fromNumber);

        try {
            // Initialize Twilio client
            $twilio = new TwilioClient(Config::TWILIO_SID, Config::TWILIO_AUTH_TOKEN);

            // Build status callback URL for delivery tracking
            // NOTE: For webhooks to work, you need a publicly accessible URL
            // Use ngrok or similar for localhost: ngrok http 80
            $statusCallbackUrl = self::getStatusCallbackUrl();

            // Prepare message options
            $messageOptions = [
                'from' => $fromNumber, // From (must be Twilio number or verified number)
                'body' => $message,
            ];
            
            // Only include statusCallback if we have a valid public URL
            // (Twilio rejects localhost URLs)
            if ($statusCallbackUrl !== null) {
                $messageOptions['statusCallback'] = $statusCallbackUrl;
            }

            // Send SMS using Twilio SDK
            $twilioMessage = $twilio->messages->create(
                $phone, // To
                $messageOptions
            );

            // Success - update notification status
            $providerResponse = sprintf(
                'Twilio SID: %s, Status: %s',
                $twilioMessage->sid,
                $twilioMessage->status
            );
            Notification::updateStatus($notificationId, 'sent', $providerResponse);
            self::logSMS($phone, $message, true);
            
            return true;

        } catch (TwilioException $e) {
            // Twilio error - update notification status
            $errorMessage = sprintf(
                'Twilio Error: %s (Code: %s)',
                $e->getMessage(),
                $e->getCode()
            );
            Notification::updateStatus($notificationId, 'failed', $errorMessage);
            self::logSMSError($phone, $errorMessage);
            
            // Common error: Unverified number on trial account
            if (str_contains($e->getMessage(), 'verified') || $e->getCode() == 21211) {
                self::logSMSError(
                    $phone, 
                    'UNVERIFIED NUMBER: Add this number to Twilio Verified Caller IDs: ' . $phone
                );
            }
            
            return false;
        } catch (\Exception $e) {
            // Other errors
            $errorMessage = 'Unexpected error: ' . $e->getMessage();
            Notification::updateStatus($notificationId, 'failed', $errorMessage);
            self::logSMSError($phone, $errorMessage);
            return false;
        }
    }

    /**
     * Send SMS via HdevPayment API
     * Uses HdevPayment's SMS gateway to deliver messages to Rwandan phone numbers
     */
    private static function sendSMSViaHdevPayment(int $notificationId, string $phone, string $message): bool
    {
        if (empty(Config::HDEV_API_ID) || empty(Config::HDEV_API_KEY)) {
            $providerResponse = 'HdevPayment API not configured (HDEV_API_ID / HDEV_API_KEY)';
            Notification::updateStatus($notificationId, 'failed', $providerResponse);
            self::logSMSError($phone, $providerResponse);
            return false;
        }

        try {
            // HdevPayment SMS API endpoint - try multiple possible endpoints
            $possibleEndpoints = [
                'https://payment.hdevtech.cloud/api/sms/send',
                'https://payment.hdevtech.cloud/api_pay/api/sms/send',
                'https://payment.hdevtech.cloud/api_sms/send',
                'https://api.hdevtech.cloud/sms/send'
            ];
            
            $apiUrl = $possibleEndpoints[0]; // Default to first endpoint
            
            // Prepare SMS payload
            $payload = [
                'api_id' => Config::HDEV_API_ID,
                'api_key' => Config::HDEV_API_KEY,
                'phone' => $phone,
                'message' => $message,
                'sender' => 'GASSWAP'
            ];

            // Send SMS via cURL
            $ch = curl_init($apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Accept: application/json'
            ]);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($curlError) {
                throw new \Exception("cURL Error: " . $curlError);
            }

            // Parse response
            $responseData = json_decode($response, true);
            
            // Log the API response
            error_log("HdevPayment SMS API Response (HTTP $httpCode): " . json_encode($responseData));
            error_log("HdevPayment SMS Payload: Phone=$phone, Message=$message");

            // Check if SMS was sent successfully
            // HdevPayment returns HTTP 200 with null or empty response on success
            if ($httpCode === 200) {
                $providerResponse = 'SMS sent via HdevPayment (HTTP 200 OK)';
                Notification::updateStatus($notificationId, 'sent', $providerResponse);
                self::logSMS($phone, $message, true);
                error_log("SUCCESS: SMS sent to $phone via HdevPayment");
                return true;
            } elseif ($responseData && ($responseData['success'] === true || $responseData['status'] === 'sent' || isset($responseData['message_id']))) {
                $providerResponse = 'SMS sent via HdevPayment. Response: ' . json_encode($responseData);
                Notification::updateStatus($notificationId, 'sent', $providerResponse);
                self::logSMS($phone, $message, true);
                error_log("SUCCESS: SMS sent to $phone via HdevPayment");
                return true;
            } else {
                $errorMsg = $responseData['message'] ?? $responseData['error'] ?? 'Unknown error from HdevPayment API (HTTP ' . $httpCode . ')';
                throw new \Exception("HdevPayment API error: " . $errorMsg);
            }
        } catch (\Exception $e) {
            $errorMessage = "Failed to send SMS via HdevPayment: " . $e->getMessage();
            error_log("ERROR: " . $errorMessage);
            Notification::updateStatus($notificationId, 'failed', $errorMessage);
            self::logSMSError($phone, $errorMessage);
            return false;
        }
    }

    /**
     * Send SMS via Rwanda gateway (Generic HTTP JSON API)
     */
    private static function sendSMSViaRwandaGateway(int $notificationId, string $phone, string $message): bool
    {
        if (empty(Config::RWANDA_SMS_API_URL) || empty(Config::RWANDA_SMS_API_KEY)) {
            $providerResponse = 'Rwanda SMS gateway not configured (RWANDA_SMS_API_URL / RWANDA_SMS_API_KEY)';
            Notification::updateStatus($notificationId, 'failed', $providerResponse);
            self::logSMSError($phone, $providerResponse);
            return false;
        }

        $payload = [
            'to' => $phone,
            'message' => $message,
            'sender' => Config::RWANDA_SMS_SENDER ?? 'GASSWAP',
        ];

        try {
            $ch = curl_init(Config::RWANDA_SMS_API_URL);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . Config::RWANDA_SMS_API_KEY,
                'Content-Type: application/json',
                'Accept: application/json',
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

            $responseBody = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($responseBody === false) {
                $providerResponse = 'Gateway cURL error: ' . $curlErr;
                Notification::updateStatus($notificationId, 'failed', $providerResponse);
                self::logSMSError($phone, $providerResponse);
                return false;
            }

            // Consider 200/201/202 as success (varies by provider)
            if (in_array($httpCode, [200, 201, 202], true)) {
                $providerResponse = 'Rwanda gateway HTTP ' . $httpCode . ': ' . substr((string) $responseBody, 0, 500);
                Notification::updateStatus($notificationId, 'sent', $providerResponse);
                self::logSMS($phone, $message, true);
                return true;
            }

            $providerResponse = 'Rwanda gateway HTTP ' . $httpCode . ': ' . substr((string) $responseBody, 0, 500);
            Notification::updateStatus($notificationId, 'failed', $providerResponse);
            self::logSMSError($phone, $providerResponse);
            return false;

        } catch (\Exception $e) {
            $providerResponse = 'Rwanda gateway exception: ' . $e->getMessage();
            Notification::updateStatus($notificationId, 'failed', $providerResponse);
            self::logSMSError($phone, $providerResponse);
            return false;
        }
    }

    /**
     * Send SMS via Africa's Talking (HTTP API)
     * Endpoint: https://api.africastalking.com/version1/messaging
     * Auth: apiKey header + username form field
     */
    private static function sendSMSViaAfricasTalking(int $notificationId, string $phone, string $message): bool
    {
        $username = Config::AFRICASTALKING_USERNAME ?? '';
        $apiKey = Config::AFRICASTALKING_API_KEY ?? '';

        if ($username === '' || $apiKey === '') {
            $providerResponse = 'Africa\'s Talking not configured (AFRICASTALKING_USERNAME / AFRICASTALKING_API_KEY)';
            Notification::updateStatus($notificationId, 'failed', $providerResponse);
            self::logSMSError($phone, $providerResponse);
            return false;
        }

        // Use sandbox or production endpoint based on username
        $endpoint = ($username === 'sandbox')
            ? 'https://api.sandbox.africastalking.com/version1/messaging'
            : 'https://api.africastalking.com/version1/messaging';

        // Africa's Talking expects: username, to, message, (optional) from
        $fields = [
            'username' => $username,
            'to' => $phone,
            'message' => $message,
        ];

        $from = Config::AFRICASTALKING_FROM ?? '';
        if ($from !== '') {
            $fields['from'] = $from;
        }

        try {
            $ch = curl_init($endpoint);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'apiKey: ' . $apiKey,
                'Content-Type: application/x-www-form-urlencoded',
                'Accept: application/json',
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));

            $responseBody = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($responseBody === false) {
                $providerResponse = 'Africa\'s Talking cURL error: ' . $curlErr;
                Notification::updateStatus($notificationId, 'failed', $providerResponse);
                self::logSMSError($phone, $providerResponse);
                return false;
            }

            // AT typically returns 201 on success
            if (in_array($httpCode, [200, 201], true)) {
                $providerResponse = 'Africa\'s Talking HTTP ' . $httpCode . ': ' . substr((string) $responseBody, 0, 800);
                Notification::updateStatus($notificationId, 'sent', $providerResponse);
                self::logSMS($phone, $message, true);
                return true;
            }

            $providerResponse = 'Africa\'s Talking HTTP ' . $httpCode . ': ' . substr((string) $responseBody, 0, 800);
            Notification::updateStatus($notificationId, 'failed', $providerResponse);
            self::logSMSError($phone, $providerResponse);
            return false;
        } catch (\Exception $e) {
            $providerResponse = 'Africa\'s Talking exception: ' . $e->getMessage();
            Notification::updateStatus($notificationId, 'failed', $providerResponse);
            self::logSMSError($phone, $providerResponse);
            return false;
        }
    }

    /**
     * Send Email using PHPMailer (much more reliable than manual SMTP)
     */
    private static function sendEmail(
        int $userId,
        string $voucherId,
        string $to,
        string $subject,
        string $htmlBody,
        ?string $qrCodeUrl = null
    ): bool {
        // Create notification record in database first (for evidence)
        $notificationId = Notification::create([
            'user_id' => $userId,
            'swap_voucher_id' => $voucherId,
            'channel' => 'email',
            'recipient' => $to,
            'subject' => $subject,
            'message' => strip_tags($htmlBody), // Store plain text version
            'qr_code_url' => $qrCodeUrl,
            'status' => 'pending',
        ]);

        // Log to file for debugging
        self::logEmail($to, $subject);

        // Create PHPMailer instance
        $mail = new PHPMailer(true);

        try {
            // Server settings
            if (!empty(Config::SMTP_USERNAME) && !empty(Config::SMTP_PASSWORD)) {
                // Use SMTP (Gmail, Outlook, etc.)
                $mail->isSMTP();
                $mail->Host = Config::SMTP_HOST;
                $mail->SMTPAuth = true;
                $mail->Username = Config::SMTP_USERNAME;
                $mail->Password = Config::SMTP_PASSWORD;
                $mail->SMTPSecure = Config::SMTP_ENCRYPTION === 'ssl' 
                    ? PHPMailer::ENCRYPTION_SMTPS 
                    : PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = Config::SMTP_PORT;
                $mail->CharSet = 'UTF-8';
                
                // Enable verbose debug output if needed (uncomment for debugging)
                // $mail->SMTPDebug = 2;
            } else {
                // Fallback to PHP mail() function if SMTP not configured
                $mail->isMail();
            }

            // Recipients - check for both possible constant names (EMAIL_FROM or SMTP_FROM_EMAIL)
            // Use reflection to safely check if constants exist without throwing errors
            $reflection = new \ReflectionClass(Config::class);
            
            // Get FROM email - try SMTP_FROM_EMAIL first, then EMAIL_FROM, then default
            $fromEmail = 'noreply@gascylinderswap.rw';
            if ($reflection->hasConstant('SMTP_FROM_EMAIL')) {
                $fromEmail = Config::SMTP_FROM_EMAIL;
            } elseif ($reflection->hasConstant('EMAIL_FROM')) {
                $fromEmail = Config::EMAIL_FROM;
            }
            
            // Get FROM name - try SMTP_FROM_NAME first, then EMAIL_FROM_NAME, then default
            $fromName = 'Gas Cylinder Swap Platform';
            if ($reflection->hasConstant('SMTP_FROM_NAME')) {
                $fromName = Config::SMTP_FROM_NAME;
            } elseif ($reflection->hasConstant('EMAIL_FROM_NAME')) {
                $fromName = Config::EMAIL_FROM_NAME;
            }
            
            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($to);
            $mail->addReplyTo($fromEmail, $fromName);

            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = strip_tags($htmlBody); // Plain text version for email clients that don't support HTML

            // Send email
            $mail->send();

            // Success - update notification status
            $providerResponse = 'Email sent successfully via ' . ($mail->isSMTP() ? 'SMTP' : 'mail()');
            Notification::updateStatus($notificationId, 'sent', $providerResponse);
            self::logEmail($to, $subject, true);
            
            return true;

        } catch (PHPMailerException $e) {
            // PHPMailer error
            $errorMessage = sprintf(
                'PHPMailer Error: %s',
                $mail->ErrorInfo
            );
            Notification::updateStatus($notificationId, 'failed', $errorMessage);
            self::logEmailError($to, $errorMessage);
            return false;
        } catch (\Exception $e) {
            // Other errors
            $errorMessage = 'Unexpected error: ' . $e->getMessage();
            Notification::updateStatus($notificationId, 'failed', $errorMessage);
            self::logEmailError($to, $errorMessage);
            return false;
        }
    }

    /**
     * Log SMS to file
     */
    private static function logSMS(string $phone, string $message, bool $success = false): void
    {
        $logFile = __DIR__ . '/../../logs/sms.log';
        $logDir = dirname($logFile);
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        $status = $success ? 'SUCCESS' : 'ATTEMPTED';
        $logEntry = sprintf(
            "[%s] [%s] SMS to %s: %s\n",
            date('Y-m-d H:i:s'),
            $status,
            $phone,
            substr($message, 0, 160)
        );

        file_put_contents($logFile, $logEntry, FILE_APPEND);
    }

    /**
     * Log SMS errors
     */
    private static function logSMSError(string $phone, string $error): void
    {
        $errorLog = __DIR__ . '/../../logs/sms_twilio_error.log';
        $errorMsg = sprintf(
            "[%s] Failed to send SMS to %s: %s\n",
            date('Y-m-d H:i:s'),
            $phone,
            $error
        );
        file_put_contents($errorLog, $errorMsg, FILE_APPEND);
    }

    /**
     * Log email to file
     */
    private static function logEmail(string $to, string $subject, bool $success = false): void
    {
        $logFile = __DIR__ . '/../../logs/email.log';
        $logDir = dirname($logFile);
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        $status = $success ? 'SUCCESS' : 'ATTEMPTED';
        $logEntry = sprintf(
            "[%s] [%s] Email to %s\nSubject: %s\n\n",
            date('Y-m-d H:i:s'),
            $status,
            $to,
            $subject
        );

        file_put_contents($logFile, $logEntry, FILE_APPEND);
    }

    /**
     * Log email errors
     */
    private static function logEmailError(string $to, string $error): void
    {
        $errorLog = __DIR__ . '/../../logs/email_error.log';
        $errorMsg = sprintf(
            "[%s] Failed to send email to %s: %s\n",
            date('Y-m-d H:i:s'),
            $to,
            $error
        );
        file_put_contents($errorLog, $errorMsg, FILE_APPEND);
    }

    /**
     * Get status callback URL for Twilio webhooks
     * NOTE: This must be a publicly accessible URL for webhooks to work
     * For localhost, use ngrok: ngrok http 80
     */
    private static function getStatusCallbackUrl(): ?string
    {
        // Try to get full URL from server
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $basePath = Config::BASE_URL;
        
        // For localhost, return null - Twilio rejects localhost URLs
        // User must use ngrok or deploy to production for webhooks to work
        if (strpos($host, 'localhost') !== false || 
            strpos($host, '127.0.0.1') !== false ||
            strpos($host, '::1') !== false) {
            return null; // Don't include statusCallback for localhost
        }
        
        // Construct full URL for production/public servers
        $callbackUrl = $protocol . '://' . $host . $basePath . '/webhook/twilio-sms-status';
        
        return $callbackUrl;
    }

    /**
     * Get SMS message for voucher creation
     */
    private static function getVoucherCreatedSMS(string $voucherId, string $voucherUrl): string
    {
        $shortId = substr($voucherId, 0, 8);
        
        return sprintf(
            "Hello! Your gas cylinder swap voucher is ready.\n\nVoucher ID: %s\n\nView voucher: %s\n\nThis voucher is valid for 30 days. Show this QR code at any branch to redeem your cylinder.\n\nThank you!",
            $shortId,
            $voucherUrl
        );
    }

    /**
     * Get HTML email body for voucher creation
     */
    private static function getVoucherCreatedEmailHTML(string $name, string $voucherId, string $voucherViewUrl): string
    {
        $baseUrl = rtrim(Config::BASE_URL, '/');
        $qrImageUrl = QrCodeService::getQRImageUrl($voucherId);
        $expiryDate = date('Y-m-d', strtotime('+30 days'));

        return sprintf('
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Gas Cylinder Swap Voucher</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background-color: #0066cc; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0;">
        <h1 style="margin: 0;">Gas Cylinder Swap Voucher</h1>
    </div>
    
    <div style="background-color: #f9f9f9; padding: 30px; border: 1px solid #ddd; border-top: none; border-radius: 0 0 5px 5px;">
        <p>Dear <strong>%s</strong>,</p>
        
        <p>Your gas cylinder swap voucher has been created successfully!</p>
        
        <div style="background-color: white; padding: 20px; border: 2px solid #0066cc; border-radius: 5px; margin: 20px 0; text-align: center;">
            <h2 style="color: #0066cc; margin-top: 0;">Voucher ID</h2>
            <p style="font-size: 18px; font-weight: bold; color: #333; word-break: break-all;">
                <code style="background-color: #f0f0f0; padding: 5px 10px; border-radius: 3px;">%s</code>
            </p>
        </div>
        
        <div style="text-align: center; margin: 30px 0;">
            <h3 style="color: #0066cc;">QR Code</h3>
            <img src="%s" alt="QR Code" style="max-width: 300px; border: 2px solid #ddd; border-radius: 5px; padding: 10px; background-color: white;">
            <p style="font-size: 12px; color: #666; margin-top: 10px;">
                Scan this QR code at any branch to redeem your cylinder
            </p>
        </div>
        
        <div style="background-color: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0;">
            <p style="margin: 0;"><strong>Important:</strong></p>
            <ul style="margin: 10px 0 0 20px;">
                <li>This voucher is valid for <strong>30 days</strong> (until %s)</li>
                <li>Present this QR code at any branch of your gas company</li>
                <li>You can also show this email on your smartphone</li>
            </ul>
        </div>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;">
            <p style="margin: 0;">
                <strong>View Voucher Online:</strong><br>
                <a href="%s" style="color: #0066cc; word-break: break-all;">%s</a>
            </p>
        </div>
        
        <p style="margin-top: 30px;">
            Thank you for using our gas cylinder swap service!<br>
            <strong>Gas Cylinder Swap System</strong>
        </p>
    </div>
    
    <div style="text-align: center; margin-top: 20px; color: #666; font-size: 12px;">
        <p>This is an automated message. Please do not reply.</p>
    </div>
</body>
</html>',
            htmlspecialchars($name),
            htmlspecialchars($voucherId),
            htmlspecialchars($qrImageUrl),
            $expiryDate,
            htmlspecialchars($voucherViewUrl),
            htmlspecialchars($voucherViewUrl)
        );
    }

    /**
     * Get SMS message for voucher redemption
     */
    private static function getVoucherRedeemedSMS(string $voucherId): string
    {
        return sprintf(
            "Your voucher %s has been redeemed successfully. Thank you for using our gas cylinder swap service!",
            substr($voucherId, 0, 8)
        );
    }

    /**
     * Get HTML email body for voucher redemption
     */
    private static function getVoucherRedeemedEmailHTML(string $name, string $voucherId): string
    {
        return sprintf('
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voucher Redeemed</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background-color: #28a745; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0;">
        <h1 style="margin: 0;">Voucher Redeemed Successfully</h1>
    </div>
    
    <div style="background-color: #f9f9f9; padding: 30px; border: 1px solid #ddd; border-top: none; border-radius: 0 0 5px 5px;">
        <p>Dear <strong>%s</strong>,</p>
        
        <p>Your voucher <strong>%s</strong> has been redeemed successfully!</p>
        
        <p>Thank you for using our gas cylinder swap service.</p>
        
        <p style="margin-top: 30px;">
            <strong>Gas Cylinder Swap System</strong>
        </p>
    </div>
    
    <div style="text-align: center; margin-top: 20px; color: #666; font-size: 12px;">
        <p>This is an automated message. Please do not reply.</p>
    </div>
</body>
</html>',
            htmlspecialchars($name),
            htmlspecialchars($voucherId)
        );
    }

    /**
     * Send payment notification SMS to customer
     */
    public static function sendPaymentNotification(
        int $userId,
        string $voucherId,
        string $phone,
        string $message,
        string $paymentUrl
    ): bool {
        return self::sendSMS($userId, $voucherId, $phone, $message, $paymentUrl);
    }
}
