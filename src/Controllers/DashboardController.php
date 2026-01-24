<?php

namespace App\Controllers;

use App\Config;
use App\Core\Database;
use App\Models\Voucher;
use App\Models\Company;
use App\Models\Branch;
use PDO;

class DashboardController extends BaseController
{
    public function index(): void
    {
        $user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
        
        // Redirect company admins to their company dashboard
        if ($user && $user['role'] === 'company_admin' && !empty($user['company_id'])) {
            $baseUrl = rtrim(Config::BASE_URL, '/');
            header('Location: ' . $baseUrl . '/company/dashboard');
            exit;
        }

        $pdo = Database::connection();

        // Simple stats: total vouchers, total used, total companies, total branches
        $stats = [
            'total_vouchers' => 0,
            'used_vouchers' => 0,
            'total_companies' => 0,
            'total_branches' => 0,
        ];

        $stats['total_vouchers'] = (int)$pdo->query('SELECT COUNT(*) FROM swap_vouchers')->fetchColumn();
        $stats['used_vouchers'] = (int)$pdo->query("SELECT COUNT(*) FROM swap_vouchers WHERE status = 'used'")->fetchColumn();
        $stats['total_companies'] = (int)$pdo->query('SELECT COUNT(*) FROM companies')->fetchColumn();
        $stats['total_branches'] = (int)$pdo->query('SELECT COUNT(*) FROM branches')->fetchColumn();

        $this->render('dashboard/index', [
            'title' => 'Dashboard',
            'user' => $user,
            'stats' => $stats,
        ]);
    }

    public function vouchers(): void
    {
        $user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
        $vouchers = Voucher::getAll(100);

        $this->render('dashboard/vouchers', [
            'title' => 'All Vouchers',
            'user' => $user,
            'vouchers' => $vouchers,
            'filter' => 'all',
        ]);
    }

    public function usedVouchers(): void
    {
        $user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
        $pdo = Database::connection();
        
        $stmt = $pdo->prepare('
            SELECT sv.*, 
                   u.full_name as customer_name, u.phone as customer_phone,
                   c.name as company_name,
                   ct.name as cylinder_type_name,
                   b1.name as source_branch_name,
                   b2.name as destination_branch_name
            FROM swap_vouchers sv
            LEFT JOIN users u ON sv.user_id = u.id
            LEFT JOIN companies c ON sv.company_id = c.id
            LEFT JOIN cylinder_types ct ON sv.cylinder_type_id = ct.id
            LEFT JOIN branches b1 ON sv.source_branch_id = b1.id
            LEFT JOIN branches b2 ON sv.redeemed_branch_id = b2.id
            WHERE sv.status = "used"
            ORDER BY sv.redeemed_at DESC
            LIMIT 100
        ');
        $stmt->execute();
        $vouchers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->render('dashboard/vouchers', [
            'title' => 'Used Vouchers',
            'user' => $user,
            'vouchers' => $vouchers,
            'filter' => 'used',
        ]);
    }

    public function companies(): void
    {
        $user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
        $pdo = Database::connection();
        
        $companies = Company::all();
        
        // Get branch count for each company
        foreach ($companies as &$company) {
            $stmt = $pdo->prepare('SELECT COUNT(*) as count FROM branches WHERE company_id = :id AND is_active = 1');
            $stmt->execute(['id' => $company['id']]);
            $company['branch_count'] = (int)$stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Get voucher count
            $stmt = $pdo->prepare('SELECT COUNT(*) as count FROM swap_vouchers WHERE company_id = :id');
            $stmt->execute(['id' => $company['id']]);
            $company['voucher_count'] = (int)$stmt->fetch(PDO::FETCH_ASSOC)['count'];
        }

        $this->render('dashboard/companies', [
            'title' => 'All Companies',
            'user' => $user,
            'companies' => $companies,
        ]);
    }

    public function branches(): void
    {
        $user = $_SESSION[Config::SESSION_USER_KEY] ?? null;
        $branches = Branch::all();
        
        $pdo = Database::connection();
        
        // Get stats for each branch
        foreach ($branches as &$branch) {
            // Count vouchers created at this branch
            $stmt = $pdo->prepare('SELECT COUNT(*) as count FROM swap_vouchers WHERE source_branch_id = :id');
            $stmt->execute(['id' => $branch['id']]);
            $branch['vouchers_created'] = (int)$stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Count vouchers redeemed at this branch
            $stmt = $pdo->prepare('SELECT COUNT(*) as count FROM swap_vouchers WHERE redeemed_branch_id = :id');
            $stmt->execute(['id' => $branch['id']]);
            $branch['vouchers_redeemed'] = (int)$stmt->fetch(PDO::FETCH_ASSOC)['count'];
        }

        $this->render('dashboard/branches', [
            'title' => 'All Branches',
            'user' => $user,
            'branches' => $branches,
        ]);
    }
}


