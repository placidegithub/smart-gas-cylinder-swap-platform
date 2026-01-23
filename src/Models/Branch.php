<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Branch
{
    public static function findByCompany(int $companyId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM branches WHERE company_id = :company_id AND is_active = 1 ORDER BY district, name');
        $stmt->execute(['company_id' => $companyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function findByCompanyAndDistrict(int $companyId, string $district): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM branches WHERE company_id = :company_id AND district = :district AND is_active = 1 ORDER BY name');
        $stmt->execute(['company_id' => $companyId, 'district' => $district]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM branches WHERE id = :id AND is_active = 1 LIMIT 1');
        $stmt->execute(['id' => $id]);
        $branch = $stmt->fetch(PDO::FETCH_ASSOC);
        return $branch ?: null;
    }

    public static function all(): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->query('SELECT b.*, c.name as company_name FROM branches b JOIN companies c ON b.company_id = c.id WHERE b.is_active = 1 ORDER BY c.name, b.name');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

