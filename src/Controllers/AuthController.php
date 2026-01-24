<?php

namespace App\Controllers;

use App\Config;
use App\Core\Database;
use PDO;

class AuthController extends BaseController
{
    public function loginForm(): void
    {
        // If already logged in, go to dashboard
        if (!empty($_SESSION[Config::SESSION_USER_KEY])) {
            $this->redirect('/dashboard');
        }

        $this->render('auth/login', [
            'title' => 'Staff Login',
            'error' => $_SESSION['auth_error'] ?? null,
        ]);

        unset($_SESSION['auth_error']);
    }

    public function login(): void
    {
        $identifier = trim($_POST['phone'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if ($identifier === '' || $password === '') {
            $_SESSION['auth_error'] = 'Phone/Email and password are required.';
            $this->redirect('/login');
        }

        $pdo = Database::connection();

        // Support both phone and email login
        $stmt = $pdo->prepare('SELECT * FROM users WHERE (phone = :identifier OR email = :identifier) AND is_active = 1 LIMIT 1');
        $stmt->execute(['identifier' => $identifier]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $_SESSION['auth_error'] = 'Invalid credentials.';
            $this->redirect('/login');
        }

        // For development, allow a fixed password for the platform admin if password_hash is placeholder
        $passwordHash = $user['password_hash'] ?? '';

        $valid = false;
        if ($passwordHash && $passwordHash !== '$2y$10$example_hash_here') {
            $valid = password_verify($password, $passwordHash);
        } else {
            // Fallback: default password for demo admin user
            $valid = ($password === 'Admin@123');
        }

        if (!$valid) {
            $_SESSION['auth_error'] = 'Invalid credentials.';
            $this->redirect('/login');
        }

        $_SESSION[Config::SESSION_USER_KEY] = [
            'id' => $user['id'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
            'company_id' => $user['company_id'],
        ];

        $this->redirect('/dashboard');
    }

    public function logout(): void
    {
        unset($_SESSION[Config::SESSION_USER_KEY]);
        session_regenerate_id(true);
        $this->redirect('/login');
    }
}


