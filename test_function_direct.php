<?php
require_once 'config/database.php';

// Include the validation function
function validateRequired($input, $required) {
    foreach ($required as $field) {
        if (!isset($input[$field]) || empty($input[$field])) {
            return false;
        }
    }
    return true;
}

// Test the createAssistanceRequest function directly
function createAssistanceRequest($input) {
    $required = ['assistance_type_id', 'amount'];
    
    if (!validateRequired($input, $required)) {
        echo "Missing required fields\n";
        return;
    }
    
    // Validate that the category exists
    $categoryId = $input['assistance_type_id'];
    $categoryCheck = fetchOne("SELECT id FROM assistance_categories WHERE id = ? AND is_active = 1", [$categoryId]);
    
    if (!$categoryCheck) {
        echo "Invalid assistance category selected\n";
        return;
    }
    
    $autoApprove = $input['auto_approve'] ?? false;
    $status = $autoApprove ? 'Approved' : 'Pending';
    
    // Generate request number
    $request_number = 'TEST-' . date('YmdHis');
    
    // Determine budget_id
    $pdo = getDB();
    $budget_id = $input['budget_id'] ?? null;
    if (!$budget_id) {
        $budgetStmt = $pdo->prepare("SELECT budget_id FROM budgets WHERE total_amount > used_amount ORDER BY budget_id LIMIT 1");
        $budgetStmt->execute();
        $budget = $budgetStmt->fetch(PDO::FETCH_ASSOC);
        $budget_id = $budget ? $budget['budget_id'] : 1;
    }
    echo "Selected budget_id: $budget_id\n";
    
    // Get ceiling_id
    $ceilingStmt = $pdo->prepare("SELECT ceiling_id FROM daily_ceilings WHERE budget_id = ? ORDER BY ceiling_id LIMIT 1");
    $ceilingStmt->execute([$budget_id]);
    $ceiling = $ceilingStmt->fetch(PDO::FETCH_ASSOC);
    $ceiling_id = $ceiling ? $ceiling['ceiling_id'] : 1;
    echo "Selected ceiling_id: $ceiling_id\n";
    
    $sql = "INSERT INTO assistance_requests (
                request_number, beneficiary_name, beneficiary_contact, beneficiary_address,
                assistance_type_id, budget_id, ceiling_id, amount, 
                status, date_requested, date_approved
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), CURDATE())";
    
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
    
    try {
        $stmt = executeQuery($sql, $params);
        if ($stmt) {
            $id = getLastInsertId();
            echo "SUCCESS: Created request with ID $id\n";
            
            // Clean up
            $pdo->prepare("DELETE FROM assistance_requests WHERE request_id = ?")->execute([$id]);
            echo "Test record cleaned up\n";
        } else {
            echo "FAILED: executeQuery returned false\n";
        }
    } catch (Exception $e) {
        echo "ERROR: " . $e->getMessage() . "\n";
    }
}

// Test the function
$input = [
    'beneficiary_name' => 'Test User',
    'assistance_type_id' => 1,
    'amount' => 1000,
    'auto_approve' => true
];

createAssistanceRequest($input);
?>
