<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Cylinder
{
    public static function findAvailableAtBranch(int $branchId, int $cylinderTypeId): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('
            SELECT c.* 
            FROM cylinders c
            WHERE c.current_branch_id = :branch_id 
              AND c.cylinder_type_id = :cylinder_type_id
              AND c.status = "in_branch"
            LIMIT 1
        ');
        $stmt->execute([
            'branch_id' => $branchId,
            'cylinder_type_id' => $cylinderTypeId,
        ]);
        $cylinder = $stmt->fetch(PDO::FETCH_ASSOC);
        return $cylinder ?: null;
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM cylinders WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $cylinder = $stmt->fetch(PDO::FETCH_ASSOC);
        return $cylinder ?: null;
    }

    public static function findBySerial(string $serialNumber, int $companyId): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('
            SELECT c.* 
            FROM cylinders c
            WHERE c.serial_number = :serial_number 
              AND c.company_id = :company_id
            LIMIT 1
        ');
        $stmt->execute([
            'serial_number' => $serialNumber,
            'company_id' => $companyId,
        ]);
        $cylinder = $stmt->fetch(PDO::FETCH_ASSOC);
        return $cylinder ?: null;
    }

    public static function updateStatus(int $id, string $status, ?int $branchId = null): bool
    {
        $pdo = Database::connection();
        $sql = 'UPDATE cylinders SET status = :status';
        $params = ['id' => $id, 'status' => $status];
        
        if ($branchId !== null) {
            $sql .= ', current_branch_id = :branch_id';
            $params['branch_id'] = $branchId;
        }
        
        $sql .= ' WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('
            INSERT INTO cylinders (company_id, cylinder_type_id, serial_number, current_branch_id, status)
            VALUES (:company_id, :cylinder_type_id, :serial_number, :current_branch_id, :status)
        ');
        $stmt->execute([
            'company_id' => $data['company_id'],
            'cylinder_type_id' => $data['cylinder_type_id'],
            'serial_number' => $data['serial_number'],
            'current_branch_id' => $data['current_branch_id'] ?? null,
            'status' => $data['status'] ?? 'in_branch',
        ]);
        return (int) $pdo->lastInsertId();
    }
}

