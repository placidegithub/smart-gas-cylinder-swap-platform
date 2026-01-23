<?php

namespace App\Controllers;

use App\Config;
use App\Core\Database;
use App\Models\User;
use App\Models\Company;
use App\Models\Branch;
use PDO;

class CompanyAdminController extends BaseController
{
    private const RWANDA_DISTRICTS = [
        'Nyarugenge', 'Gasabo', 'Kicukiro', 'Nyanza', 'Gisagara', 'Nyaruguru',
        'Huye', 'Nyamagabe', 'Ruhango', 'Muhanga', 'Kamonyi', 'Karongi',
        'Rutsiro', 'Rubavu', 'Nyabihu', 'Ngororero', 'Rusizi', 'Nyamasheke',
        'Rulindo', 'Gakenke', 'Musanze', 'Burera', 'Gicumbi', 'Rwamagana',
        'Nyagatare', 'Gatsibo', 'Kayonza', 'Kirehe', 'Ngoma', 'Bugesera'
    ];

    private function requireCompanyAdmin(): array
    {
        $user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
        if (!$user || $user['role'] !== 'company_admin') {
            $_SESSION['error'] = 'Access denied. Only company administrators can access this area.';
            $this->redirect('/dashboard');
            exit;
        }
        if (empty($user['company_id'])) {
            $_SESSION['error'] = 'No company assigned to your account.';
            $this->redirect('/dashboard');
            exit;
        }
        return $user;
    }

    public function dashboard(): void
    {
        $user = $this->requireCompanyAdmin();
        $companyId = (int)$user['company_id'];
        
        $company = Company::findById($companyId);
        if (!$company) {
            $_SESSION['error'] = 'Company not found.';
            $this->redirect('/dashboard');
            return;
        }

        $pdo = Database::connection();

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM branches WHERE company_id = :cid AND is_active = 1');
        $stmt->execute(['cid' => $companyId]);
        $branchCount = $stmt->fetchColumn();

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE company_id = :cid AND role = \'staff\' AND is_active = 1');
        $stmt->execute(['cid' => $companyId]);
        $staffCount = $stmt->fetchColumn();

