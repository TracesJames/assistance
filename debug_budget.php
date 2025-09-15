<?php
require_once 'config/database.php';

try {
    $pdo = getDB();
    
    // Test the budget selection logic
    $budgetStmt = $pdo->prepare("SELECT budget_id FROM budgets WHERE total_amount > used_amount ORDER BY budget_id LIMIT 1");
    $budgetStmt->execute();
    $budget = $budgetStmt->fetch(PDO::FETCH_ASSOC);
    
    echo "Selected budget_id: " . ($budget ? $budget['budget_id'] : 'NULL') . "\n";
    
    // Check if this budget_id exists
    if ($budget) {
        $checkStmt = $pdo->prepare("SELECT * FROM budgets WHERE budget_id = ?");
        $checkStmt->execute([$budget['budget_id']]);
        $checkResult = $checkStmt->fetch(PDO::FETCH_ASSOC);
        echo "Budget exists: " . ($checkResult ? 'YES' : 'NO') . "\n";
        if ($checkResult) {
            print_r($checkResult);
        }
    }
    
    // Check all budgets
    $allBudgetsStmt = $pdo->query("SELECT * FROM budgets");
    $allBudgets = $allBudgetsStmt->fetchAll(PDO::FETCH_ASSOC);
    echo "\nAll budgets:\n";
    print_r($allBudgets);
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
