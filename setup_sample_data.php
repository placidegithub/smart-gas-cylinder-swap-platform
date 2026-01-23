<?php
/**
 * Setup Sample Data Script
 * 
 * Run this script once to populate the database with sample cylinders
 * so you can test voucher creation and redemption.
 * 
 * Usage: Open in browser or run: php setup_sample_data.php
 */

require_once __DIR__ . '/src/bootstrap.php';

use App\Core\Database;
use App\Models\Cylinder;

$pdo = Database::connection();

echo "<h2>Setting up sample data...</h2>";

try {
    $pdo->beginTransaction();

    // Get all branches and cylinder types
    $branches = $pdo->query('SELECT id, company_id FROM branches')->fetchAll(PDO::FETCH_ASSOC);
    $cylinderTypes = $pdo->query('SELECT id, company_id FROM cylinder_types')->fetchAll(PDO::FETCH_ASSOC);

    $cylinderCount = 0;

    // Create 5 cylinders per branch per cylinder type
    foreach ($branches as $branch) {
        foreach ($cylinderTypes as $type) {
            if ($type['company_id'] == $branch['company_id']) {
                // Create 5 cylinders of this type at this branch
                for ($i = 1; $i <= 5; $i++) {
                    // Get company code for serial number prefix
                    $companyStmt = $pdo->prepare('SELECT code FROM companies WHERE id = ?');
                    $companyStmt->execute([$branch['company_id']]);
                    $company = $companyStmt->fetch(PDO::FETCH_ASSOC);
                    $companyCode = $company ? substr(strtoupper($company['code']), 0, 3) : 'CMP';
                    
                    $serialNumber = sprintf(
                        '%s-T%d-B%d-%04d',
                        $companyCode,
                        $type['id'],
                        $branch['id'],
                        $cylinderCount + $i
                    );

                    Cylinder::create([
                        'company_id' => $branch['company_id'],
                        'cylinder_type_id' => $type['id'],
                        'serial_number' => $serialNumber,
                        'current_branch_id' => $branch['id'],
                        'status' => 'in_branch',
                    ]);

                    $cylinderCount++;
                }
            }
        }
    }

    $pdo->commit();

    echo "<p style='color: green;'>✓ Successfully created {$cylinderCount} sample cylinders!</p>";
    echo "<p><a href='index.php'>Go to Login Page</a></p>";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "<p style='color: red;'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

