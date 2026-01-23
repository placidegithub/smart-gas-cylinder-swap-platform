<?php
/**
 * Add cylinders to all branches that don't have any
 */

require_once __DIR__ . '/src/config.php';

$pdo = new PDO(
    'mysql:host=' . \App\Config::DB_HOST . ';dbname=' . \App\Config::DB_NAME,
    \App\Config::DB_USER,
    \App\Config::DB_PASS
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "=== Adding Cylinders to All Branches ===\n\n";

// Get all branches with their company info
$branches = $pdo->query('SELECT b.id, b.name, b.company_id FROM branches b ORDER BY b.id')->fetchAll(PDO::FETCH_ASSOC);
echo "Total branches: " . count($branches) . "\n";

// Get cylinder types per company
$types = $pdo->query('SELECT id, company_id, capacity_kg FROM cylinder_types ORDER BY company_id, id')->fetchAll(PDO::FETCH_ASSOC);
echo "Total cylinder types: " . count($types) . "\n";

// Group types by company
$typesByCompany = [];
foreach ($types as $t) {
    $typesByCompany[$t['company_id']][] = $t;
}

// Check existing cylinders
$existing = $pdo->query('SELECT COUNT(*) FROM cylinders')->fetchColumn();
echo "Existing cylinders: $existing\n\n";

// Add cylinders for each branch
$stmt = $pdo->prepare('INSERT INTO cylinders (company_id, cylinder_type_id, serial_number, current_branch_id, status) VALUES (?, ?, ?, ?, "in_branch")');

$added = 0;
$branchesUpdated = 0;

foreach ($branches as $b) {
    $companyId = $b['company_id'];
    if (!isset($typesByCompany[$companyId])) {
        echo "No cylinder types for company $companyId\n";
        continue;
    }
    
    // Check if this branch already has cylinders
    $check = $pdo->prepare('SELECT COUNT(*) FROM cylinders WHERE current_branch_id = ?');
    $check->execute([$b['id']]);
    $count = $check->fetchColumn();
    
    if ($count > 0) {
        continue; // Skip branches that already have cylinders
    }
    
    echo "Adding cylinders to: " . $b['name'] . " (Branch ID: " . $b['id'] . ")\n";
    $branchesUpdated++;
    
    // Add 5 cylinders of each type to this branch
    foreach ($typesByCompany[$companyId] as $type) {
        for ($i = 1; $i <= 5; $i++) {
            $serial = 'CYL-' . $companyId . '-' . $type['id'] . '-' . $b['id'] . '-' . str_pad($i, 3, '0', STR_PAD_LEFT);
            $stmt->execute([$companyId, $type['id'], $serial, $b['id']]);
            $added++;
        }
    }
}

echo "\n=== Summary ===\n";
echo "Branches updated: $branchesUpdated\n";
echo "Cylinders added: $added\n";

$total = $pdo->query('SELECT COUNT(*) FROM cylinders')->fetchColumn();
echo "Total cylinders now: $total\n";

echo "\nDone!\n";
