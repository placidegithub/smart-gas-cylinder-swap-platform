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
     * List all users
     */
    public function list(): void
    {
        $this->requirePlatformAdmin();
        
        $pdo = Database::connection();
        
        $stmt = $pdo->query('
            SELECT u.*, c.name as company_name
            FROM users u
            LEFT JOIN companies c ON u.company_id = c.id
            ORDER BY u.created_at DESC
        ');
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->render('users/list', [
            'title' => 'All Users',
            'users' => $users,
        ]);
    }
}

