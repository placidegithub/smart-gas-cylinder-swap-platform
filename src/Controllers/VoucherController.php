<?php

namespace App\Controllers;

use App\Config;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Cylinder;
use App\Models\CylinderType;
use App\Models\User;
use App\Models\Voucher;
use App\Models\Payment;
use App\Services\QrCodeService;
use App\Services\BlockchainService;
use App\Services\NotificationService;
use App\Services\PaymentService;
use App\Models\Notification;
use PDO;

class VoucherController extends BaseController
{
    public function createForm(): void
    {
        $companies = Company::all();
        $branches = [];
        $cylinderTypes = [];

        // If company selected, load branches and types
        if (!empty($_GET['company_id'])) {
            $companyId = (int) $_GET['company_id'];
            $branches = Branch::findByCompany($companyId);
            $cylinderTypes = CylinderType::findByCompany($companyId);
        }

        $this->render('vouchers/create', [
            'title' => 'Create Swap Voucher',
            'companies' => $companies,
            'branches' => $branches,
            'cylinderTypes' => $cylinderTypes,
            'error' => $_SESSION['voucher_error'] ?? null,
            'success' => $_SESSION['voucher_success'] ?? null,
        ]);

        unset($_SESSION['voucher_error'], $_SESSION['voucher_success']);
    }

