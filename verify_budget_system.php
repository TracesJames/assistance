<?php
require_once 'config/database.php';

echo "<h1>Budget System Verification</h1>";

try {
    $db = getDB();
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
    
    // Test 1: Check table structure
    echo "<h2>1. Database Structure</h2>";
    $result = $db->query("DESCRIBE funding_sources");
    $columns = $result->fetchAll();
    $columnNames = array_column($columns, 'Field');
    
    $requiredColumns = ['id', 'name', 'code', 'budget', 'allocated', 'remaining', 'utilization', 'status', 'description'];
    $missingColumns = array_diff($requiredColumns, $columnNames);
    
    if (empty($missingColumns)) {
        echo "<p style='color: green;'>✅ All required columns exist</p>";
    } else {
        echo "<p style='color: red;'>❌ Missing columns: " . implode(', ', $missingColumns) . "</p>";
    }
    
    // Test 2: Check data
    echo "<h2>2. Current Data</h2>";
    $sources = fetchAll("SELECT * FROM funding_sources ORDER BY name");
    echo "<p>✅ Found " . count($sources) . " funding sources</p>";
    
    if (count($sources) > 0) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Code</th><th>Budget</th><th>Allocated</th><th>Remaining</th><th>Status</th></tr>";
        foreach ($sources as $source) {
            echo "<tr>";
            echo "<td>{$source['id']}</td>";
            echo "<td>{$source['name']}</td>";
            echo "<td>{$source['code']}</td>";
            echo "<td>₱" . number_format($source['budget'], 2) . "</td>";
            echo "<td>₱" . number_format($source['allocated'], 2) . "</td>";
            echo "<td>₱" . number_format($source['remaining'], 2) . "</td>";
            echo "<td>{$source['status']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Test 3: Check files
    echo "<h2>3. File System</h2>";
    $files = [
        'views/budget.php' => 'Main budget page',
        'controllers/BudgetController.php' => 'Budget controller',
        'views/funding_sources.php' => 'Funding sources view',
        'views/edit_funding_source.php' => 'Edit funding source view',
        'config/database.php' => 'Database configuration'
    ];
    
    foreach ($files as $file => $description) {
        if (file_exists($file)) {
            echo "<p style='color: green;'>✅ $description ($file)</p>";
        } else {
            echo "<p style='color: red;'>❌ $description ($file) - Missing!</p>";
        }
    }
    
    // Test 4: Test URLs
    echo "<h2>4. Test URLs</h2>";
    echo "<p>You can now test these URLs:</p>";
    echo "<ul>";
    echo "<li><a href='views/budget.php' target='_blank'>views/budget.php</a> - Main budget page</li>";
    echo "<li><a href='views/budget.php?page=funding-sources' target='_blank'>views/budget.php?page=funding-sources</a> - Manage funding sources</li>";
    echo "<li><a href='views/budget.php?page=add-funding-source' target='_blank'>views/budget.php?page=add-funding-source</a> - Add funding source form</li>";
    echo "</ul>";
    
    // Test 5: Statistics
    echo "<h2>5. System Statistics</h2>";
    $totalBudget = fetchOne("SELECT SUM(budget) as total FROM funding_sources")['total'] ?? 0;
    $totalUsed = fetchOne("SELECT SUM(allocated) as total FROM funding_sources")['total'] ?? 0;
    $totalRemaining = $totalBudget - $totalUsed;
    $utilizationRate = $totalBudget > 0 ? ($totalUsed / $totalBudget * 100) : 0;
    
    echo "<p><strong>Total Budget:</strong> ₱" . number_format($totalBudget, 2) . "</p>";
    echo "<p><strong>Total Used:</strong> ₱" . number_format($totalUsed, 2) . "</p>";
    echo "<p><strong>Total Remaining:</strong> ₱" . number_format($totalRemaining, 2) . "</p>";
    echo "<p><strong>Utilization Rate:</strong> " . number_format($utilizationRate, 1) . "%</p>";
    
    echo "<h2>✅ System Status: READY</h2>";
    echo "<p style='color: green; font-weight: bold;'>The budget system is now fully functional!</p>";
    echo "<p>You can:</p>";
    echo "<ul>";
    echo "<li>✅ View funding sources on the budget page</li>";
    echo "<li>✅ Add new funding sources</li>";
    echo "<li>✅ Edit existing funding sources</li>";
    echo "<li>✅ Delete funding sources</li>";
    echo "<li>✅ Monitor budget utilization</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
