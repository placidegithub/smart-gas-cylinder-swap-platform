<?php
/**
 * Database Setup Script
 * Creates the database and imports the schema
 */

echo "<h2>Setting up database...</h2>";

try {
    // Connect to MySQL without specifying database
    $pdo = new PDO('mysql:host=127.0.0.1', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create database
    echo "<p>Creating database...</p>";
    $pdo->exec('CREATE DATABASE IF NOT EXISTS gas_swap_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    echo "<p style='color: green;'>✓ Database created successfully</p>";

    // Select database
    $pdo->exec('USE gas_swap_system');

    // Read and execute schema file
    echo "<p>Importing schema...</p>";
    $schema = file_get_contents(__DIR__ . '/database_schema.sql');

    // Execute the entire schema at once to handle foreign key constraints properly
    $pdo->exec($schema);

    echo "<p style='color: green;'>✓ Schema imported successfully</p>";
    echo "<p><a href='setup_sample_data.php'>Continue to setup sample data</a></p>";

} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
