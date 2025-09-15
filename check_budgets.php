<?php
require_once 'config/database.php';

try {
    $pdo = getDB();
    
    // Check budgets table
    $stmt = $pdo->query("SELECT * FROM budgets");
    $budgets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Budgets table:\n";
    print_r($budgets);
    
    // Check funding sources
    $stmt = $pdo->query("SELECT * FROM funding_sources");
    $fundingSources = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "\nFunding sources table:\n";
    print_r($fundingSources);
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
