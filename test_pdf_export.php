<?php
require_once 'vendor/autoload.php';
require_once 'config/database.php';
require_once 'controllers/ReportsController.php';

echo "<h1>Testing PDF Export</h1>";

try {
    // Test the exportReport method directly
    $controller = new ReportsController();
    
    // Simulate the export request
    $_GET['export'] = 'pdf';
    $_GET['type'] = 'monthly';
    
    echo "<p>Testing PDF export...</p>";
    
    // Capture any output
    ob_start();
    
    try {
        $controller->exportReport();
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Export failed: " . $e->getMessage() . "</p>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    }
    
    $output = ob_get_clean();
    
    if (empty($output)) {
        echo "<p style='color: orange;'>⚠️ No output generated</p>";
    } else {
        echo "<p style='color: green;'>✅ Output generated (" . strlen($output) . " bytes)</p>";
        echo "<p>First 200 characters:</p>";
        echo "<pre>" . htmlspecialchars(substr($output, 0, 200)) . "</pre>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>