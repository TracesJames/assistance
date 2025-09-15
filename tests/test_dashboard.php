<?php
require_once 'dashboard_functions.php';

echo "Testing Dashboard Data...\n";

try {
    $dashboardData = getDashboardData();
    
    echo "✓ Dashboard data loaded successfully\n";
    
    // Test funding sources
    echo "\n--- Funding Sources ---\n";
    foreach ($dashboardData['funding_sources'] as $source) {
        echo "Name: " . $source['name'] . "\n";
        echo "  Budget: ₱" . number_format($source['budget'], 2) . "\n";
        echo "  Used: ₱" . number_format($source['used'], 2) . "\n";
        echo "  Remaining: ₱" . number_format($source['remaining'], 2) . "\n";
        echo "  Utilization: " . $source['utilization'] . "%\n";
        echo "  Type: " . gettype($source['budget']) . " / " . gettype($source['used']) . "\n\n";
    }
    
    // Test daily summary
    echo "--- Daily Summary ---\n";
    $summary = $dashboardData['daily_summary'];
    echo "Total Approved: ₱" . number_format($summary['total_approved'], 2) . "\n";
    echo "Available Funds: ₱" . number_format($summary['available_funds'], 2) . "\n";
    echo "Utilization Rate: " . $summary['utilization_rate'] . "%\n";
    echo "Total Requests: " . $summary['total_requests'] . "\n";
    echo "Approved Requests: " . $summary['approved_requests'] . "\n";
    
    // Test calculations
    echo "\n--- Calculations ---\n";
    $totalBudget = array_sum(array_column($dashboardData['funding_sources'], 'budget'));
    $totalUsed = array_sum(array_column($dashboardData['funding_sources'], 'used'));
    $totalRemaining = $totalBudget - $totalUsed;
    $utilizationRate = $totalBudget > 0 ? round(($totalUsed / $totalBudget) * 100, 2) : 0;
    
    echo "Total Budget: ₱" . number_format($totalBudget, 2) . "\n";
    echo "Total Used: ₱" . number_format($totalUsed, 2) . "\n";
    echo "Total Remaining: ₱" . number_format($totalRemaining, 2) . "\n";
    echo "Utilization Rate: " . $utilizationRate . "%\n";
    
    // Check for NaN values
    if (is_nan($totalBudget) || is_nan($totalUsed) || is_nan($utilizationRate)) {
        echo "\n⚠️ WARNING: NaN values detected!\n";
    } else {
        echo "\n✓ All calculations are valid (no NaN values)\n";
    }
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}
?>