    public function create(): void
    {
        $user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        $companyId = (int) ($_POST['company_id'] ?? 0);
        $branchId = (int) ($_POST['branch_id'] ?? 0);
        $cylinderTypeId = (int) ($_POST['cylinder_type_id'] ?? 0);
        $customerPhone = trim($_POST['customer_phone'] ?? '');
        $customerName = trim($_POST['customer_name'] ?? '');
        $customerEmail = trim($_POST['customer_email'] ?? '');
        $cylinderSerial = trim($_POST['cylinder_serial'] ?? '');

        // Validation
        if (!$companyId || !$branchId || !$cylinderTypeId || !$customerPhone) {
            $_SESSION['voucher_error'] = 'Please fill all required fields (Company, Branch, Cylinder Type, Customer Phone).';
            $this->redirect('/vouchers/create?company_id=' . $companyId);
            return;
        }

        // Remove +250 prefix from phone number if present
        $customerPhone = self::stripPhonePrefix($customerPhone);

        // Email is recommended but not required
        if ($customerEmail && !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['voucher_error'] = 'Invalid email address format.';
            $this->redirect('/vouchers/create?company_id=' . $companyId);
            return;
        }

        try {
            // Get or create customer
            $customer = User::getOrCreateByPhone($customerPhone, $customerName);
            
            // Update customer email if provided (only if email is not already taken by another user)
            if ($customerEmail) {
                $pdo = \App\Core\Database::connection();
                // Check if email belongs to another user
                $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1');
                $stmt->execute(['email' => $customerEmail, 'id' => $customer['id']]);
                $emailExists = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$emailExists) {
                    // Email is available, update it
                    $stmt = $pdo->prepare('UPDATE users SET email = :email WHERE id = :id');
                    $stmt->execute(['email' => $customerEmail, 'id' => $customer['id']]);
                    $customer['email'] = $customerEmail;
                } else {
                    // Email belongs to another user, but we can still use it for notification
                    // Just use the existing customer's email
                    $customer['email'] = $customerEmail; // Will use for notification even if DB update fails
                }
            }

            // Find cylinder by serial number
            if ($cylinderSerial) {
                $cylinder = Cylinder::findBySerial($cylinderSerial, $companyId);
                if (!$cylinder) {
                    $_SESSION['voucher_error'] = 'Cylinder not found with serial: ' . htmlspecialchars($cylinderSerial);
                    $this->redirect('/vouchers/create?company_id=' . $companyId);
                    return;
                }

                // Verify cylinder type matches
                if ($cylinder['cylinder_type_id'] != $cylinderTypeId) {
                    $_SESSION['voucher_error'] = 'Cylinder type mismatch.';
                    $this->redirect('/vouchers/create?company_id=' . $companyId);
                    return;
                }
            } else {
                // If no serial provided, find any available cylinder at branch
                $cylinder = Cylinder::findAvailableAtBranch($branchId, $cylinderTypeId);
                if (!$cylinder) {
                    $_SESSION['voucher_error'] = 'No available cylinders of this type at this branch.';
                    $this->redirect('/vouchers/create?company_id=' . $companyId);
                    return;
                }
            }

            // Create voucher
            $voucherId = Voucher::create([
                'user_id' => $customer['id'],
                'company_id' => $companyId,
                'cylinder_type_id' => $cylinderTypeId,
                'source_branch_id' => $branchId,
                'deposited_cylinder_id' => $cylinder['id'],
                'created_by_user_id' => $user['id'],
            ]);

            // Generate QR code
            $qrPath = QrCodeService::generate($voucherId);

            // Update voucher with QR path
            $pdo = \App\Core\Database::connection();
            $stmt = $pdo->prepare('UPDATE swap_vouchers SET qr_code_path = :path WHERE id = :id');
            $stmt->execute(['path' => $qrPath, 'id' => $voucherId]);

            // Record deposit transaction
            Voucher::recordDeposit($voucherId, $branchId, $cylinder['id'], $customer['id'], $user['id']);

            // Record on blockchain
            $customerAddress = '0x' . substr(hash('sha256', $customerPhone), 0, 40);
            $blockchainTxHash = BlockchainService::recordDeposit(
                $voucherId,
                $cylinder['id'],
                $companyId,
                $branchId,
                $customerAddress
            );

            // Update transaction with blockchain hash
            if ($blockchainTxHash) {
                $pdo = \App\Core\Database::connection();
                $stmt = $pdo->prepare('
                    UPDATE swap_transactions 
                    SET blockchain_tx_hash = :hash 
                    WHERE swap_voucher_id = :voucher_id 
                    ORDER BY id DESC LIMIT 1
                ');
                $stmt->execute(['hash' => $blockchainTxHash, 'voucher_id' => $voucherId]);
            }

            // Update cylinder status
            Cylinder::updateStatus($cylinder['id'], 'reserved', $branchId);

            // Send SMS/Email notification
            NotificationService::sendVoucherCreated($customer, $voucherId, $qrPath);

            // Get voucher details for payment
            $voucher = Voucher::findById($voucherId);
            
            // Create payment record and redirect to payment page
            $paymentId = PaymentService::createPaymentForVoucher($voucher, $user['id']);

            $_SESSION['voucher_success'] = 'Voucher created successfully! Voucher ID: ' . $voucherId;
            $_SESSION['payment_voucher_id'] = $voucherId;
            $_SESSION['payment_id'] = $paymentId;
            
            // Redirect to payment page
            $this->redirect('/payments/process?voucher_id=' . $voucherId . '&payment_id=' . $paymentId);
        } catch (\Exception $e) {
            $_SESSION['voucher_error'] = 'Error creating voucher: ' . $e->getMessage();
            $this->redirect('/vouchers/create?company_id=' . $companyId);
        }
    }

    public function redeemForm(): void
    {
        $this->render('vouchers/redeem', [
            'title' => 'Redeem Swap Voucher',
            'error' => $_SESSION['redeem_error'] ?? null,
            'success' => $_SESSION['redeem_success'] ?? null,
        ]);

        unset($_SESSION['redeem_error'], $_SESSION['redeem_success']);
    }

