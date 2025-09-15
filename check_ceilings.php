<?php
require_once 'config/database.php';

try {
    $pdo = getDB();
    
    // Check daily_ceilings table
    $stmt = $pdo->query("SELECT * FROM daily_ceilings");
    $ceilings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Daily ceilings:\n";
    print_r($ceilings);
    
    // Check if we need to create a ceiling
    if (empty($ceilings)) {
        echo "\nNo ceilings found. Creating one...\n";
        $insertStmt = $pdo->prepare("INSERT INTO daily_ceilings (budget_id, amount_limit, date_set) VALUES (?, ?, CURDATE())");
        $insertStmt->execute([9, 50000.00]);
        echo "Created ceiling for budget_id 9\n";
        
        // Check again
        $stmt = $pdo->query("SELECT * FROM daily_ceilings");
        $ceilings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Daily ceilings after creation:\n";
        print_r($ceilings);
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