        $stmt = $pdo->prepare('
            SELECT COUNT(*) FROM swap_vouchers sv
            JOIN branches b ON sv.branch_id = b.id
            WHERE b.company_id = :cid
        ');
        $stmt->execute(['cid' => $companyId]);
        $voucherCount = $stmt->fetchColumn();

        $stmt = $pdo->prepare('
            SELECT COUNT(*) FROM swap_vouchers sv
            JOIN branches b ON sv.branch_id = b.id
            WHERE b.company_id = :cid AND sv.status = \'redeemed\'
        ');
        $stmt->execute(['cid' => $companyId]);
        $redeemedCount = $stmt->fetchColumn();

        $stmt = $pdo->prepare('
            SELECT COUNT(DISTINCT sv.user_id) FROM swap_vouchers sv
            JOIN branches b ON sv.branch_id = b.id
            WHERE b.company_id = :cid
        ');
        $stmt->execute(['cid' => $companyId]);
        $customerCount = $stmt->fetchColumn();

        $stmt = $pdo->prepare('
            SELECT sv.*, b.name as branch_name, u.full_name as customer_name
            FROM swap_vouchers sv
            JOIN branches b ON sv.branch_id = b.id
            LEFT JOIN users u ON sv.user_id = u.id
            WHERE b.company_id = :cid
            ORDER BY sv.created_at DESC
            LIMIT 5
        ');
        $stmt->execute(['cid' => $companyId]);
        $recentVouchers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->render('company/dashboard', [
            'title' => 'Company Dashboard',
            'company' => $company,
            'branchCount' => $branchCount,
            'staffCount' => $staffCount,
            'voucherCount' => $voucherCount,
            'redeemedCount' => $redeemedCount,
            'customerCount' => $customerCount,
            'recentVouchers' => $recentVouchers,
        ]);
    }

    public function branches(): void
    {
        $user = $this->requireCompanyAdmin();
        $companyId = (int)$user['company_id'];

        $branches = Branch::allByCompanyIncludingInactive($companyId);

        $this->render('company/branches', [
            'title' => 'Manage Branches',
            'branches' => $branches,
            'success' => $_SESSION['company_success'] ?? null,
            'error' => $_SESSION['company_error'] ?? null,
        ]);

        unset($_SESSION['company_success'], $_SESSION['company_error']);
    }

    public function createBranchForm(): void
    {
        $this->requireCompanyAdmin();

        $this->render('company/branch_form', [
            'title' => 'Add New Branch',
            'branch' => null,
            'districts' => self::RWANDA_DISTRICTS,
            'error' => $_SESSION['company_error'] ?? null,
        ]);

        unset($_SESSION['company_error']);
    }

    public function createBranch(): void
    {
        $user = $this->requireCompanyAdmin();
        $companyId = (int)$user['company_id'];

        $name = trim($_POST['name'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (empty($name) || empty($district)) {
            $_SESSION['company_error'] = 'Branch name and district are required.';
            $this->redirect('/company/branches/create');
            return;
        }

        if (!in_array($district, self::RWANDA_DISTRICTS)) {
            $_SESSION['company_error'] = 'Invalid district selected.';
            $this->redirect('/company/branches/create');
            return;
        }

        try {
            Branch::create([
                'company_id' => $companyId,
                'name' => $name,
                'district' => $district,
                'address' => $address ?: null,
                'phone' => $phone ?: null,
                'is_active' => 1,
            ]);

            $_SESSION['company_success'] = 'Branch created successfully.';
            $this->redirect('/company/branches');
        } catch (\Exception $e) {
            $_SESSION['company_error'] = 'Error creating branch: ' . $e->getMessage();
            $this->redirect('/company/branches/create');
        }
    }

    public function editBranchForm(): void
    {
        $user = $this->requireCompanyAdmin();
        $companyId = (int)$user['company_id'];

        $branchId = (int)($_GET['id'] ?? 0);
        if (!$branchId) {
            $_SESSION['company_error'] = 'Invalid branch ID.';
            $this->redirect('/company/branches');
            return;
        }

        $branch = Branch::findByIdIncludingInactive($branchId);
        if (!$branch || $branch['company_id'] != $companyId) {
            $_SESSION['company_error'] = 'Branch not found or access denied.';
            $this->redirect('/company/branches');
            return;
        }

        $this->render('company/branch_form', [
            'title' => 'Edit Branch',
            'branch' => $branch,
            'districts' => self::RWANDA_DISTRICTS,
            'error' => $_SESSION['company_error'] ?? null,
        ]);

        unset($_SESSION['company_error']);
    }

    public function updateBranch(): void
    {
        $user = $this->requireCompanyAdmin();
        $companyId = (int)$user['company_id'];

        $branchId = (int)($_POST['branch_id'] ?? 0);
        if (!$branchId) {
            $_SESSION['company_error'] = 'Invalid branch ID.';
            $this->redirect('/company/branches');
            return;
        }

        $branch = Branch::findByIdIncludingInactive($branchId);
        if (!$branch || $branch['company_id'] != $companyId) {
            $_SESSION['company_error'] = 'Branch not found or access denied.';
            $this->redirect('/company/branches');
            return;
        }

        $name = trim($_POST['name'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if (empty($name) || empty($district)) {
            $_SESSION['company_error'] = 'Branch name and district are required.';
            $this->redirect('/company/branches/edit?id=' . $branchId);
            return;
        }

        if (!in_array($district, self::RWANDA_DISTRICTS)) {
            $_SESSION['company_error'] = 'Invalid district selected.';
            $this->redirect('/company/branches/edit?id=' . $branchId);
            return;
        }

        try {
            Branch::update($branchId, [
                'name' => $name,
                'district' => $district,
                'address' => $address ?: null,
                'phone' => $phone ?: null,
                'is_active' => $isActive,
            ]);

            $_SESSION['company_success'] = 'Branch updated successfully.';
            $this->redirect('/company/branches');
        } catch (\Exception $e) {
            $_SESSION['company_error'] = 'Error updating branch: ' . $e->getMessage();
            $this->redirect('/company/branches/edit?id=' . $branchId);
        }
    }

    public function deleteBranch(): void
    {
        $user = $this->requireCompanyAdmin();
        $companyId = (int)$user['company_id'];

        $branchId = (int)($_GET['id'] ?? 0);
        if (!$branchId) {
            $_SESSION['company_error'] = 'Invalid branch ID.';
            $this->redirect('/company/branches');
            return;
        }

        $branch = Branch::findByIdIncludingInactive($branchId);
        if (!$branch || $branch['company_id'] != $companyId) {
            $_SESSION['company_error'] = 'Branch not found or access denied.';
            $this->redirect('/company/branches');
            return;
        }

        try {
            Branch::delete($branchId);
            $_SESSION['company_success'] = 'Branch deleted successfully.';
        } catch (\Exception $e) {
            $_SESSION['company_error'] = 'Error deleting branch: ' . $e->getMessage();
        }

        $this->redirect('/company/branches');
    }

    public function staff(): void
    {
        $user = $this->requireCompanyAdmin();
        $companyId = (int)$user['company_id'];

        $pdo = Database::connection();
        $stmt = $pdo->prepare('
            SELECT u.*, b.name as branch_name
            FROM users u
            LEFT JOIN branches b ON u.branch_id = b.id
            WHERE u.company_id = :cid AND u.role = \'staff\'
            ORDER BY u.is_active DESC, u.full_name
        ');
        $stmt->execute(['cid' => $companyId]);
        $staffList = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->render('company/staff', [
            'title' => 'Manage Staff',
            'staffList' => $staffList,
            'success' => $_SESSION['company_success'] ?? null,
            'error' => $_SESSION['company_error'] ?? null,
        ]);

        unset($_SESSION['company_success'], $_SESSION['company_error']);
    }

    public function createStaffForm(): void
    {
        $user = $this->requireCompanyAdmin();
        $companyId = (int)$user['company_id'];

        $branches = Branch::findByCompany($companyId);

        $this->render('company/staff_form', [
            'title' => 'Add Staff Member',
            'staff' => null,
            'branches' => $branches,
            'error' => $_SESSION['company_error'] ?? null,
        ]);

        unset($_SESSION['company_error']);
    }

    public function createStaff(): void
    {
        $user = $this->requireCompanyAdmin();
        $companyId = (int)$user['company_id'];

        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $nationalId = trim($_POST['national_id'] ?? '');
        $branchId = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : null;
        $password = trim($_POST['password'] ?? '');
        $confirmPassword = trim($_POST['confirm_password'] ?? '');

        if (empty($fullName) || empty($phone)) {
            $_SESSION['company_error'] = 'Full name and phone number are required.';
            $this->redirect('/company/staff/create');
            return;
        }

        if (!preg_match('/^\+?[0-9]{10,15}$/', $phone)) {
            $_SESSION['company_error'] = 'Invalid phone number format. Use format: +2507...';
            $this->redirect('/company/staff/create');
            return;
        }

        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['company_error'] = 'Invalid email address format.';
            $this->redirect('/company/staff/create');
            return;
        }

        if (empty($password)) {
            $_SESSION['company_error'] = 'Password is required.';
            $this->redirect('/company/staff/create');
            return;
        }

        if (strlen($password) < 6) {
            $_SESSION['company_error'] = 'Password must be at least 6 characters long.';
            $this->redirect('/company/staff/create');
            return;
        }

        if ($password !== $confirmPassword) {
            $_SESSION['company_error'] = 'Passwords do not match.';
            $this->redirect('/company/staff/create');
            return;
        }

        if ($branchId) {
            $branch = Branch::findById($branchId);
            if (!$branch || $branch['company_id'] != $companyId) {
                $_SESSION['company_error'] = 'Invalid branch selected.';
                $this->redirect('/company/staff/create');
                return;
            }
        }

        $existingUser = User::findByPhone($phone);
        if ($existingUser) {
            $_SESSION['company_error'] = 'A user with this phone number already exists.';
            $this->redirect('/company/staff/create');
            return;
        }

        $pdo = Database::connection();

        if ($email) {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => $email]);
            if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                $_SESSION['company_error'] = 'A user with this email address already exists.';
                $this->redirect('/company/staff/create');
                return;
            }
        }

        try {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare('
                INSERT INTO users (full_name, phone, email, national_id, role, company_id, branch_id, password_hash)
                VALUES (:full_name, :phone, :email, :national_id, :role, :company_id, :branch_id, :password_hash)
            ');
            $stmt->execute([
                'full_name' => $fullName,
                'phone' => $phone,
                'email' => $email ?: null,
                'national_id' => $nationalId ?: null,
                'role' => 'staff',
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'password_hash' => $passwordHash,
            ]);

            $_SESSION['company_success'] = 'Staff member created successfully.';
            $this->redirect('/company/staff');
        } catch (\Exception $e) {
            $_SESSION['company_error'] = 'Error creating staff: ' . $e->getMessage();
            $this->redirect('/company/staff/create');
        }
    }

    public function editStaffForm(): void
    {
        $user = $this->requireCompanyAdmin();
        $companyId = (int)$user['company_id'];

        $staffId = (int)($_GET['id'] ?? 0);
        if (!$staffId) {
            $_SESSION['company_error'] = 'Invalid staff ID.';
            $this->redirect('/company/staff');
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id AND company_id = :cid AND role = \'staff\' LIMIT 1');
        $stmt->execute(['id' => $staffId, 'cid' => $companyId]);
        $staff = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$staff) {
            $_SESSION['company_error'] = 'Staff member not found or access denied.';
            $this->redirect('/company/staff');
            return;
        }

        $branches = Branch::findByCompany($companyId);

        $this->render('company/staff_form', [
            'title' => 'Edit Staff Member',
            'staff' => $staff,
            'branches' => $branches,
            'error' => $_SESSION['company_error'] ?? null,
        ]);

        unset($_SESSION['company_error']);
    }

    public function updateStaff(): void
    {
        $user = $this->requireCompanyAdmin();
        $companyId = (int)$user['company_id'];

        $staffId = (int)($_POST['staff_id'] ?? 0);
        if (!$staffId) {
            $_SESSION['company_error'] = 'Invalid staff ID.';
            $this->redirect('/company/staff');
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id AND company_id = :cid AND role = \'staff\' LIMIT 1');
        $stmt->execute(['id' => $staffId, 'cid' => $companyId]);
        $staff = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$staff) {
            $_SESSION['company_error'] = 'Staff member not found or access denied.';
            $this->redirect('/company/staff');
            return;
        }

        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $nationalId = trim($_POST['national_id'] ?? '');
        $branchId = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : null;

        if (empty($fullName) || empty($phone)) {
            $_SESSION['company_error'] = 'Full name and phone number are required.';
            $this->redirect('/company/staff/edit?id=' . $staffId);
            return;
        }

        if (!preg_match('/^\+?[0-9]{10,15}$/', $phone)) {
            $_SESSION['company_error'] = 'Invalid phone number format.';
            $this->redirect('/company/staff/edit?id=' . $staffId);
            return;
        }

        if ($branchId) {
            $branch = Branch::findById($branchId);
            if (!$branch || $branch['company_id'] != $companyId) {
                $_SESSION['company_error'] = 'Invalid branch selected.';
                $this->redirect('/company/staff/edit?id=' . $staffId);
                return;
            }
        }

        $updateData = [
            'full_name' => $fullName,
            'phone' => $phone,
            'email' => $email ?: null,
            'national_id' => $nationalId ?: null,
            'branch_id' => $branchId,
        ];

        $password = trim($_POST['password'] ?? '');
        if (!empty($password)) {
            if (strlen($password) < 6) {
                $_SESSION['company_error'] = 'Password must be at least 6 characters.';
                $this->redirect('/company/staff/edit?id=' . $staffId);
                return;
            }
            $updateData['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        try {
            User::update($staffId, $updateData);
            $_SESSION['company_success'] = 'Staff member updated successfully.';
            $this->redirect('/company/staff');
        } catch (\Exception $e) {
            $_SESSION['company_error'] = 'Error updating staff: ' . $e->getMessage();
            $this->redirect('/company/staff/edit?id=' . $staffId);
        }
    }

    public function toggleStaff(): void
    {
        $user = $this->requireCompanyAdmin();
        $companyId = (int)$user['company_id'];

        $staffId = (int)($_GET['id'] ?? 0);
        if (!$staffId) {
            $_SESSION['company_error'] = 'Invalid staff ID.';
            $this->redirect('/company/staff');
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id AND company_id = :cid AND role = \'staff\' LIMIT 1');
        $stmt->execute(['id' => $staffId, 'cid' => $companyId]);
        $staff = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$staff) {
            $_SESSION['company_error'] = 'Staff member not found or access denied.';
            $this->redirect('/company/staff');
            return;
        }

        try {
            User::toggleActive($staffId);
            $newStatus = $staff['is_active'] ? 'disabled' : 'enabled';
            $_SESSION['company_success'] = "Staff account {$newStatus} successfully.";
        } catch (\Exception $e) {
            $_SESSION['company_error'] = 'Error updating staff status.';
        }

        $this->redirect('/company/staff');
    }

    public function companyProfile(): void
    {
        $user = $this->requireCompanyAdmin();
        $companyId = (int)$user['company_id'];

        $company = Company::findById($companyId);
        if (!$company) {
            $_SESSION['error'] = 'Company not found.';
            $this->redirect('/dashboard');
            return;
        }

        $this->render('company/profile', [
            'title' => 'Company Profile',
            'company' => $company,
            'success' => $_SESSION['company_success'] ?? null,
            'error' => $_SESSION['company_error'] ?? null,
        ]);

        unset($_SESSION['company_success'], $_SESSION['company_error']);
    }

    public function updateCompanyProfile(): void
    {
        $user = $this->requireCompanyAdmin();
        $companyId = (int)$user['company_id'];

        $company = Company::findById($companyId);
        if (!$company) {
            $_SESSION['error'] = 'Company not found.';
            $this->redirect('/dashboard');
            return;
        }

        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if (empty($name)) {
            $_SESSION['company_error'] = 'Company name is required.';
            $this->redirect('/company/profile');
            return;
        }

        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['company_error'] = 'Invalid email address format.';
            $this->redirect('/company/profile');
            return;
        }

        try {
            Company::update($companyId, [
                'name' => $name,
                'phone' => $phone ?: null,
                'email' => $email ?: null,
                'address' => $address ?: null,
            ]);

            $_SESSION['company_success'] = 'Company profile updated successfully.';
            $this->redirect('/company/profile');
        } catch (\Exception $e) {
            $_SESSION['company_error'] = 'Error updating company: ' . $e->getMessage();
            $this->redirect('/company/profile');
        }
    }

    public function customers(): void
    {
        $user = $this->requireCompanyAdmin();
        $companyId = (int)$user['company_id'];

        $pdo = Database::connection();
        $stmt = $pdo->prepare('
            SELECT 
                u.id, u.full_name, u.phone, u.email,
                COUNT(sv.id) as voucher_count,
                SUM(CASE WHEN sv.status = \'redeemed\' THEN 1 ELSE 0 END) as redeemed_count,
                MAX(sv.created_at) as last_voucher_date
            FROM users u
            JOIN swap_vouchers sv ON sv.user_id = u.id
            JOIN branches b ON sv.branch_id = b.id
            WHERE b.company_id = :cid AND u.role = \'customer\'
            GROUP BY u.id, u.full_name, u.phone, u.email
            ORDER BY voucher_count DESC
        ');
        $stmt->execute(['cid' => $companyId]);
        $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->render('company/customers', [
            'title' => 'Company Customers',
            'customers' => $customers,
        ]);
    }
}
