<?php
require_once 'config/database.php';

echo "Testing Database Connection...\n";

try {
    $db = getDB();
    echo "✓ Database connection: SUCCESS\n";
    
    // Test funding sources
    $result = fetchOne('SELECT COUNT(*) as count FROM funding_sources');
    echo "✓ Funding sources count: " . $result['count'] . "\n";
    
    // Test assistance requests
    $result = fetchOne('SELECT COUNT(*) as count FROM assistance_requests');
    echo "✓ Assistance requests count: " . $result['count'] . "\n";
    
    // Test budget calculation
    $budgetQuery = "SELECT 
        SUM(budget) as total_budget,
        SUM(COALESCE(allocated, 0)) as total_allocated
        FROM funding_sources 
        WHERE status = 'Active'";
    $budget = fetchOne($budgetQuery);
    
    echo "✓ Total budget: ₱" . number_format($budget['total_budget'] ?? 0, 2) . "\n";
    echo "✓ Total allocated: ₱" . number_format($budget['total_allocated'] ?? 0, 2) . "\n";
    
    // Test real-time transaction calculation
    $transactionQuery = "SELECT 
        fs.id, 
        fs.name, 
        fs.budget,
        COALESCE(SUM(CASE WHEN ar.status IN ('Approved', 'Processed', 'Disbursed') THEN ar.approved_amount ELSE 0 END), 0) as used_amount
        FROM funding_sources fs
        LEFT JOIN assistance_requests ar ON ar.budget_id = fs.id
        WHERE fs.status = 'Active'
        GROUP BY fs.id, fs.name, fs.budget";
    $sources = fetchAll($transactionQuery);
    
    echo "✓ Funding sources with transactions:\n";
    foreach ($sources as $source) {
        echo "  - " . $source['name'] . ": Budget ₱" . number_format($source['budget'], 2) . 
             ", Used ₱" . number_format($source['used_amount'], 2) . "\n";
    }
    
} catch (Exception $e) {
    echo "✗ Database error: " . $e->getMessage() . "\n";
}
?>
