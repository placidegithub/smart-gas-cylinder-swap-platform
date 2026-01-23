<?php
require_once __DIR__ . '/src/config.php';

$pdo = new PDO(
    'mysql:host=' . \App\Config::DB_HOST . ';dbname=' . \App\Config::DB_NAME,
    \App\Config::DB_USER,
    \App\Config::DB_PASS
);

echo "=== Active Vouchers ===\n\n";

$stmt = $pdo->query("
    SELECT v.id, v.cylinder_type_id, v.company_id, v.status, 
           ct.name as type_name, c.name as company_name 
    FROM swap_vouchers v 
    JOIN cylinder_types ct ON v.cylinder_type_id = ct.id 
    JOIN companies c ON v.company_id = c.id 
    WHERE v.status = 'active' 
    ORDER BY v.created_at DESC 
    LIMIT 10
");

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo substr($row['id'], 0, 8) . " - Type ID: " . $row['cylinder_type_id'] 
         . " (" . $row['type_name'] . ") - Company: " . $row['company_name'] . "\n";
}

echo "\n=== Cylinder availability by branch for Jibu Gas ===\n\n";

$stmt2 = $pdo->query("
    SELECT b.id, b.name, ct.id as type_id, ct.name as type_name,
           (SELECT COUNT(*) FROM cylinders WHERE current_branch_id = b.id AND cylinder_type_id = ct.id AND status = 'in_branch') as available
    FROM branches b
    JOIN cylinder_types ct ON ct.company_id = b.company_id
    WHERE b.company_id = 7
    ORDER BY b.id, ct.id
");

while ($row = $stmt2->fetch(PDO::FETCH_ASSOC)) {
    echo "Branch " . $row['id'] . " (" . $row['name'] . ") - Type " . $row['type_id'] 
         . " (" . $row['type_name'] . "): " . $row['available'] . " available\n";
}
