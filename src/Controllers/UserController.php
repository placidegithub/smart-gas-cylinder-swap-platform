<?php

namespace App\Controllers;

use App\Config;
use App\Core\Database;
use App\Models\User;
use App\Models\Company;
use PDO;

class UserController extends BaseController
{
    /**
     * Check if current user is platform admin
     */
    private function requirePlatformAdmin(): void
    {
        $user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
        if (!$user || $user['role'] !== 'platform_admin') {
            $_SESSION['error'] = 'Access denied. Only platform administrators can manage users.';
            $this->redirect('/dashboard');
        }
    }

    /**
     * Show user creation form
     */
    public function createForm(): void
    {
        $this->requirePlatformAdmin();
        
        $companies = Company::all();
        
        $this->render('users/create', [
            'title' => 'Create User Account',
            'companies' => $companies,
            'error' => $_SESSION['user_error'] ?? null,
            'success' => $_SESSION['user_success'] ?? null,
        ]);
        
        unset($_SESSION['user_error'], $_SESSION['user_success']);
    }

    /**
     * Create new user account
     */
    public function create(): void
    {
        $this->requirePlatformAdmin();
        
        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $nationalId = trim($_POST['national_id'] ?? '');
        $role = trim($_POST['role'] ?? 'staff');
        $companyId = !empty($_POST['company_id']) ? (int)$_POST['company_id'] : null;
        $password = trim($_POST['password'] ?? '');
        $confirmPassword = trim($_POST['confirm_password'] ?? '');

        // Validation
        if (empty($fullName) || empty($phone)) {
            $_SESSION['user_error'] = 'Full name and phone number are required.';
            $this->redirect('/users/create');
            return;
        }

        // Validate phone format
        if (!preg_match('/^\+?[0-9]{10,15}$/', $phone)) {
            $_SESSION['user_error'] = 'Invalid phone number format. Use format: +2507...';
            $this->redirect('/users/create');
            return;
        }

        // Validate email if provided
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['user_error'] = 'Invalid email address format.';
            $this->redirect('/users/create');
            return;
        }

        // Validate password
        if (empty($password)) {
            $_SESSION['user_error'] = 'Password is required.';
            $this->redirect('/users/create');
            return;
        }

        if (strlen($password) < 6) {
            $_SESSION['user_error'] = 'Password must be at least 6 characters long.';
            $this->redirect('/users/create');
            return;
        }

        if ($password !== $confirmPassword) {
            $_SESSION['user_error'] = 'Passwords do not match.';
            $this->redirect('/users/create');
            return;
        }

        // Validate role and company relationship
        if (in_array($role, ['staff', 'company_admin']) && !$companyId) {
            $_SESSION['user_error'] = 'Company is required for staff and company admin roles.';
            $this->redirect('/users/create');
            return;
        }

        if ($role === 'platform_admin' && $companyId) {
            $_SESSION['user_error'] = 'Platform admin should not be assigned to a company.';
            $this->redirect('/users/create');
            return;
        }

        $pdo = Database::connection();

        // Check if phone already exists
        $existingUser = User::findByPhone($phone);
        if ($existingUser) {
            $_SESSION['user_error'] = 'A user with this phone number already exists.';
            $this->redirect('/users/create');
            return;
        }

