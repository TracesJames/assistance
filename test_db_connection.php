<?php
require_once 'config/database.php';

echo "<h1>Database Connection Test</h1>";

try {
    $db = getDB();
    if ($db) {
        echo "<p style='color: green;'>✅ Database connection successful!</p>";
        
        // Test a simple query
        $result = fetchOne("SELECT COUNT(*) as count FROM assistance_requests");
        if ($result) {
            echo "<p style='color: green;'>✅ Database query successful! Found " . $result['count'] . " assistance requests.</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ Database query returned no results (this is normal if no data exists yet).</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Database connection failed!</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<h2>Test Reports Controller</h2>";
try {
    require_once 'controllers/ReportsController.php';
    $controller = new ReportsController();
    echo "<p style='color: green;'>✅ ReportsController loaded successfully!</p>";
    
    // Test getting reports data
    $reflection = new ReflectionClass($controller);
    $method = $reflection->getMethod('getReportsData');
    $method->setAccessible(true);
    $data = $method->invoke($controller);
    
    if ($data && isset($data['monthly_summary'])) {
        echo "<p style='color: green;'>✅ Reports data retrieved successfully!</p>";
        echo "<pre>" . print_r($data['monthly_summary'], true) . "</pre>";
    } else {
        echo "<p style='color: orange;'>⚠️ Reports data structure issue.</p>";
        echo "<pre>" . print_r($data, true) . "</pre>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error testing controller: " . $e->getMessage() . "</p>";
}
?>
