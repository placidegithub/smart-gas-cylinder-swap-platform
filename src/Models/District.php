<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class District
{
    /**
     * Get all districts
     */
    public static function all(): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->query('SELECT * FROM districts WHERE is_active = 1 ORDER BY province, name');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get districts by province
     */
    public static function findByProvince(string $province): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM districts WHERE province = :province AND is_active = 1 ORDER BY name');
        $stmt->execute(['province' => $province]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find district by name
     */
    public static function findByName(string $name): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM districts WHERE name = :name AND is_active = 1 LIMIT 1');
        $stmt->execute(['name' => $name]);
        $district = $stmt->fetch(PDO::FETCH_ASSOC);
        return $district ?: null;
    }

    /**
     * Find district by ID
     */
    public static function findById(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM districts WHERE id = :id AND is_active = 1 LIMIT 1');
        $stmt->execute(['id' => $id]);
        $district = $stmt->fetch(PDO::FETCH_ASSOC);
        return $district ?: null;
    }

    /**
     * Get all provinces
     */
    public static function getProvinces(): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->query('SELECT DISTINCT province FROM districts WHERE is_active = 1 ORDER BY province');
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Get branches in a specific district
     */
    public static function getBranchesInDistrict(string $districtName): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('
            SELECT b.*, c.name as company_name 
            FROM branches b 
            JOIN companies c ON b.company_id = c.id 
            WHERE b.district = :district AND b.is_active = 1 
            ORDER BY c.name, b.name
        ');
        $stmt->execute(['district' => $districtName]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

