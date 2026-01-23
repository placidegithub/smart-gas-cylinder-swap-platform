<?php

namespace App\Controllers;

use App\Config;
use App\Core\Database;
use App\Models\Payment;
use App\Models\Voucher;
use App\Models\CylinderType;
use App\Services\PaymentService;
use PDO;

class PaymentController extends BaseController
{
    /**
     * List all payments
     */
    public function list(): void
    {
        $user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
        $status = $_GET['status'] ?? null;
        
        $payments = Payment::getAll($status, 100);
        $stats = Payment::getStats();
        
        $this->render('payments/list', [
            'title' => 'Payment Management',
            'user' => $user,
            'payments' => $payments,
            'stats' => $stats,
            'filter' => $status,
        ]);
    }

    /**
     * Process payment page (after voucher creation)
     */
    public function processForm(): void
    {
        $user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        $voucherId = $_GET['voucher_id'] ?? $_SESSION['payment_voucher_id'] ?? null;
        $paymentId = $_GET['payment_id'] ?? $_SESSION['payment_id'] ?? null;

        if (!$voucherId || !$paymentId) {
            $_SESSION['payment_error'] = 'Invalid payment request.';
            $this->redirect('/dashboard');
            return;
        }

        $voucher = Voucher::findById($voucherId);
        $payment = Payment::findById((int)$paymentId);

        if (!$voucher || !$payment) {
            $_SESSION['payment_error'] = 'Voucher or payment not found.';
            $this->redirect('/dashboard');
            return;
        }

        $this->render('payments/process', [
            'title' => 'Process Payment',
            'user' => $user,
            'voucher' => $voucher,
            'payment' => $payment,
            'error' => $_SESSION['payment_error'] ?? null,
            'success' => $_SESSION['voucher_success'] ?? null,
        ]);

        unset($_SESSION['payment_error'], $_SESSION['voucher_success'], $_SESSION['payment_voucher_id'], $_SESSION['payment_id']);
    }

    /**
     * Process cash payment
     */
    public function processCash(): void
    {
        $user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        $paymentId = (int)($_POST['payment_id'] ?? 0);
        $voucherId = $_POST['voucher_id'] ?? '';

        if (!$paymentId) {
            $_SESSION['payment_error'] = 'Invalid payment ID.';
            $this->redirect('/payments/process?voucher_id=' . urlencode($voucherId) . '&payment_id=' . $paymentId);
            return;
        }

        $payment = Payment::findById($paymentId);
        if (!$payment) {
            $_SESSION['payment_error'] = 'Payment not found.';
            $this->redirect('/dashboard');
            return;
        }

        // Process cash payment
        $success = PaymentService::processCashPayment($paymentId, $user['id']);

        if ($success) {
            $_SESSION['payment_success'] = 'Cash payment of ' . number_format($payment['amount'], 0) . ' RWF received successfully!';
            $this->redirect('/vouchers/view?id=' . urlencode($voucherId));
        } else {
            $_SESSION['payment_error'] = 'Failed to process cash payment.';
            $this->redirect('/payments/process?voucher_id=' . urlencode($voucherId) . '&payment_id=' . $paymentId);
        }
    }

    /**
     * Process mobile money payment via HdevPayment API
     */
    public function processMobile(): void
    {
        $user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        $paymentId = (int)($_POST['payment_id'] ?? 0);
        $voucherId = $_POST['voucher_id'] ?? '';
        $customerPhone = trim($_POST['customer_phone'] ?? '');

        if (!$paymentId || !$customerPhone) {
            $_SESSION['payment_error'] = 'Payment ID and customer phone are required.';
            $this->redirect('/payments/process?voucher_id=' . urlencode($voucherId) . '&payment_id=' . $paymentId);
            return;
        }

        $payment = Payment::findById($paymentId);
        if (!$payment) {
            $_SESSION['payment_error'] = 'Payment not found.';
            $this->redirect('/dashboard');
            return;
        }

        // Initiate HdevPayment
        $result = PaymentService::initiatePayment(
            $paymentId,
            $customerPhone,
            (float)$payment['amount'],
            $voucherId
        );

        if ($result && $result['success']) {
            // Redirect to waiting page instead of voucher view
            $_SESSION['payment_initiated'] = true;
            $_SESSION['payment_message'] = 'Payment request sent to ' . $customerPhone . '. Please complete payment on your phone.';
            $this->redirect('/payments/waiting?payment_id=' . $paymentId . '&voucher_id=' . urlencode($voucherId));
        } else {
            $errorMsg = $result['message'] ?? 'Failed to initiate mobile payment.';
            $_SESSION['payment_error'] = $errorMsg . ' Please try cash payment or check phone number.';
            $this->redirect('/payments/process?voucher_id=' . urlencode($voucherId) . '&payment_id=' . $paymentId);
        }
    }

