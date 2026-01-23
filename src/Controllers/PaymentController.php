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
     * Show payment creation form
     */
    public function createForm(): void
    {
        $user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
        $voucherId = $_GET['voucher_id'] ?? null;
        
        $voucher = null;
        if ($voucherId) {
            $voucher = Voucher::findById($voucherId);
        }
        
        $this->render('payments/create', [
            'title' => 'Create Payment',
            'user' => $user,
            'voucher' => $voucher,
            'error' => $_SESSION['payment_error'] ?? null,
            'success' => $_SESSION['payment_success'] ?? null,
        ]);
        
        unset($_SESSION['payment_error'], $_SESSION['payment_success']);
    }

    /**
     * Create and initiate payment
     */
    public function create(): void
    {
        $user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
        
        $voucherId = trim($_POST['voucher_id'] ?? '');
        $customerPhone = trim($_POST['customer_phone'] ?? '');
        
        // Validation
        if (empty($voucherId)) {
            $_SESSION['payment_error'] = 'Voucher ID is required.';
            $this->redirect('/payments/create');
            return;
        }
        
        // Get voucher details
        $voucher = Voucher::findById($voucherId);
        if (!$voucher) {
            $_SESSION['payment_error'] = 'Voucher not found.';
            $this->redirect('/payments/create');
            return;
        }
        
        // Check if payment already exists
        $existingPayment = Payment::findByVoucherId($voucherId);
        if ($existingPayment && in_array($existingPayment['payment_status'], ['pending', 'initiated'])) {
            $_SESSION['payment_error'] = 'A payment is already pending for this voucher.';
            $this->redirect('/payments/create?voucher_id=' . urlencode($voucherId));
            return;
        }
        
        // Calculate amount based on cylinder capacity
        $amount = PaymentService::getAmountByCapacity((float)$voucher['capacity_kg']);
        
        // Create payment record
        $paymentId = Payment::create([
            'swap_voucher_id' => $voucherId,
            'user_id' => $voucher['user_id'],
            'cylinder_type_id' => $voucher['cylinder_type_id'],
            'amount' => $amount,
            'payment_status' => 'pending',
            'customer_phone' => $customerPhone ?: $voucher['customer_phone'],
            'created_by_user_id' => $user['id'],
            'notes' => 'Service charge payment for cylinder swap',
        ]);
        
        // Initiate payment and get payment URL
        $paymentUrl = PaymentService::initiatePayment(
            $paymentId,
            $customerPhone ?: $voucher['customer_phone'],
            $amount,
            $voucherId
        );
        
        if (!$paymentUrl) {
            $_SESSION['payment_error'] = 'Failed to initiate payment. Please check payment gateway configuration.';
            $this->redirect('/payments/create?voucher_id=' . urlencode($voucherId));
            return;
        }
        
        // Send SMS to customer
        $smsSent = PaymentService::sendPaymentSMS(
            $voucher['user_id'],
            $voucherId,
            $customerPhone ?: $voucher['customer_phone'],
            $paymentUrl,
            $amount
        );
        
        if ($smsSent) {
            $_SESSION['payment_success'] = 'Payment initiated successfully! SMS sent to customer.';
        } else {
            $_SESSION['payment_success'] = 'Payment initiated successfully, but SMS could not be sent. Payment URL: ' . $paymentUrl;
        }
        
        $this->redirect('/payments/view?id=' . $paymentId);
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
     * Customer payment page (public, accessed via SMS link)
     */
    public function customerPayment(): void
    {
        $paymentId = $_GET['id'] ?? null;
        $token = $_GET['token'] ?? null;
        
        if (!$paymentId || !$token) {
            $this->render('payments/customer_error', [
                'title' => 'Payment Error',
                'error' => 'Invalid payment link.',
            ]);
            return;
        }
        
        // Verify token (simple hash verification)
        $expectedToken = substr(md5($paymentId . Config::SESSION_USER_KEY), 0, 16);
        if ($token !== $expectedToken) {
            $this->render('payments/customer_error', [
                'title' => 'Payment Error',
                'error' => 'Invalid payment link.',
            ]);
            return;
        }
        
        $payment = Payment::findById((int)$paymentId);
        if (!$payment) {
            $this->render('payments/customer_error', [
                'title' => 'Payment Error',
                'error' => 'Payment not found.',
            ]);
            return;
        }
        
        // Check if payment is already completed or success parameter is set
        if ($payment['payment_status'] === 'completed' || isset($_GET['success'])) {
            $this->render('payments/customer_success', [
                'title' => 'Payment Completed',
                'payment' => $payment,
            ]);
            return;
        }
        
        $this->render('payments/customer_payment', [
            'title' => 'Complete Payment',
            'payment' => $payment,
            'error' => $_SESSION['payment_error'] ?? null,
        ]);
        
        unset($_SESSION['payment_error']);
    }

    /**
     * Process customer payment (submit mobile PIN)
     */
    public function processPayment(): void
    {
        $paymentId = (int)($_POST['payment_id'] ?? 0);
        $mobilePin = trim($_POST['mobile_pin'] ?? '');
        $token = $_POST['token'] ?? '';
        
        if (!$paymentId || !$mobilePin) {
            $_SESSION['payment_error'] = 'Payment ID and Mobile PIN are required.';
            $baseUrl = rtrim(Config::BASE_URL, '/');
            header('Location: ' . $baseUrl . '/public/payment?id=' . $paymentId . '&token=' . urlencode($token));
            exit;
        }
        
        // Verify token
        $expectedToken = substr(md5($paymentId . Config::SESSION_USER_KEY), 0, 16);
        if ($token !== $expectedToken) {
            $_SESSION['payment_error'] = 'Invalid payment link.';
            $baseUrl = rtrim(Config::BASE_URL, '/');
            header('Location: ' . $baseUrl . '/public/payment?id=' . $paymentId . '&token=' . urlencode($token));
            exit;
        }
        
        $payment = Payment::findById($paymentId);
        if (!$payment) {
            $_SESSION['payment_error'] = 'Payment not found.';
            $baseUrl = rtrim(Config::BASE_URL, '/');
            header('Location: ' . $baseUrl . '/public/payment?id=' . $paymentId . '&token=' . urlencode($token));
            exit;
        }
        
        if ($payment['payment_status'] === 'completed') {
            $_SESSION['payment_error'] = 'This payment has already been completed.';
            $baseUrl = rtrim(Config::BASE_URL, '/');
            header('Location: ' . $baseUrl . '/public/payment?id=' . $paymentId . '&token=' . urlencode($token));
            exit;
        }
        
        // Here you would normally verify the mobile PIN with the payment gateway
        // For now, we'll simulate a successful payment
        // In production, you would call PaymentService::verifyPayment() with the PIN
        
        // Update payment status (simulated - in production, this would come from payment gateway callback)
        Payment::update($paymentId, [
            'payment_status' => 'completed',
            'completed_at' => date('Y-m-d H:i:s'),
            'provider_response' => 'Payment completed via mobile PIN: ' . substr($mobilePin, 0, 2) . '****',
        ]);
        
        // Redirect to success page
        $baseUrl = rtrim(Config::BASE_URL, '/');
        header('Location: ' . $baseUrl . '/public/payment?id=' . $paymentId . '&token=' . urlencode($token) . '&success=1');
        exit;
    }
}

