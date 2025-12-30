<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class CylinderType
{
    public static function findByCompany(int $companyId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM cylinder_types WHERE company_id = :company_id AND is_active = 1 ORDER BY capacity_kg');
        $stmt->execute(['company_id' => $companyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM cylinder_types WHERE id = :id AND is_active = 1 LIMIT 1');
        $stmt->execute(['id' => $id]);
        $type = $stmt->fetch(PDO::FETCH_ASSOC);
        return $type ?: null;
    }
}

