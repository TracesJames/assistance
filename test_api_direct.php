<?php
// Test the API directly
$_GET['action'] = 'create_request';
$_SERVER['REQUEST_METHOD'] = 'POST';

// Simulate the input by creating a temporary file
$input_data = '{"beneficiary_name": "Test User", "assistance_type_id": 1, "amount": 1000, "auto_approve": true}';
file_put_contents('php://temp', $input_data);

// Mock the file_get_contents function
function mock_file_get_contents($filename) {
    if ($filename === 'php://input') {
        return '{"beneficiary_name": "Test User", "assistance_type_id": 1, "amount": 1000, "auto_approve": true}';
    }
    return file_get_contents($filename);
}

// Override the function
function file_get_contents($filename) {
    if ($filename === 'php://input') {
        return '{"beneficiary_name": "Test User", "assistance_type_id": 1, "amount": 1000, "auto_approve": true}';
    }
    return \file_get_contents($filename);
}

// Include the API file
require_once 'api/assistance_api.php';
?>
