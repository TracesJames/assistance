<?php
// Minimal version of assistance API to test
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/database.php';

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
    
    try {
        $pdo = getDB();
        
        // Generate request number
        $request_number = 'TEST-' . date('YmdHis');
        
        // Get budget_id
        $budgetStmt = $pdo->prepare("SELECT budget_id FROM budgets WHERE total_amount > used_amount ORDER BY budget_id LIMIT 1");
        $budgetStmt->execute();
        $budget = $budgetStmt->fetch(PDO::FETCH_ASSOC);
        $budget_id = $budget ? $budget['budget_id'] : 1;
        
        // Get ceiling_id
        $ceilingStmt = $pdo->prepare("SELECT ceiling_id FROM daily_ceilings WHERE budget_id = ? ORDER BY ceiling_id LIMIT 1");
        $ceilingStmt->execute([$budget_id]);
        $ceiling = $ceilingStmt->fetch(PDO::FETCH_ASSOC);
        $ceiling_id = $ceiling ? $ceiling['ceiling_id'] : 1;
        
        $autoApprove = $input['auto_approve'] ?? false;
        $status = $autoApprove ? 'Approved' : 'Pending';
        
        $sql = "INSERT INTO assistance_requests (
                    request_number, beneficiary_name, beneficiary_contact, beneficiary_address,
                    assistance_type_id, budget_id, ceiling_id, amount, 
                    status, date_requested, date_approved
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), " . ($autoApprove ? "CURDATE()" : "NULL") . ")";
        
        $params = [
            $request_number,
            $input['beneficiary_name'] ?? 'Anonymous',
            $input['beneficiary_contact'] ?? '',
            $input['beneficiary_address'] ?? '',
            $input['assistance_type_id'],
            $budget_id,
            $ceiling_id,
            $input['amount'],
            $status
        ];
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute($params);
        
        if ($result) {
            $id = $pdo->lastInsertId();
            echo json_encode([
                'status' => 201,
                'message' => 'Request created successfully',
                'data' => [
                    'request_id' => $id,
                    'request_number' => $request_number,
                    'status' => $status,
                    'amount' => $input['amount']
                ]
            ]);
        } else {
            echo json_encode(['status' => 500, 'message' => 'Failed to create request']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['status' => 500, 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 400, 'message' => 'Invalid request']);
}
?>