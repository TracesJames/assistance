<?php
require_once 'config/database.php';

echo "Simple Database Test\n";

try {
    $db = getDB();
    echo "Database connected\n";
    
    // Test basic query
    $result = fetchAll("SELECT id, name, budget, allocated FROM funding_sources LIMIT 2");
    echo "Found " . count($result) . " funding sources\n";
    
    foreach ($result as $row) {
        echo "ID: " . $row['id'] . ", Name: " . $row['name'] . ", Budget: " . $row['budget'] . ", Allocated: " . $row['allocated'] . "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
