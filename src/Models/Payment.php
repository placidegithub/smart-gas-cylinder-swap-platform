<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Payment
{
    /**
     * Create a new payment record
     */
    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('
            INSERT INTO payments (
                swap_voucher_id, user_id, cylinder_type_id, amount,
                payment_status, customer_phone, created_by_user_id, notes
            ) VALUES (
                :voucher_id, :user_id, :cylinder_type_id, :amount,
                :status, :phone, :created_by, :notes
            )
        ');
        
        $stmt->execute([
            'voucher_id' => $data['swap_voucher_id'],
            'user_id' => $data['user_id'],
            'cylinder_type_id' => $data['cylinder_type_id'],
            'amount' => $data['amount'],
            'status' => $data['payment_status'] ?? 'pending',
            'phone' => $data['customer_phone'],
            'created_by' => $data['created_by_user_id'],
            'notes' => $data['notes'] ?? null,
        ]);
        
        return (int) $pdo->lastInsertId();
    }

    /**
     * Find payment by ID
     */
    public static function findById(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('
            SELECT p.*, 
                   sv.id as voucher_id,
                   u.full_name as customer_name, u.phone as customer_phone,
                   ct.name as cylinder_type_name, ct.capacity_kg,
                   c.name as company_name,
                   creator.full_name as created_by_name
            FROM payments p
            LEFT JOIN swap_vouchers sv ON p.swap_voucher_id = sv.id
            LEFT JOIN users u ON p.user_id = u.id
            LEFT JOIN cylinder_types ct ON p.cylinder_type_id = ct.id
            LEFT JOIN companies c ON sv.company_id = c.id
            LEFT JOIN users creator ON p.created_by_user_id = creator.id
            WHERE p.id = :id
        ');
        $stmt->execute(['id' => $id]);
        $payment = $stmt->fetch(PDO::FETCH_ASSOC);
        return $payment ?: null;
    }

    /**
     * Find payment by voucher ID
     */
    public static function findByVoucherId(string $voucherId): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('
            SELECT p.*, 
                   u.full_name as customer_name, u.phone as customer_phone,
                   ct.name as cylinder_type_name, ct.capacity_kg
            FROM payments p
            LEFT JOIN users u ON p.user_id = u.id
            LEFT JOIN cylinder_types ct ON p.cylinder_type_id = ct.id
            WHERE p.swap_voucher_id = :voucher_id
            ORDER BY p.created_at DESC
            LIMIT 1
        ');
        $stmt->execute(['voucher_id' => $voucherId]);
        $payment = $stmt->fetch(PDO::FETCH_ASSOC);
        return $payment ?: null;
    }

    /**
     * Update payment status and details
     */
    public static function update(int $id, array $data): bool
    {
        $pdo = Database::connection();
        
        $updates = [];
        $params = ['id' => $id];
        
        if (isset($data['payment_status'])) {
            $updates[] = 'payment_status = :status';
            $params['status'] = $data['payment_status'];
        }
        
        if (isset($data['hdev_payment_id'])) {
            $updates[] = 'hdev_payment_id = :hdev_id';
            $params['hdev_id'] = $data['hdev_payment_id'];
        }
        
        if (isset($data['payment_url'])) {
            $updates[] = 'payment_url = :url';
            $params['url'] = $data['payment_url'];
        }
        
        if (isset($data['provider_response'])) {
            $updates[] = 'provider_response = :response';
            $params['response'] = $data['provider_response'];
        }
        
        if (isset($data['initiated_at'])) {
            $updates[] = 'initiated_at = :initiated_at';
            $params['initiated_at'] = $data['initiated_at'];
        }
        
        if (isset($data['completed_at'])) {
            $updates[] = 'completed_at = :completed_at';
            $params['completed_at'] = $data['completed_at'];
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $sql = 'UPDATE payments SET ' . implode(', ', $updates) . ' WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Get all payments with filters
     */
    public static function getAll(?string $status = null, int $limit = 100): array
    {
        $pdo = Database::connection();
        
        $sql = '
            SELECT p.*, 
                   sv.id as voucher_id,
                   u.full_name as customer_name, u.phone as customer_phone,
                   ct.name as cylinder_type_name, ct.capacity_kg,
                   c.name as company_name,
                   creator.full_name as created_by_name
            FROM payments p
            LEFT JOIN swap_vouchers sv ON p.swap_voucher_id = sv.id
            LEFT JOIN users u ON p.user_id = u.id
            LEFT JOIN cylinder_types ct ON p.cylinder_type_id = ct.id
            LEFT JOIN companies c ON sv.company_id = c.id
            LEFT JOIN users creator ON p.created_by_user_id = creator.id
        ';
        
        $params = [];
        if ($status) {
            $sql .= ' WHERE p.payment_status = :status';
            $params['status'] = $status;
        }
        
        $sql .= ' ORDER BY p.created_at DESC LIMIT :limit';
        $params['limit'] = $limit;
        
        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get payment statistics
     */
    public static function getStats(): array
    {
        $pdo = Database::connection();
        
        $total = $pdo->query('SELECT COUNT(*) as count FROM payments')->fetch(PDO::FETCH_ASSOC);
        $completed = $pdo->query("SELECT COUNT(*) as count FROM payments WHERE payment_status = 'completed'")->fetch(PDO::FETCH_ASSOC);
        $pending = $pdo->query("SELECT COUNT(*) as count FROM payments WHERE payment_status IN ('pending', 'initiated')")->fetch(PDO::FETCH_ASSOC);
        $totalAmount = $pdo->query("SELECT SUM(amount) as total FROM payments WHERE payment_status = 'completed'")->fetch(PDO::FETCH_ASSOC);
        
        return [
            'total' => (int) $total['count'],
            'completed' => (int) $completed['count'],
            'pending' => (int) $pending['count'],
            'total_amount' => (float) ($totalAmount['total'] ?? 0),
        ];
    }

    /**
     * Get payments filtered by company ID
     */
    public static function getByCompany(int $companyId, ?string $status = null, int $limit = 100): array
    {
        $pdo = Database::connection();
        
        $sql = '
            SELECT p.*, 
                   sv.id as voucher_id,
                   u.full_name as customer_name, u.phone as customer_phone,
                   ct.name as cylinder_type_name, ct.capacity_kg,
                   c.name as company_name,
                   b.name as branch_name,
                   creator.full_name as created_by_name
            FROM payments p
            LEFT JOIN swap_vouchers sv ON p.swap_voucher_id = sv.id
            LEFT JOIN branches b ON sv.source_branch_id = b.id
            LEFT JOIN users u ON p.user_id = u.id
            LEFT JOIN cylinder_types ct ON p.cylinder_type_id = ct.id
            LEFT JOIN companies c ON sv.company_id = c.id
            LEFT JOIN users creator ON p.created_by_user_id = creator.id
            WHERE b.company_id = :company_id
        ';
        
        $params = ['company_id' => $companyId];
        if ($status) {
            $sql .= ' AND p.payment_status = :status';
            $params['status'] = $status;
        }
        
        $sql .= ' ORDER BY p.created_at DESC LIMIT :limit';
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':company_id', $companyId, PDO::PARAM_INT);
        if ($status) {
            $stmt->bindValue(':status', $status, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get payment statistics for a specific company
     */
    public static function getStatsByCompany(int $companyId): array
    {
        $pdo = Database::connection();
        
        $sql = '
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN p.payment_status = \'completed\' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN p.payment_status IN (\'pending\', \'initiated\') THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN p.payment_status = \'completed\' THEN p.amount ELSE 0 END) as total_amount
            FROM payments p
            JOIN swap_vouchers sv ON p.swap_voucher_id = sv.id
            JOIN branches b ON sv.source_branch_id = b.id
            WHERE b.company_id = :company_id
        ';
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['company_id' => $companyId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return [
            'total' => (int) ($result['total'] ?? 0),
            'completed' => (int) ($result['completed'] ?? 0),
            'pending' => (int) ($result['pending'] ?? 0),
            'total_amount' => (float) ($result['total_amount'] ?? 0),
        ];
    }
}