    /**
     * Payment waiting page - polls for payment completion
     */
    public function waiting(): void
    {
        $user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        $paymentId = (int)($_GET['payment_id'] ?? 0);
        $voucherId = $_GET['voucher_id'] ?? '';

        if (!$paymentId) {
            $this->redirect('/dashboard');
            return;
        }

        $payment = Payment::findById($paymentId);
        $voucher = $voucherId ? Voucher::findById($voucherId) : null;

        if (!$payment) {
            $_SESSION['payment_error'] = 'Payment not found.';
            $this->redirect('/dashboard');
            return;
        }

        // If payment is already completed, redirect to voucher
        if ($payment['payment_status'] === 'completed') {
            $_SESSION['payment_success'] = 'Payment completed successfully!';
            $this->redirect('/vouchers/view?id=' . urlencode($voucherId));
            return;
        }

        $this->render('payments/waiting', [
            'title' => 'Waiting for Payment',
            'user' => $user,
            'payment' => $payment,
            'voucher' => $voucher,
            'message' => $_SESSION['payment_message'] ?? 'Waiting for payment confirmation...',
        ]);

        unset($_SESSION['payment_initiated'], $_SESSION['payment_message']);
    }

    /**
     * View payment details
     */
    public function view(): void
    {
        $user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
        $paymentId = $_GET['id'] ?? null;
        
        if (!$paymentId) {
            $_SESSION['payment_error'] = 'Payment ID is required.';
            $this->redirect('/payments/list');
            return;
        }
        
        $payment = Payment::findById((int)$paymentId);
        if (!$payment) {
            $_SESSION['payment_error'] = 'Payment not found.';
            $this->redirect('/payments/list');
            return;
        }
        
        $this->render('payments/view', [
            'title' => 'Payment Details',
            'user' => $user,
            'payment' => $payment,
            'error' => $_SESSION['payment_error'] ?? null,
            'success' => $_SESSION['payment_success'] ?? null,
        ]);
        
        unset($_SESSION['payment_error'], $_SESSION['payment_success']);
    }

    /**
     * Payment webhook callback from HdevPayment
     */
    public function webhook(): void
    {
        header('Content-Type: application/json');
        
        // Get raw POST data
        $rawInput = file_get_contents('php://input');
        $callbackData = json_decode($rawInput, true);
        
        if (!$callbackData) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid JSON data']);
            return;
        }
        
        // Log webhook data
        error_log("PAYMENT WEBHOOK: " . $rawInput);
        
        $success = PaymentService::handleCallback($callbackData);
        
        if ($success) {
            echo json_encode(['status' => 'ok']);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Failed to process callback']);
        }
    }

    /**
     * API endpoint to check payment status (for AJAX polling)
     */
    public function checkStatus(): void
    {
        header('Content-Type: application/json');
        
        $paymentId = (int)($_GET['id'] ?? 0);
        
        if (!$paymentId) {
            http_response_code(400);
            echo json_encode(['error' => 'Payment ID required']);
            return;
        }
        
        $status = PaymentService::getPaymentStatus($paymentId);
        
        if ($status) {
            echo json_encode([
                'success' => true,
                'payment' => $status,
            ]);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Payment not found']);
        }
    }

    /**
     * API endpoint to check all pending payments
     */
    public function checkAllPending(): void
    {
        header('Content-Type: application/json');
        
        $results = PaymentService::checkPendingPayments();
        
        echo json_encode([
            'success' => true,
            'checked' => count($results),
            'results' => $results,
        ]);
    }

    /**
     * Cancel a payment
     */
    public function cancel(): void
    {
        $user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        $paymentId = (int)($_GET['id'] ?? 0);
        
        if (!$paymentId) {
            $_SESSION['payment_error'] = 'Invalid payment ID.';
            $this->redirect('/payments/list');
            return;
        }

        $payment = Payment::findById($paymentId);
        if (!$payment) {
            $_SESSION['payment_error'] = 'Payment not found.';
            $this->redirect('/payments/list');
            return;
        }

        // Only allow cancelling pending, initiated, or failed payments
        if (!in_array($payment['payment_status'], ['pending', 'initiated', 'failed'])) {
            $_SESSION['payment_error'] = 'Cannot cancel a ' . $payment['payment_status'] . ' payment.';
            $this->redirect('/payments/list');
            return;
        }

        // Update payment status to cancelled
        $updated = Payment::update($paymentId, [
            'payment_status' => 'cancelled',
            'provider_response' => json_encode([
                'cancelled_by' => $user['id'],
                'cancelled_at' => date('Y-m-d H:i:s'),
                'previous_status' => $payment['payment_status'],
            ]),
        ]);

        if ($updated) {
            $_SESSION['payment_success'] = 'Payment #' . $paymentId . ' has been cancelled.';
        } else {
            $_SESSION['payment_error'] = 'Failed to cancel payment.';
        }

        $this->redirect('/payments/list');
    }
}
