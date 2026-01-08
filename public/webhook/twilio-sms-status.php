<?php
/**
 * Twilio SMS Status Callback Webhook
 * 
 * This endpoint receives delivery status updates from Twilio
 * when SMS messages are sent, delivered, or fail.
 * 
 * NOTE: For this to work, you need a publicly accessible URL.
 * For localhost, use ngrok: ngrok http 80
 * Then update the webhook URL in Twilio Console or use the statusCallback parameter
 */

require_once __DIR__ . '/../../src/bootstrap.php';

use App\Models\Notification;

// Log the webhook request for debugging
$logFile = __DIR__ . '/../../logs/twilio_webhook.log';
$logDir = dirname($logFile);

if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

// Get POST data from Twilio
$postData = $_POST;
$rawPost = file_get_contents('php://input');

// Log the webhook request
$logEntry = sprintf(
    "[%s] Twilio Webhook: %s\n",
    date('Y-m-d H:i:s'),
    json_encode($postData, JSON_PRETTY_PRINT)
);
file_put_contents($logFile, $logEntry, FILE_APPEND);

// Extract Twilio data
$messageSid = $postData['MessageSid'] ?? null;
$messageStatus = $postData['MessageStatus'] ?? null;
$errorCode = $postData['ErrorCode'] ?? null;
$errorMessage = $postData['ErrorMessage'] ?? null;
$to = $postData['To'] ?? null;
$from = $postData['From'] ?? null;

// Validate required fields
if (!$messageSid || !$messageStatus) {
    http_response_code(400);
    echo "Missing required fields: MessageSid or MessageStatus";
    exit;
}

// Find notification by Twilio MessageSid
$notification = Notification::findByTwilioSid($messageSid);

if (!$notification) {
    // Log if notification not found
    $logEntry = sprintf(
        "[%s] WARNING: Notification not found for MessageSid: %s\n",
        date('Y-m-d H:i:s'),
        $messageSid
    );
    file_put_contents($logFile, $logEntry, FILE_APPEND);
    
    // Still return 200 to Twilio (don't retry)
    http_response_code(200);
    echo "OK";
    exit;
}

// Update notification status
$success = Notification::updateDeliveryStatus(
    (int) $notification['id'],
    $messageStatus,
    $errorCode,
    $errorMessage
);

if ($success) {
    // Log successful update
    $logEntry = sprintf(
        "[%s] Updated notification #%d: Status=%s, ErrorCode=%s\n",
        date('Y-m-d H:i:s'),
        $notification['id'],
        $messageStatus,
        $errorCode ?? 'none'
    );
    file_put_contents($logFile, $logEntry, FILE_APPEND);
    
    http_response_code(200);
    echo "OK";
} else {
    // Log error
    $logEntry = sprintf(
        "[%s] ERROR: Failed to update notification #%d\n",
        date('Y-m-d H:i:s'),
        $notification['id']
    );
    file_put_contents($logFile, $logEntry, FILE_APPEND);
    
    http_response_code(500);
    echo "Error updating notification";
}

