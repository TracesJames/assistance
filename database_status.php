<?php
/**
 * Database Status Monitor
 * Shows comprehensive status of all database connections and components
 */

echo "<h1>Database Status Monitor</h1>";
echo "<h2>Financial Assistance Tracker - Database Overview</h2>";

require_once 'config/database.php';

try {
    $pdo = getDB();
    
    if (!$pdo) {
        echo "<div style='color: red; padding: 20px; border: 2px solid red; border-radius: 10px;'>";
        echo "❌ <strong>CRITICAL ERROR:</strong> Database connection failed!";
        echo "</div>";
        exit;
    }
    
    echo "<div style='color: green; padding: 20px; border: 2px solid green; border-radius: 10px;'>";
    echo "✅ <strong>Database Connected Successfully!</strong>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='color: red; padding: 20px; border: 2px solid red; border-radius: 10px;'>";
    echo "❌ <strong>Connection Error:</strong> " . $e->getMessage();
    echo "</div>";
    exit;
}

// =====================================================
// DATABASE CONNECTION STATUS
// =====================================================
echo "<h3>1. Database Connection Status</h3>";
echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>";
echo "<tr style='background-color: #f0f0f0;'><th>Property</th><th>Value</th><th>Status</th></tr>";

$connectionInfo = [
    'Database Name' => $pdo->query('SELECT DATABASE()')->fetchColumn(),
    'Server Version' => $pdo->getAttribute(PDO::ATTR_SERVER_VERSION),
    'Connection Status' => $pdo->inTransaction() ? 'In Transaction' : 'Connected',
    'Auto Commit' => $pdo->getAttribute(PDO::ATTR_AUTOCOMMIT) ? 'Enabled' : 'Disabled',
    'Error Mode' => $pdo->getAttribute(PDO::ATTR_ERRMODE),
    'Default Fetch Mode' => $pdo->getAttribute(PDO::ATTR_DEFAULT_FETCH_MODE),
    'Emulate Prepares' => $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES) ? 'Yes' : 'No'
];

foreach ($connectionInfo as $key => $value) {
    $status = '✅ OK';
    if ($key === 'Connection Status' && $value === 'Connected') {
        $status = '✅ OK';
    } elseif ($key === 'Auto Commit' && $value === 'Enabled') {
        $status = '✅ OK';
    }
    
    echo "<tr><td><strong>$key</strong></td><td>$value</td><td>$status</td></tr>";
}
echo "</table>";

// =====================================================
// DATABASE TABLES STATUS
// =====================================================
echo "<h3>2. Database Tables Status</h3>";
echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>";
echo "<tr style='background-color: #f0f0f0;'><th>Table Name</th><th>Status</th><th>Record Count</th><th>Last Updated</th></tr>";

$tables = [
    'funding_sources' => 'Core funding management',
    'assistance_categories' => 'Assistance type definitions',
    'daily_ceiling_settings' => 'Daily spending limits',
    'assistance_requests' => 'Assistance request records',
    'disbursements' => 'Payment disbursement records',
    'daily_summaries' => 'Daily financial summaries',
    'category_daily_totals' => 'Category-wise daily totals',
    'fund_daily_totals' => 'Fund-wise daily totals',
    'system_settings' => 'System configuration',
    'audit_log' => 'System audit trail'
];