        // Check if email already exists (if provided)
        if ($email) {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => $email]);
            if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                $_SESSION['user_error'] = 'A user with this email address already exists.';
                $this->redirect('/users/create');
                return;
            }
        }

        // Check if national ID already exists (if provided)
        if ($nationalId) {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE national_id = :national_id LIMIT 1');
            $stmt->execute(['national_id' => $nationalId]);
            if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                $_SESSION['user_error'] = 'A user with this national ID already exists.';
                $this->redirect('/users/create');
                return;
            }
        }

        try {
            // Hash password
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            // Create user
            $userId = User::create([
                'full_name' => $fullName,
                'phone' => $phone,
                'email' => $email ?: null,
                'national_id' => $nationalId ?: null,
                'role' => $role,
                'company_id' => $companyId,
                'password_hash' => $passwordHash,
            ]);

            $_SESSION['user_success'] = "User account created successfully! User ID: {$userId}";
            $this->redirect('/users/create');
        } catch (\Exception $e) {
            $_SESSION['user_error'] = 'Error creating user: ' . $e->getMessage();
            $this->redirect('/users/create');
        }
    }

    /**
     * List system users (admin/staff only, not customers)
     */
    public function list(): void
    {
        $this->requirePlatformAdmin();
        
        $pdo = Database::connection();
        
        // Get system users (not customers)
        $stmt = $pdo->query("
            SELECT u.*, c.name as company_name
            FROM users u
            LEFT JOIN companies c ON u.company_id = c.id
            WHERE u.role != 'customer'
            ORDER BY u.role, u.created_at DESC
        ");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->render('users/list', [
            'title' => 'System Users',
            'users' => $users,
            'success' => $_SESSION['user_success'] ?? null,
            'error' => $_SESSION['user_error'] ?? null,
        ]);
        
        unset($_SESSION['user_success'], $_SESSION['user_error']);
    }

    /**
     * List customers only
     */
    public function customers(): void
    {
        $this->requirePlatformAdmin();
        
        $pdo = Database::connection();
        
        $stmt = $pdo->query("
            SELECT u.*, c.name as company_name,
                (SELECT COUNT(*) FROM swap_vouchers WHERE user_id = u.id) as voucher_count
            FROM users u
            LEFT JOIN companies c ON u.company_id = c.id
            WHERE u.role = 'customer'
            ORDER BY u.created_at DESC
        ");
        $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->render('users/customers', [
            'title' => 'Customers',
            'customers' => $customers,
        ]);
    }

    /**
     * Show edit user form
     */
    public function editForm(): void
    {
        $this->requirePlatformAdmin();
        
        $userId = (int)($_GET['id'] ?? 0);
        if (!$userId) {
            $_SESSION['user_error'] = 'Invalid user ID.';
            $this->redirect('/users/list');
            return;
        }

        $user = User::findByIdIncludingInactive($userId);
        if (!$user) {
            $_SESSION['user_error'] = 'User not found.';
            $this->redirect('/users/list');
            return;
        }

        // Cannot edit superadmin (first platform_admin, id=1)
        if ($user['id'] == 1 && $user['role'] === 'platform_admin') {
            $_SESSION['user_error'] = 'Cannot edit the super administrator account.';
            $this->redirect('/users/list');
            return;
        }

        $companies = Company::all();

        $this->render('users/edit', [
            'title' => 'Edit User',
            'editUser' => $user,
            'companies' => $companies,
            'error' => $_SESSION['user_error'] ?? null,
        ]);
        
        unset($_SESSION['user_error']);
    }

    /**
     * Update user
     */
    public function update(): void
    {
        $this->requirePlatformAdmin();
        
        $userId = (int)($_POST['user_id'] ?? 0);
        if (!$userId) {
            $_SESSION['user_error'] = 'Invalid user ID.';
            $this->redirect('/users/list');
            return;
        }

        $user = User::findByIdIncludingInactive($userId);
        if (!$user) {
            $_SESSION['user_error'] = 'User not found.';
            $this->redirect('/users/list');
            return;
        }

        // Cannot edit superadmin
        if ($user['id'] == 1 && $user['role'] === 'platform_admin') {
            $_SESSION['user_error'] = 'Cannot edit the super administrator account.';
            $this->redirect('/users/list');
            return;
        }

        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = trim($_POST['role'] ?? $user['role']);
        $companyId = !empty($_POST['company_id']) ? (int)$_POST['company_id'] : null;

        // Validation
        if (empty($fullName) || empty($phone)) {
            $_SESSION['user_error'] = 'Full name and phone number are required.';
            $this->redirect('/users/edit?id=' . $userId);
            return;
        }

        // Validate role and company
        if (in_array($role, ['staff', 'company_admin']) && !$companyId) {
            $_SESSION['user_error'] = 'Company is required for staff and company admin roles.';
            $this->redirect('/users/edit?id=' . $userId);
            return;
        }

        if ($role === 'platform_admin') {
            $companyId = null;
        }

        $updateData = [
            'full_name' => $fullName,
            'phone' => $phone,
            'email' => $email ?: null,
            'role' => $role,
            'company_id' => $companyId,
        ];

        // Update password if provided
        $password = trim($_POST['password'] ?? '');
        if (!empty($password)) {
            if (strlen($password) < 6) {
                $_SESSION['user_error'] = 'Password must be at least 6 characters.';
                $this->redirect('/users/edit?id=' . $userId);
                return;
            }
            $updateData['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        try {
            User::update($userId, $updateData);
            $_SESSION['user_success'] = 'User updated successfully.';
            $this->redirect('/users/list');
        } catch (\Exception $e) {
            $_SESSION['user_error'] = 'Error updating user: ' . $e->getMessage();
            $this->redirect('/users/edit?id=' . $userId);
        }
    }

    /**
     * Toggle user active status
     */
    public function toggleStatus(): void
    {
        $this->requirePlatformAdmin();
        
        $userId = (int)($_GET['id'] ?? 0);
        if (!$userId) {
            $_SESSION['user_error'] = 'Invalid user ID.';
            $this->redirect('/users/list');
            return;
        }

        $user = User::findByIdIncludingInactive($userId);
        if (!$user) {
            $_SESSION['user_error'] = 'User not found.';
            $this->redirect('/users/list');
            return;
        }

        // Cannot disable superadmin
        if ($user['id'] == 1 && $user['role'] === 'platform_admin') {
            $_SESSION['user_error'] = 'Cannot disable the super administrator account.';
            $this->redirect('/users/list');
            return;
        }

        try {
            User::toggleActive($userId);
            $newStatus = $user['is_active'] ? 'disabled' : 'enabled';
            $_SESSION['user_success'] = "User account {$newStatus} successfully.";
        } catch (\Exception $e) {
            $_SESSION['user_error'] = 'Error updating user status.';
        }

        $this->redirect('/users/list');
    }

    /**
     * Change user role
     */
    public function changeRole(): void
    {
        $this->requirePlatformAdmin();
        
        $userId = (int)($_POST['user_id'] ?? 0);
        $newRole = trim($_POST['role'] ?? '');
        
        if (!$userId || !$newRole) {
            $_SESSION['user_error'] = 'Invalid request.';
            $this->redirect('/users/list');
            return;
        }

        $user = User::findByIdIncludingInactive($userId);
        if (!$user) {
            $_SESSION['user_error'] = 'User not found.';
            $this->redirect('/users/list');
            return;
        }

        // Cannot change superadmin role
        if ($user['id'] == 1 && $user['role'] === 'platform_admin') {
            $_SESSION['user_error'] = 'Cannot change the super administrator role.';
            $this->redirect('/users/list');
            return;
        }

        $validRoles = ['platform_admin', 'company_admin', 'staff'];
        if (!in_array($newRole, $validRoles)) {
            $_SESSION['user_error'] = 'Invalid role selected.';
            $this->redirect('/users/list');
            return;
        }

        try {
            $updateData = ['role' => $newRole];
            
            // Clear company if becoming platform_admin
            if ($newRole === 'platform_admin') {
                $updateData['company_id'] = null;
            }
            
            User::update($userId, $updateData);
            $_SESSION['user_success'] = 'User role changed to ' . ucfirst(str_replace('_', ' ', $newRole)) . '.';
        } catch (\Exception $e) {
            $_SESSION['user_error'] = 'Error changing user role.';
        }

        $this->redirect('/users/list');
    }
}

