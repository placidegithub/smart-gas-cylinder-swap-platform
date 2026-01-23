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

    public static function findByIdIncludingInactive(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM branches WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $branch = $stmt->fetch(PDO::FETCH_ASSOC);
        return $branch ?: null;
    }

    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('
            INSERT INTO branches (company_id, name, district, address, phone, is_active)
            VALUES (:company_id, :name, :district, :address, :phone, :is_active)
        ');
        $stmt->execute([
            'company_id' => $data['company_id'],
            'name' => $data['name'],
            'district' => $data['district'],
            'address' => $data['address'] ?? null,
            'phone' => $data['phone'] ?? null,
            'is_active' => $data['is_active'] ?? 1,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $pdo = Database::connection();
        
        $fields = [];
        $params = ['id' => $id];
        
        foreach ($data as $key => $value) {
            $fields[] = "$key = :$key";
            $params[$key] = $value;
        }
        
        if (empty($fields)) {
            return false;
        }
        
        $sql = 'UPDATE branches SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public static function delete(int $id): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE branches SET is_active = 0 WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public static function allByCompanyIncludingInactive(int $companyId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM branches WHERE company_id = :company_id ORDER BY district, name');
        $stmt->execute(['company_id' => $companyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