    public function getVoucherDetails(): void
    {
        header('Content-Type: application/json');
        
        $voucherId = trim($_GET['voucher_id'] ?? '');
        if (!$voucherId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Voucher ID is required']);
            return;
        }

        try {
            $voucher = Voucher::findById($voucherId);
            if (!$voucher) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Voucher not found']);
                return;
            }

            // Get branches for this company
            $branches = Branch::findByCompany($voucher['company_id']);
            
            echo json_encode([
                'success' => true,
                'voucher' => [
                    'id' => $voucher['id'],
                    'company_id' => $voucher['company_id'],
                    'company_name' => $voucher['company_name'],
                    'status' => $voucher['status'],
                    'expires_at' => $voucher['expires_at'],
                ],
                'branches' => $branches
            ]);
        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Error fetching voucher: ' . $e->getMessage()]);
        }
    }

    public function redeem(): void
    {
        $user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        $voucherId = trim($_POST['voucher_id'] ?? '');
        $branchId = (int) ($_POST['branch_id'] ?? 0);

        if (!$voucherId) {
            $_SESSION['redeem_error'] = 'Please enter voucher ID or scan QR code.';
            $this->redirect('/vouchers/redeem');
            return;
        }

        // Get user's branch if not specified
        if (!$branchId) {
            // Try to get from user's assigned branch
            $pdo = \App\Core\Database::connection();
            $stmt = $pdo->prepare('SELECT branch_id FROM branch_staff WHERE user_id = :user_id AND is_active = 1 LIMIT 1');
            $stmt->execute(['user_id' => $user['id']]);
            $staffBranch = $stmt->fetch(\PDO::FETCH_ASSOC);
            if ($staffBranch) {
                $branchId = $staffBranch['branch_id'];
            }
        }

        if (!$branchId) {
            $_SESSION['redeem_error'] = 'Please select a branch.';
            $this->redirect('/vouchers/redeem');
            return;
        }

        try {
            $voucher = Voucher::findById($voucherId);
            if (!$voucher) {
                $_SESSION['redeem_error'] = 'Voucher not found.';
                $this->redirect('/vouchers/redeem');
                return;
            }

            if ($voucher['status'] !== 'created') {
                $_SESSION['redeem_error'] = 'Voucher already used or expired.';
                $this->redirect('/vouchers/redeem');
                return;
            }

            // Check expiry
            if (strtotime($voucher['expires_at']) < time()) {
                $_SESSION['redeem_error'] = 'Voucher has expired.';
                $this->redirect('/vouchers/redeem');
                return;
            }

            // Validate: Check if destination branch belongs to same company (same-company swap only)
            $destinationBranch = Branch::findById($branchId);
            if (!$destinationBranch) {
                $_SESSION['redeem_error'] = 'Destination branch not found.';
                $this->redirect('/vouchers/redeem');
                return;
            }

            // Enforce same-company swap (voucher company must match destination branch company)
            if ($destinationBranch['company_id'] != $voucher['company_id']) {
                $_SESSION['redeem_error'] = 'Voucher can only be redeemed at branches of the same company (' . htmlspecialchars($voucher['company_name']) . ').';
                $this->redirect('/vouchers/redeem');
                return;
            }

            // Find available cylinder at destination branch (same company, same type)
            $cylinder = Cylinder::findAvailableAtBranch($branchId, $voucher['cylinder_type_id']);
            if (!$cylinder) {
                $_SESSION['redeem_error'] = 'No available cylinders at this branch. Please try another branch of ' . htmlspecialchars($voucher['company_name']) . '.';
                $this->redirect('/vouchers/redeem');
                return;
            }

            // Redeem voucher
            $success = Voucher::redeem($voucherId, $branchId, $cylinder['id'], $user['id']);
            if (!$success) {
                $_SESSION['redeem_error'] = 'Failed to redeem voucher.';
                $this->redirect('/vouchers/redeem');
                return;
            }

            // Record on blockchain
            $customerAddress = '0x' . substr(hash('sha256', $voucher['customer_phone']), 0, 40);
            $blockchainTxHash = BlockchainService::recordRedemption(
                $voucherId,
                $cylinder['id'],
                $voucher['company_id'],
                $branchId,
                $customerAddress
            );

            // Update transaction with blockchain hash
            if ($blockchainTxHash) {
                $pdo = \App\Core\Database::connection();
                $stmt = $pdo->prepare('
                    UPDATE swap_transactions 
                    SET blockchain_tx_hash = :hash 
                    WHERE swap_voucher_id = :voucher_id 
                    ORDER BY id DESC LIMIT 1
                ');
                $stmt->execute(['hash' => $blockchainTxHash, 'voucher_id' => $voucherId]);
            }

            // Update cylinder status
            Cylinder::updateStatus($cylinder['id'], 'with_customer', null);

            // Send SMS/Email notification
            $customer = User::findById($voucher['user_id']);
            if ($customer) {
                // Debug: Log customer info
                error_log("DEBUG: Attempting to send redemption notification. Voucher: {$voucherId}, Customer ID: {$customer['id']}, Phone: " . ($customer['phone'] ?? 'N/A') . ", Email: " . ($customer['email'] ?? 'N/A'));
                
                $notificationSent = NotificationService::sendVoucherRedeemed($customer, $voucherId);
                if (!$notificationSent) {
                    // Log warning but don't fail the redemption
                    $phoneInfo = !empty($customer['phone']) ? $customer['phone'] : 'NO PHONE';
                    $emailInfo = !empty($customer['email']) ? $customer['email'] : 'NO EMAIL';
                    error_log("Warning: Failed to send redemption notification for voucher {$voucherId}. Customer: {$phoneInfo}, Email: {$emailInfo}. Check logs/email_error.log and logs/sms_twilio_error.log for details.");
                } else {
                    error_log("Success: Redemption notification sent for voucher {$voucherId}");
                }
            } else {
                error_log("Warning: Customer not found for voucher {$voucherId}, user_id: {$voucher['user_id']}");
            }

            $_SESSION['redeem_success'] = 'Voucher redeemed successfully!';
            $this->redirect('/vouchers/view?id=' . $voucherId);
        } catch (\Exception $e) {
            $_SESSION['redeem_error'] = 'Error redeeming voucher: ' . $e->getMessage();
            $this->redirect('/vouchers/redeem');
        }
    }

    public function view(): void
    {
        $voucherId = $_GET['id'] ?? '';
        if (!$voucherId) {
            $this->redirect('/dashboard');
            return;
        }

        $voucher = Voucher::findById($voucherId);
        if (!$voucher) {
            $_SESSION['voucher_error'] = 'Voucher not found.';
            $this->redirect('/dashboard');
            return;
        }

        $qrUrl = QrCodeService::getQRUrl($voucherId);

        // Get notification records for this voucher (for evidence/proof)
        $notifications = Notification::findByVoucher($voucherId);

        // Get payment information for this voucher
        $payment = Payment::findByVoucherId($voucherId);

        // Get company information
        $company = Company::findById($voucher['company_id']);

        $this->render('vouchers/view', [
            'title' => 'Voucher Details',
            'voucher' => $voucher,
            'qrUrl' => $qrUrl,
            'notifications' => $notifications,
            'payment' => $payment,
            'company' => $company,
        ]);
    }

    public function list(): void
    {
        $vouchers = Voucher::getAll(100);

        $this->render('vouchers/list', [
            'title' => 'All Vouchers',
            'vouchers' => $vouchers,
        ]);
    }

    /**
     * Strip +250 prefix from phone number
     * Input: +250788556789, 250788556789, 0788556789
     * Output: 0788556789 (without prefix)
     */
    private static function stripPhonePrefix(string $phone): string
    {
        if (empty($phone)) {
            return '';
        }

        // Remove any spaces and special characters
        $phone = preg_replace('/[\s\-\(\)]+/', '', $phone);

        // Remove + prefix if present
        if (strpos($phone, '+') === 0) {
            $phone = substr($phone, 1);
        }

        // If starts with 250 (country code), remove it and add 0
        if (strpos($phone, '250') === 0) {
            $phone = '0' . substr($phone, 3);
        }

        // If doesn't start with 0, add it
        if (strpos($phone, '0') !== 0) {
            $phone = '0' . $phone;
        }

        return $phone;
    }

}
