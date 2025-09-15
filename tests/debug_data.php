<?php
require_once 'config/database.php';

echo "Debugging Data Issues...\n\n";

try {
    // Check raw funding sources data
    echo "--- Raw Funding Sources ---\n";
    $rawSources = fetchAll("SELECT * FROM funding_sources WHERE status = 'Active'");
    foreach ($rawSources as $source) {
        echo "ID: " . $source['id'] . "\n";
        echo "Name: " . $source['name'] . "\n";
        echo "Budget: " . $source['budget'] . " (type: " . gettype($source['budget']) . ")\n";
        echo "Allocated: " . $source['allocated'] . " (type: " . gettype($source['allocated']) . ")\n";
        echo "---\n";
    }
    
    // Check assistance requests
    echo "\n--- Assistance Requests ---\n";
    $requests = fetchAll("SELECT id, budget_id, status, amount FROM assistance_requests");
    foreach ($requests as $request) {
        echo "ID: " . $request['id'] . ", Fund Source: " . $request['budget_id'] . 
             ", Status: " . $request['status'] . ", Amount: " . $request['amount'] . "\n";
    }
    
    // Check the enhanced query
    echo "\n--- Enhanced Query Results ---\n";
    $sql = "SELECT 
                fs.id, 
                fs.name, 
                fs.budget,
                COALESCE(SUM(CASE WHEN ar.status IN ('Approved', 'Processed', 'Disbursed') THEN ar.amount ELSE 0 END), 0) as used_amount,
                (fs.budget - COALESCE(SUM(CASE WHEN ar.status IN ('Approved', 'Processed', 'Disbursed') THEN ar.amount ELSE 0 END), 0)) as remaining_budget,
                CASE 
                    WHEN fs.budget > 0 THEN ROUND((COALESCE(SUM(CASE WHEN ar.status IN ('Approved', 'Processed', 'Disbursed') THEN ar.amount ELSE 0 END), 0) / fs.budget) * 100, 2)
                    ELSE 0 
                END as utilization_rate,
                COUNT(ar.request_id) as total_requests,
                SUM(CASE WHEN ar.status = 'Approved' THEN 1 ELSE 0 END) as approved_requests,
                SUM(CASE WHEN ar.status = 'Pending' THEN 1 ELSE 0 END) as pending_requests
            FROM funding_sources fs
            LEFT JOIN assistance_requests ar ON ar.budget_id = fs.id
            WHERE fs.status = 'Active'
            GROUP BY fs.id, fs.name, fs.budget
            ORDER BY fs.name";
    
    $enhancedSources = fetchAll($sql);
    foreach ($enhancedSources as $source) {
        echo "Name: " . $source['name'] . "\n";
        echo "  Budget: " . $source['budget'] . " (type: " . gettype($source['budget']) . ")\n";
        echo "  Used Amount: " . $source['used_amount'] . " (type: " . gettype($source['used_amount']) . ")\n";
        echo "  Remaining: " . $source['remaining_budget'] . " (type: " . gettype($source['remaining_budget']) . ")\n";
        echo "  Utilization: " . $source['utilization_rate'] . "% (type: " . gettype($source['utilization_rate']) . ")\n";
        echo "  Total Requests: " . $source['total_requests'] . "\n";
        echo "  Approved Requests: " . $source['approved_requests'] . "\n";
        echo "---\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