foreach ($tables as $table => $description) {
    try {
        // Check if table exists
        $existsSql = "SHOW TABLES LIKE '$table'";
        $exists = fetchOne($existsSql);
        
        if ($exists) {
            // Get record count
            $countSql = "SELECT COUNT(*) as count FROM $table";
            $count = fetchOne($countSql);
            $recordCount = $count ? $count['count'] : 0;
            
            // Get last updated timestamp
            $updateSql = "SELECT MAX(updated_at) as last_updated FROM $table";
            $lastUpdate = fetchOne($updateSql);
            $lastUpdated = $lastUpdate && $lastUpdate['last_updated'] ? 
                date('Y-m-d H:i:s', strtotime($lastUpdate['last_updated'])) : 'N/A';
            
            $status = "✅ Active";
            $rowColor = "background-color: #e8f5e8;";
            
        } else {
            $recordCount = 'N/A';
            $lastUpdated = 'N/A';
            $status = "❌ Missing";
            $rowColor = "background-color: #ffe8e8;";
        }
        
        echo "<tr style='$rowColor'>";
        echo "<td><strong>$table</strong><br><small style='color: #666;'>$description</small></td>";
        echo "<td>$status</td>";
        echo "<td>$recordCount</td>";
        echo "<td>$lastUpdated</td>";
        echo "</tr>";
        
    } catch (Exception $e) {
        echo "<tr style='background-color: #ffe8e8;'>";
        echo "<td><strong>$table</strong><br><small style='color: #666;'>$description</small></td>";
        echo "<td>❌ Error</td>";
        echo "<td>Error</td>";
        echo "<td>Error</td>";
        echo "</tr>";
    }
}
echo "</table>";

// =====================================================
// DATABASE VIEWS STATUS
// =====================================================
echo "<h3>3. Database Views Status</h3>";
echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>";
echo "<tr style='background-color: #f0f0f0;'><th>View Name</th><th>Status</th><th>Record Count</th><th>Purpose</th></tr>";

$views = [
    'v_fund_status' => 'Current funding source status and utilization',
    'v_today_summary' => 'Today\'s financial summary and ceiling usage',
    'v_category_totals_today' => 'Today\'s assistance category totals'
];

foreach ($views as $view => $purpose) {
    try {
        // Check if view exists
        $existsSql = "SHOW TABLES LIKE '$view'";
        $exists = fetchOne($existsSql);
        
        if ($exists) {
            // Get record count
            $countSql = "SELECT COUNT(*) as count FROM $view";
            $count = fetchOne($countSql);
            $recordCount = $count ? $count['count'] : 0;
            
            $status = "✅ Active";
            $rowColor = "background-color: #e8f5e8;";
            
        } else {
            $recordCount = 'N/A';
            $status = "❌ Missing";
            $rowColor = "background-color: #ffe8e8;";
        }
        
        echo "<tr style='$rowColor'>";
        echo "<td><strong>$view</strong></td>";
        echo "<td>$status</td>";
        echo "<td>$recordCount</td>";
        echo "<td><small style='color: #666;'>$purpose</small></td>";
        echo "</tr>";
        
    } catch (Exception $e) {
        echo "<tr style='background-color: #ffe8e8;'>";
        echo "<td><strong>$view</strong></td>";
        echo "<td>❌ Error</td>";
        echo "<td>Error</td>";
        echo "<td><small style='color: #666;'>$purpose</small></td>";
        echo "</tr>";
    }
}
echo "</table>";

// =====================================================
// STORED PROCEDURES STATUS
// =====================================================
echo "<h3>4. Stored Procedures Status</h3>";
echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>";
echo "<tr style='background-color: #f0f0f0;'><th>Procedure Name</th><th>Status</th><th>Purpose</th></tr>";

$procedures = [
    'ResetDailyTotals' => 'Reset daily totals and summaries',
    'ApproveAssistanceRequest' => 'Approve assistance request with validation'
];

foreach ($procedures as $proc => $purpose) {
    try {
        $existsSql = "SHOW PROCEDURE STATUS WHERE Name = '$proc'";
        $exists = fetchOne($existsSql);
        
        if ($exists) {
            $status = "✅ Active";
            $rowColor = "background-color: #e8f5e8;";
        } else {
            $status = "❌ Missing";
            $rowColor = "background-color: #ffe8e8;";
        }
        
        echo "<tr style='$rowColor'>";
        echo "<td><strong>$proc</strong></td>";
        echo "<td>$status</td>";
        echo "<td><small style='color: #666;'>$purpose</small></td>";
        echo "</tr>";
        
    } catch (Exception $e) {
        echo "<tr style='background-color: #ffe8e8;'>";
        echo "<td><strong>$proc</strong></td>";
        echo "<td>❌ Error</td>";
        echo "<td><small style='color: #666;'>$purpose</small></td>";
        echo "</tr>";
    }
}
echo "</table>";

