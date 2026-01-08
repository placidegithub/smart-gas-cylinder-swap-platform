<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Voucher
{
    public static function create(array $data): string
    {
        $pdo = Database::connection();
        $voucherId = self::generateUUID();
        
        // Get current database time and calculate expiration date
        // Using database time ensures consistency and avoids timezone issues
        $dbTimeResult = $pdo->query('SELECT NOW() as db_now, DATE_ADD(NOW(), INTERVAL 30 DAY) as expires_at')->fetch(PDO::FETCH_ASSOC);
        $expiresAt = $dbTimeResult['expires_at'];
        
        // Insert with the calculated expiration date
        $stmt = $pdo->prepare('
            INSERT INTO swap_vouchers (
                id, user_id, company_id, cylinder_type_id, source_branch_id,
                deposited_cylinder_id, qr_code_data, status, expires_at, created_by_user_id
            ) VALUES (
                :id, :user_id, :company_id, :cylinder_type_id, :source_branch_id,
                :deposited_cylinder_id, :qr_code_data, :status, :expires_at, :created_by_user_id
            )
        ');
        
        $stmt->execute([
            'id' => $voucherId,
            'user_id' => $data['user_id'],
            'company_id' => $data['company_id'],
            'cylinder_type_id' => $data['cylinder_type_id'],
            'source_branch_id' => $data['source_branch_id'],
            'deposited_cylinder_id' => $data['deposited_cylinder_id'],
            'qr_code_data' => $voucherId,
            'status' => 'created',
            'expires_at' => $expiresAt,
            'created_by_user_id' => $data['created_by_user_id'],
        ]);
        
        return $voucherId;
    }

    public static function findById(string $voucherId): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('
            SELECT sv.*, 
                   u.full_name as customer_name, u.phone as customer_phone,
                   c.name as company_name,
                   ct.name as cylinder_type_name, ct.capacity_kg,
                   b1.name as source_branch_name, b1.district as source_district,
                   b2.name as destination_branch_name
            FROM swap_vouchers sv
            LEFT JOIN users u ON sv.user_id = u.id
            LEFT JOIN companies c ON sv.company_id = c.id
            LEFT JOIN cylinder_types ct ON sv.cylinder_type_id = ct.id
            LEFT JOIN branches b1 ON sv.source_branch_id = b1.id
            LEFT JOIN branches b2 ON sv.redeemed_branch_id = b2.id
            WHERE sv.id = :id
        ');
        $stmt->execute(['id' => $voucherId]);
        $voucher = $stmt->fetch(PDO::FETCH_ASSOC);
        return $voucher ?: null;
    }

    public static function redeem(string $voucherId, int $branchId, int $cylinderId, int $staffId): bool
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        
        try {
            // Update voucher
            $stmt = $pdo->prepare('
                UPDATE swap_vouchers 
                SET status = "used", 
                    redeemed_at = NOW(),
                    redeemed_branch_id = :branch_id,
                    redeemed_cylinder_id = :cylinder_id
                WHERE id = :id AND status = "created"
            ');
            $stmt->execute([
                'id' => $voucherId,
                'branch_id' => $branchId,
                'cylinder_id' => $cylinderId,
            ]);
            
            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                return false;
            }
            
            // Record transaction
            $voucher = self::findById($voucherId);
            $stmt = $pdo->prepare('
                INSERT INTO swap_transactions 
                (swap_voucher_id, action, branch_id, cylinder_id, user_id, performed_by_user_id)
                VALUES (:voucher_id, "redemption", :branch_id, :cylinder_id, :user_id, :staff_id)
            ');
            $stmt->execute([
                'voucher_id' => $voucherId,
                'branch_id' => $branchId,
                'cylinder_id' => $cylinderId,
                'user_id' => $voucher['user_id'],
                'staff_id' => $staffId,
            ]);
            
            $pdo->commit();
            return true;
        } catch (\Exception $e) {
            $pdo->rollBack();
            return false;
        }
    }

    public static function recordDeposit(string $voucherId, int $branchId, int $cylinderId, int $userId, int $staffId): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('
            INSERT INTO swap_transactions 
            (swap_voucher_id, action, branch_id, cylinder_id, user_id, performed_by_user_id)
            VALUES (:voucher_id, "deposit", :branch_id, :cylinder_id, :user_id, :staff_id)
        ');
        return $stmt->execute([
            'voucher_id' => $voucherId,
            'branch_id' => $branchId,
            'cylinder_id' => $cylinderId,
            'user_id' => $userId,
            'staff_id' => $staffId,
        ]);
    }

    public static function getAll(int $limit = 50): array
    {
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
            ORDER BY sv.created_at DESC
            LIMIT :limit
        ');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getStats(): array
    {
        $pdo = Database::connection();
        
        $total = $pdo->query('SELECT COUNT(*) as count FROM swap_vouchers')->fetch(PDO::FETCH_ASSOC);
        $used = $pdo->query('SELECT COUNT(*) as count FROM swap_vouchers WHERE status = "used"')->fetch(PDO::FETCH_ASSOC);
        $active = $pdo->query('SELECT COUNT(*) as count FROM swap_vouchers WHERE status = "created"')->fetch(PDO::FETCH_ASSOC);
        
        return [
            'total' => (int) $total['count'],
            'used' => (int) $used['count'],
            'active' => (int) $active['count'],
        ];
    }

    private static function generateUUID(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}

