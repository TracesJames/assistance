<?php
require_once 'config/database.php';

try {
    $pdo = getDB();
    
    // Check assistance_requests table structure
    $stmt = $pdo->query("SHOW CREATE TABLE assistance_requests");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "assistance_requests table structure:\n";
    echo $result['Create Table'] . "\n\n";
    
    // Check budgets table structure
    $stmt = $pdo->query("SHOW CREATE TABLE budgets");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "budgets table structure:\n";
    echo $result['Create Table'] . "\n\n";
    
    // Try to insert a test record manually
    echo "Testing manual insert...\n";
    $testStmt = $pdo->prepare("INSERT INTO assistance_requests (request_number, beneficiary_name, assistance_type_id, budget_id, amount, status, date_requested) VALUES (?, ?, ?, ?, ?, ?, CURDATE())");
    $testResult = $testStmt->execute(['TEST-001', 'Test User', 1, 9, 1000, 'Pending']);
    echo "Manual insert result: " . ($testResult ? 'SUCCESS' : 'FAILED') . "\n";
    
    if ($testResult) {
        // Clean up test record
        $pdo->prepare("DELETE FROM assistance_requests WHERE request_number = 'TEST-001'")->execute();
        echo "Test record cleaned up.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Error code: " . $e->getCode() . "\n";
}
?>
