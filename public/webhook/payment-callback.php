<?php
/**
 * Payment Webhook Handler
 * Receives payment status updates from HdevPayment gateway
 */

require_once __DIR__ . '/../../src/bootstrap.php';

use App\Services\PaymentService;

// Get callback data (can be POST or GET depending on payment gateway)
$callbackData = $_POST ?: $_GET;

// Log the callback for debugging
error_log("PAYMENT CALLBACK: " . json_encode($callbackData));

// Handle the callback
$result = PaymentService::handleCallback($callbackData);

if ($result) {
    http_response_code(200);
    echo json_encode(['status' => 'success', 'message' => 'Callback processed']);
} else {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid callback data']);
}

