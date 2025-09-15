<?php
// Simple test to isolate the issue
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? '';

if ($method === 'POST' && $action === 'create_request') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        echo json_encode(['status' => 400, 'message' => 'Invalid JSON input']);
        exit;
    }
    
    if (!isset($input['assistance_type_id']) || !isset($input['amount'])) {
        echo json_encode(['status' => 400, 'message' => 'Missing required fields']);
        exit;
    }
    
    echo json_encode(['status' => 200, 'message' => 'Test successful', 'data' => $input]);
} else {
    echo json_encode(['status' => 400, 'message' => 'Invalid request']);
}
?>
