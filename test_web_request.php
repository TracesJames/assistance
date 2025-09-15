<?php
// Test the web request directly
$url = 'http://localhost/assistance/api/assistance_api.php?action=create_request';
$data = '{"beneficiary_name": "Test User", "assistance_type_id": 1, "amount": 1000, "auto_approve": true}';

$options = [
    'http' => [
        'header' => "Content-Type: application/json\r\n",
        'method' => 'POST',
        'content' => $data
    ]
];

$context = stream_context_create($options);
$result = file_get_contents($url, false, $context);

echo "Response: " . $result . "\n";

// Also check if there are any errors
if ($result === false) {
    echo "Error occurred\n";
    print_r($http_response_header);
}
?>
