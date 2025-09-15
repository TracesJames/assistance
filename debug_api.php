<?php
// Debug the API step by step
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing API step by step...\n";

// Test 1: Check if we can include the API file
echo "1. Including API file...\n";
try {
    require_once 'api/assistance_api.php';
    echo "   ✓ API file included successfully\n";
} catch (Exception $e) {
    echo "   ✗ Error including API file: " . $e->getMessage() . "\n";
    exit;
}

// Test 2: Check if functions exist
echo "2. Checking functions...\n";
if (function_exists('createAssistanceRequest')) {
    echo "   ✓ createAssistanceRequest function exists\n";
} else {
    echo "   ✗ createAssistanceRequest function not found\n";
}

if (function_exists('validateRequired')) {
    echo "   ✓ validateRequired function exists\n";
} else {
    echo "   ✗ validateRequired function not found\n";
}

// Test 3: Test the validation function
echo "3. Testing validation...\n";
$testInput = ['assistance_type_id' => 1, 'amount' => 1000];
if (validateRequired($testInput, ['assistance_type_id', 'amount'])) {
    echo "   ✓ Validation works\n";
} else {
    echo "   ✗ Validation failed\n";
}

// Test 4: Test database connection
echo "4. Testing database connection...\n";
try {
    $pdo = getDB();
    echo "   ✓ Database connection successful\n";
} catch (Exception $e) {
    echo "   ✗ Database connection failed: " . $e->getMessage() . "\n";
}

echo "Debug complete.\n";
?>