// =====================================================
// CURRENT DATA STATUS
// =====================================================
echo "<h3>5. Current Data Status</h3>";
echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>";
echo "<tr style='background-color: #f0f0f0;'><th>Data Type</th><th>Current Value</th><th>Status</th><th>Last Updated</th></tr>";

try {
    // Daily Ceiling
    $ceilingSql = "SELECT ceiling_amount, last_reset_date FROM daily_ceiling_settings WHERE is_active = TRUE LIMIT 1";
    $ceiling = fetchOne($ceilingSql);
    
    if ($ceiling) {
        $ceilingAmount = "₱" . number_format($ceiling['ceiling_amount'], 2);
        $lastReset = $ceiling['last_reset_date'] ? date('Y-m-d', strtotime($ceiling['last_reset_date'])) : 'Never';
        $ceilingStatus = "✅ Set";
        $ceilingColor = "background-color: #e8f5e8;";
    } else {
        $ceilingAmount = "Not Set";
        $lastReset = "N/A";
        $ceilingStatus = "❌ Not Set";
        $ceilingColor = "background-color: #ffe8e8;";
    }
    
    echo "<tr style='$ceilingColor'>";
    echo "<td><strong>Daily Ceiling</strong></td>";
    echo "<td>$ceilingAmount</td>";
    echo "<td>$ceilingStatus</td>";
    echo "<td>$lastReset</td>";
    echo "</tr>";
    
    // Today's Total Approved
    $todaySql = "SELECT COALESCE(SUM(approved_amount), 0) as total FROM assistance_requests WHERE request_date = CURDATE() AND status IN ('approved', 'disbursed')";
    $todayTotal = fetchOne($todaySql);
    $todayAmount = "₱" . number_format($todayTotal['total'], 2);
    
    // Calculate utilization
    if ($ceiling && $ceiling['ceiling_amount'] > 0) {
        $utilization = round(($todayTotal['total'] / $ceiling['ceiling_amount']) * 100, 2);
        $utilizationStatus = $utilization > 90 ? "⚠️ High ($utilization%)" : 
                           ($utilization > 75 ? "⚠️ Medium ($utilization%)" : "✅ Normal ($utilization%)");
        $utilizationColor = $utilization > 90 ? "background-color: #fff3cd;" : 
                          ($utilization > 75 ? "background-color: #ffe8e8;" : "background-color: #e8f5e8;");
    } else {
        $utilizationStatus = "N/A";
        $utilizationColor = "background-color: #f8f9fa;";
    }
    
    echo "<tr style='$utilizationColor'>";
    echo "<td><strong>Today's Total Approved</strong></td>";
    echo "<td>$todayAmount</td>";
    echo "<td>$utilizationStatus</td>";
    echo "<td>" . date('Y-m-d H:i:s') . "</td>";
    echo "</tr>";
    
    // Total Budget
    $budgetSql = "SELECT SUM(budget) as total FROM funding_sources WHERE status = 'Active'";
    $budget = fetchOne($budgetSql);
    $totalBudget = "₱" . number_format($budget['total'], 2);
    
    echo "<tr style='background-color: #e8f5e8;'>";
    echo "<td><strong>Total Budget</strong></td>";
    echo "<td>$totalBudget</td>";
    echo "<td>✅ Available</td>";
    echo "<td>" . date('Y-m-d H:i:s') . "</td>";
    echo "</tr>";
    
} catch (Exception $e) {
    echo "<tr style='background-color: #ffe8e8;'>";
    echo "<td><strong>Data Status</strong></td>";
    echo "<td>Error</td>";
    echo "<td>❌ Error</td>";
    echo "<td>Error</td>";
    echo "</tr>";
}
echo "</table>";

