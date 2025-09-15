<?php
/**
 * Setup script to populate assistance categories
 */

require_once 'config/database.php';

echo "Setting up assistance categories...\n";

try {
    $db = getDB();
    
    // Check if categories already exist
    $count = fetchOne("SELECT COUNT(*) as count FROM assistance_categories");
    if ($count['count'] > 0) {
        echo "Categories already exist. Skipping setup.\n";
        exit(0);
    }
    
    // Insert default assistance categories
    $categories = [
        ['Medicine', 'Medical assistance and prescription drugs', 10000.00, 'fas fa-pills', 'bg-blue-50 text-blue-700'],
        ['Hospitalization', 'Hospital bills and medical procedures', 50000.00, 'fas fa-hospital', 'bg-green-50 text-green-700'],
        ['Educational', 'School fees and educational expenses', 25000.00, 'fas fa-graduation-cap', 'bg-yellow-50 text-yellow-700'],
        ['Burial', 'Funeral and burial expenses', 30000.00, 'fas fa-cross', 'bg-gray-50 text-gray-700'],
        ['Subsistence', 'Basic living and subsistence needs', 15000.00, 'fas fa-home', 'bg-orange-50 text-orange-700']
    ];
    
    $sql = "INSERT INTO assistance_categories (name, description, max_amount, icon, color_class, is_active) VALUES (?, ?, ?, ?, ?, 1)";
    
    foreach ($categories as $category) {
        $stmt = $db->prepare($sql);
        $stmt->execute($category);
        echo "Added category: {$category[0]}\n";
    }
    
    // Insert default funding sources
    $fundingSources = [
        ['GAD Fund', 500000.00, 'Gender and Development Fund'],
        ['CMO Fund', 300000.00, 'City Mayor\'s Office Fund']
    ];
    
    $fundSql = "INSERT INTO funding_sources (name, budget, description, status) VALUES (?, ?, ?, 'Active')";
    
    foreach ($fundingSources as $fund) {
        $stmt = $db->prepare($fundSql);
        $stmt->execute($fund);
        echo "Added funding source: {$fund[0]}\n";
    }
    
    // Insert default daily ceiling setting
    $ceilingSql = "INSERT INTO daily_ceiling_settings (ceiling_amount, reset_frequency, is_active) VALUES (50000.00, 'daily', 1)";
    $db->exec($ceilingSql);
    echo "Added daily ceiling setting\n";
    
    echo "\nSetup completed successfully!\n";
    echo "You can now create assistance requests without the 'Invalid assistance category selected' error.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
