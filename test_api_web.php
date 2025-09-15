<?php
// Simulate a web request to the API
$_GET['action'] = 'create_request';
$_SERVER['REQUEST_METHOD'] = 'POST';

// Capture the output
ob_start();

// Simulate the input stream
$input_data = '{"beneficiary_name": "Test User", "assistance_type_id": 1, "amount": 1000, "auto_approve": true}';

// Create a temporary file to simulate php://input
$temp_file = tempnam(sys_get_temp_dir(), 'php_input');
file_put_contents($temp_file, $input_data);

// Override the file_get_contents function temporarily
function file_get_contents($filename) {
    global $temp_file, $input_data;
    if ($filename === 'php://input') {
        return $input_data;
    }
    return \file_get_contents($filename);
}

// Include the API
include 'api/assistance_api.php';

// Get the output
$output = ob_get_clean();

// Clean up
unlink($temp_file);

echo "API Response:\n";
echo $output . "\n";
?>