// =====================================================
// API ENDPOINTS STATUS
// =====================================================
echo "<h3>6. API Endpoints Status</h3>";
echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>";
echo "<tr style='background-color: #f0f0f0;'><th>API Endpoint</th><th>Status</th><th>Purpose</th></tr>";

$apiEndpoints = [
    'api/assistance_api.php' => 'Main assistance management API',
    'api/budget_api.php' => 'Budget and financial data API'
];

foreach ($apiEndpoints as $endpoint => $purpose) {
    if (file_exists($endpoint)) {
        $status = "✅ Available";
        $rowColor = "background-color: #e8f5e8;";
    } else {
        $status = "❌ Missing";
        $rowColor = "background-color: #ffe8e8;";
    }
    
    echo "<tr style='$rowColor'>";
    echo "<td><strong>$endpoint</strong></td>";
    echo "<td>$status</td>";
    echo "<td><small style='color: #666;'>$purpose</small></td>";
    echo "</tr>";
}
echo "</table>";

// =====================================================
// SYSTEM HEALTH SUMMARY
// =====================================================
echo "<h3>7. System Health Summary</h3>";

try {
    // Count any critical issues
    $criticalIssues = 0;
    $warnings = 0;
    
    // Check for missing tables
    foreach ($tables as $table => $description) {
        $exists = fetchOne("SHOW TABLES LIKE '$table'");
        if (!$exists) $criticalIssues++;
    }
    
    // Check for missing views
    foreach ($views as $view => $purpose) {
        $exists = fetchOne("SHOW TABLES LIKE '$view'");
        if (!$exists) $criticalIssues++;
    }
    
    // Check for missing procedures
    foreach ($procedures as $proc => $purpose) {
        $exists = fetchOne("SHOW PROCEDURE STATUS WHERE Name = '$proc'");
        if (!$exists) $criticalIssues++;
    }
    
    // Check daily ceiling
    if (!$ceiling || $ceiling['ceiling_amount'] <= 0) {
        $warnings++;
    }
    
    // Check utilization
    if ($ceiling && $ceiling['ceiling_amount'] > 0 && $utilization > 90) {
        $warnings++;
    }
    
    // Display health status
    if ($criticalIssues > 0) {
        echo "<div style='color: white; background-color: #dc3545; padding: 20px; border-radius: 10px; margin-bottom: 20px;'>";
        echo "🚨 <strong>CRITICAL:</strong> $criticalIssues critical issues detected! System may not function properly.";
        echo "</div>";
    } elseif ($warnings > 0) {
        echo "<div style='color: white; background-color: #ffc107; padding: 20px; border-radius: 10px; margin-bottom: 20px;'>";
        echo "⚠️ <strong>WARNING:</strong> $warnings warnings detected. System is functional but may need attention.";
        echo "</div>";
    } else {
        echo "<div style='color: white; background-color: #28a745; padding: 20px; border-radius: 10px; margin-bottom: 20px;'>";
        echo "✅ <strong>HEALTHY:</strong> All systems are operational and functioning normally.";
        echo "</div>";
    }
    
    echo "<p><strong>Summary:</strong></p>";
    echo "<ul>";
    echo "<li>Critical Issues: $criticalIssues</li>";
    echo "<li>Warnings: $warnings</li>";
    echo "<li>Total Tables: " . count($tables) . "</li>";
    echo "<li>Total Views: " . count($views) . "</li>";
    echo "<li>Total Procedures: " . count($procedures) . "</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<div style='color: white; background-color: #dc3545; padding: 20px; border-radius: 10px;'>";
    echo "❌ <strong>ERROR:</strong> Unable to assess system health: " . $e->getMessage();
    echo "</div>";
}

echo "<hr>";
echo "<p><small>Last updated: " . date('Y-m-d H:i:s') . " | Database: " . $pdo->query('SELECT DATABASE()')->fetchColumn() . "</small></p>";
?>
