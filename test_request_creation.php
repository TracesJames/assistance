<?php
require_once 'config/database.php';

try {
    $pdo = getDB();
    
    // Test the complete logic
    $input = [
        'beneficiary_name' => 'Test User',
        'assistance_type_id' => 1,
        'amount' => 1000,
        'auto_approve' => true
    ];
    
    // Generate request number
    $request_number = 'TEST-' . date('YmdHis');
    
    // Determine budget_id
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
    
    $status = $input['auto_approve'] ? 'Approved' : 'Pending';
    
    // Test the insert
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
    
    echo "SQL: $sql\n";
    echo "Params: " . print_r($params, true) . "\n";
    
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute($params);
    
    if ($result) {
        $id = $pdo->lastInsertId();
        echo "SUCCESS: Inserted with ID $id\n";
        
        // Clean up
        $pdo->prepare("DELETE FROM assistance_requests WHERE request_id = ?")->execute([$id]);
        echo "Test record cleaned up.\n";
    } else {
        echo "FAILED: " . print_r($stmt->errorInfo(), true) . "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Code: " . $e->getCode() . "\n";
}
?>
