<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class User
{
    public static function findByPhone(string $phone): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE phone = :phone AND is_active = 1 LIMIT 1');
        $stmt->execute(['phone' => $phone]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id AND is_active = 1 LIMIT 1');
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('
            INSERT INTO users (full_name, phone, email, national_id, role, company_id, password_hash)
            VALUES (:full_name, :phone, :email, :national_id, :role, :company_id, :password_hash)
        ');
        $stmt->execute([
            'full_name' => $data['full_name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'national_id' => $data['national_id'] ?? null,
            'role' => $data['role'] ?? 'customer',
            'company_id' => $data['company_id'] ?? null,
            'password_hash' => $data['password_hash'] ?? null,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function getOrCreateByPhone(string $phone, string $name = null): array
    {
        $user = self::findByPhone($phone);
        if ($user) {
            return $user;
        }

        $userId = self::create([
            'full_name' => $name ?? 'Customer',
            'phone' => $phone,
            'role' => 'customer',
        ]);

        return self::findById($userId);
    }

    public static function findByIdIncludingInactive(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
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
        
        $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public static function toggleActive(int $id): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE users SET is_active = NOT is_active WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}

