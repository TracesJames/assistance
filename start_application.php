<?php
/**
 * Application Startup Script
 * Verifies all systems are working and provides access instructions
 */

echo "🚀 Assistance Tracker - System Check\n";
echo "=====================================\n\n";

// Check 1: Database Connection
echo "1. Checking database connection...\n";
try {
    require_once 'config/database.php';
    $pdo = getDB();
    $result = fetchOne("SELECT 1 as test");
    if ($result && $result['test'] == 1) {
        echo "   ✅ Database connection successful\n";
    } else {
        echo "   ❌ Database query failed\n";
        exit(1);
    }
} catch (Exception $e) {
    echo "   ❌ Database connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

// Check 2: Required Tables
echo "\n2. Checking required tables...\n";
$tables = ['funding_sources', 'assistance_categories', 'assistance_requests', 'daily_ceiling_settings'];
$allTablesExist = true;

foreach ($tables as $table) {
    $result = fetchOne("SHOW TABLES LIKE '$table'");
    if ($result) {
        echo "   ✅ Table '$table' exists\n";
    } else {
        echo "   ❌ Table '$table' missing\n";
        $allTablesExist = false;
    }
}

if (!$allTablesExist) {
    echo "\n   🔧 Running database setup...\n";
    try {
        $sql = file_get_contents('database_setup.sql');
        $pdo->exec($sql);
        echo "   ✅ Database setup completed\n";
    } catch (Exception $e) {
        echo "   ❌ Database setup failed: " . $e->getMessage() . "\n";
        exit(1);
    }
}

// Check 3: Sample Data
echo "\n3. Checking sample data...\n";
$fundCount = fetchOne("SELECT COUNT(*) as count FROM funding_sources")['count'] ?? 0;
$categoryCount = fetchOne("SELECT COUNT(*) as count FROM assistance_categories")['count'] ?? 0;

if ($fundCount > 0 && $categoryCount > 0) {
    echo "   ✅ Sample data found ($fundCount funding sources, $categoryCount categories)\n";
} else {
    echo "   ⚠️  No sample data found - you may need to add data manually\n";
}

echo "\n🎉 System Check Complete!\n";
echo "========================\n\n";

echo "📋 Access Instructions:\n";
echo "• Main Application: http://localhost/assistance/index.php\n";
echo "• Health Check: http://localhost/assistance/health_check.php\n";
echo "• API Endpoint: http://localhost/assistance/api/assistance_api.php\n\n";

echo "🔧 If you encounter issues:\n";
echo "• Make sure XAMPP Apache and MySQL are running\n";
echo "• Check the error log: error.log\n";
echo "• Run setup.php if database issues persist\n\n";

echo "✨ Your Assistance Tracker is ready to use!\n";
?>
