<?php
/**
 * Assistance Tracker API
 * Handles all database operations for the Financial Assistance Disbursement Tracker
 * The City Government of Valencia, Bukidnon
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/database.php';

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($method) {
        case 'GET':
            handleGetRequest($action);
            break;
        case 'POST':
            handlePostRequest($action);
            break;
        case 'PUT':
            handlePutRequest($action);
            break;
        case 'DELETE':
            handleDeleteRequest($action);
            break;
        default:
            sendResponse(405, 'Method not allowed');
    }
} catch (Exception $e) {
    sendResponse(500, 'Internal server error: ' . $e->getMessage());
}

function handleGetRequest($action) {
    switch ($action) {
        case 'dashboard_data':
            getDashboardData();
            break;
        case 'funding_sources':
            getFundingSources();
            break;
        case 'assistance_categories':
            getAssistanceCategories();
            break;
        case 'daily_summary':
            getDailySummary();
            break;
        case 'assistance_requests':
            getAssistanceRequests();
            break;
        case 'disbursements':
            getDisbursements();
            break;
        case 'daily_ceiling':
            getDailyCeiling();
            break;
        case 'daily_ceiling_data':
            getDailyCeilingData();
            break;
        case 'reports':
            getReports();
            break;
        default:
            sendResponse(400, 'Invalid action');
    }
}

function handlePostRequest($action) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    switch ($action) {
        case 'create_request':
            createAssistanceRequest($input);
            break;
        case 'approve_request':
            approveAssistanceRequest($input);
            break;
        case 'create_disbursement':
            createDisbursement($input);
            break;
        case 'update_ceiling':
            updateDailyCeiling($input);
            break;
        case 'update_funds':
            updateFundingSources($input);
            break;
        default:
            sendResponse(400, 'Invalid action');
    }
}

function handlePutRequest($action) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    switch ($action) {
        case 'update_request':
            updateAssistanceRequest($input);
            break;
        case 'update_category':
            updateAssistanceCategory($input);
            break;
        default:
            sendResponse(400, 'Invalid action');
    }
}

function handleDeleteRequest($action) {
    $id = $_GET['id'] ?? null;
    
    switch ($action) {
        case 'delete_request':
            deleteAssistanceRequest($id);
            break;
        case 'delete_disbursement':
            deleteDisbursement($id);
            break;
        default:
            sendResponse(400, 'Invalid action');
    }
}

// =====================================================
// GET FUNCTIONS
// =====================================================

function getDashboardData() {
    $data = [
        'funding_sources' => getFundingSourcesData(),
        'assistance_categories' => getAssistanceCategoriesData(),
        'daily_summary' => getDailySummaryData(),
        'recent_requests' => getRecentRequests(),
        'stats' => getDashboardStats()
    ];
    
    sendResponse(200, 'Success', $data);
}

function getFundingSources() {
    $sql = "SELECT * FROM funding_sources WHERE is_active = TRUE ORDER BY name";
    $funds = fetchAll($sql);
    
    sendResponse(200, 'Success', $funds);
}

function getAssistanceCategories() {
    $sql = "SELECT * FROM assistance_categories WHERE is_active = TRUE ORDER BY name";
    $categories = fetchAll($sql);
    
    sendResponse(200, 'Success', $categories);
}

function getDailySummary() {
    $sql = "SELECT * FROM daily_summaries WHERE summary_date = CURDATE()";
    $summary = fetchOne($sql);
    
    if (!$summary) {
        // Create today's summary if it doesn't exist
        createTodaySummary();
        $summary = fetchOne($sql);
    }
    
    sendResponse(200, 'Success', $summary);
}

function getAssistanceRequests() {
    $status = $_GET['status'] ?? '';
    $category = $_GET['category'] ?? '';
    $date = $_GET['date'] ?? '';
    
    $where = [];
    $params = [];
    
    if ($status) {
        $where[] = "ar.status = ?";
        $params[] = $status;
    }
    
    if ($category) {
        $where[] = "ar.category_id = ?";
        $params[] = $category;
    }
    
    if ($date) {
        $where[] = "ar.request_date = ?";
        $params[] = $date;
    }
    
    $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    
    $sql = "SELECT ar.*, ac.name as category_name, fs.name as fund_source_name 
            FROM assistance_requests ar
            JOIN assistance_categories ac ON ar.category_id = ac.id
            JOIN funding_sources fs ON ar.fund_source_id = fs.id
            $whereClause
            ORDER BY ar.request_date DESC, ar.created_at DESC";
    
    $requests = fetchAll($sql, $params);
    
    sendResponse(200, 'Success', $requests);
}

function getDisbursements() {
    $date = $_GET['date'] ?? '';
    
    $where = [];
    $params = [];
    
    if ($date) {
        $where[] = "d.disbursement_date = ?";
        $params[] = $date;
    }
    
    $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    
    $sql = "SELECT d.*, ar.request_number, ar.beneficiary_name, ac.name as category_name, fs.name as fund_source_name
            FROM disbursements d
            JOIN assistance_requests ar ON d.request_id = ar.id
            JOIN assistance_categories ac ON ar.category_id = ac.id
            JOIN funding_sources fs ON ar.fund_source_id = fs.id
            $whereClause
            ORDER BY d.disbursement_date DESC, d.created_at DESC";
    
    $disbursements = fetchAll($sql, $params);
    
    sendResponse(200, 'Success', $disbursements);
}

function getDailyCeiling() {
    $sql = "SELECT * FROM daily_ceiling_settings WHERE is_active = TRUE LIMIT 1";
    $ceiling = fetchOne($sql);
    
    sendResponse(200, 'Success', $ceiling);
}

function getDailyCeilingData() {
    // Get current ceiling
    $ceilingSql = "SELECT ceiling_amount FROM daily_ceiling_settings WHERE is_active = TRUE LIMIT 1";
    $ceiling = fetchOne($ceilingSql);
    $currentCeiling = $ceiling ? $ceiling['ceiling_amount'] : 0;
    
    // Get total budget from funding sources
    $budgetSql = "SELECT SUM(budget) as total FROM funding_sources WHERE status = 'Active'";
    $budget = fetchOne($budgetSql);
    $totalBudget = $budget ? $budget['total'] : 0;
    
    // Get today's approved spending
    $spendingSql = "SELECT 
        COALESCE(SUM(approved_amount), 0) as total_spent
    FROM assistance_requests 
    WHERE status = 'approved' 
    AND DATE(created_at) = CURDATE()";
    $spending = fetchOne($spendingSql);
    $totalSpent = $spending ? $spending['total_spent'] : 0;
    
    // Get spending by category
    $categorySql = "SELECT 
        ac.name as category_name,
        COALESCE(SUM(ar.approved_amount), 0) as total_spent
    FROM assistance_categories ac
    LEFT JOIN assistance_requests ar ON ac.id = ar.category_id 
        AND ar.status = 'approved' 
        AND DATE(ar.created_at) = CURDATE()
    GROUP BY ac.id, ac.name
    ORDER BY total_spent DESC";
    $categorySpending = fetchAll($categorySql);
    
    // Calculate remaining ceiling
    $remainingCeiling = max(0, $currentCeiling - $totalSpent);
    
    // Calculate utilization percentage
    $utilizationPercentage = $currentCeiling > 0 ? round(($totalSpent / $currentCeiling) * 100, 1) : 0;
    
    // Calculate recommended ceiling (2% of total budget)
    $recommendedCeiling = $totalBudget * 0.02;
    
    $data = [
        'current_ceiling' => $currentCeiling,
        'total_budget' => $totalBudget,
        'total_spent' => $totalSpent,
        'remaining_ceiling' => $remainingCeiling,
        'utilization_percentage' => $utilizationPercentage,
        'recommended_ceiling' => $recommendedCeiling,
        'category_spending' => $categorySpending,
        'generated_at' => date('Y-m-d H:i:s')
    ];
    
    sendResponse(200, 'Success', $data);
}

function getReports() {
    $type = $_GET['type'] ?? 'monthly';
    $start_date = $_GET['start_date'] ?? date('Y-m-01');
    $end_date = $_GET['end_date'] ?? date('Y-m-t');
    
    switch ($type) {
        case 'monthly':
            $data = getMonthlyReport($start_date, $end_date);
            break;
        case 'category':
            $data = getCategoryReport($start_date, $end_date);
            break;
        case 'fund':
            $data = getFundReport($start_date, $end_date);
            break;
        default:
            sendResponse(400, 'Invalid report type');
            return;
    }
    
    sendResponse(200, 'Success', $data);
}

// =====================================================
// POST FUNCTIONS
// =====================================================

function createAssistanceRequest($input) {
    $required = ['beneficiary_name', 'category_id', 'fund_source_id', 'requested_amount'];
    
    if (!validateRequired($input, $required)) {
        sendResponse(400, 'Missing required fields');
        return;
    }
    
    // Check if this is an auto-approval request (from dashboard)
    $autoApprove = $input['auto_approve'] ?? false;
    $status = $autoApprove ? 'approved' : 'pending';
    $approvedAmount = $autoApprove ? $input['requested_amount'] : null;
    
    // Generate request number
    $request_number = generateRequestNumber();
    
    if ($autoApprove) {
        $sql = "INSERT INTO assistance_requests (
                    request_number, beneficiary_name, beneficiary_contact, beneficiary_address,
                    category_id, fund_source_id, requested_amount, approved_amount, 
                    status, request_date, approval_date
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), CURDATE())";
    } else {
        $sql = "INSERT INTO assistance_requests (
                    request_number, beneficiary_name, beneficiary_contact, beneficiary_address,
                    category_id, fund_source_id, requested_amount, approved_amount, 
                    status, request_date, approval_date
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), NULL)";
    }
    
    $params = [
        $request_number,
        $input['beneficiary_name'],
        $input['beneficiary_contact'] ?? '',
        $input['beneficiary_address'] ?? '',
        $input['category_id'],
        $input['fund_source_id'],
        $input['requested_amount'],
        $approvedAmount,
        $status
    ];
    
    if (executeQuery($sql, $params)) {
        $id = getLastInsertId();
        
        // If auto-approved, also update funding source allocation
        if ($autoApprove && isset($input['fund_source_id'])) {
            $updateFundSql = "UPDATE funding_sources 
                             SET allocated = allocated + ? 
                             WHERE id = ?";
            executeQuery($updateFundSql, [$input['requested_amount'], $input['fund_source_id']]);
        }
        
        $message = $autoApprove ? 'Request created and approved successfully' : 'Request created successfully';
        sendResponse(201, $message, [
            'id' => $id, 
            'request_number' => $request_number,
            'status' => $status,
            'approved_amount' => $approvedAmount
        ]);
    } else {
        sendResponse(500, 'Failed to create request');
    }
}

function approveAssistanceRequest($input) {
    $required = ['request_id', 'approved_amount', 'approved_by'];
    
    if (!validateRequired($input, $required)) {
        sendResponse(400, 'Missing required fields');
        return;
    }
    
    try {
        beginTransaction();
        
        $sql = "CALL ApproveAssistanceRequest(?, ?, ?)";
        $params = [$input['request_id'], $input['approved_amount'], $input['approved_by']];
        
        if (executeQuery($sql, $params)) {
            commitTransaction();
            sendResponse(200, 'Request approved successfully');
        } else {
            rollbackTransaction();
            sendResponse(500, 'Failed to approve request');
        }
    } catch (Exception $e) {
        rollbackTransaction();
        sendResponse(400, $e->getMessage());
    }
}

function createDisbursement($input) {
    $required = ['request_id', 'amount', 'disbursed_by', 'receipt_number'];
    
    if (!validateRequired($input, $required)) {
        sendResponse(400, 'Missing required fields');
        return;
    }
    
    // Generate disbursement number
    $disbursement_number = generateDisbursementNumber();
    
    $sql = "INSERT INTO disbursements (
                request_id, disbursement_number, amount, disbursement_date, 
                disbursed_by, receipt_number
            ) VALUES (?, ?, ?, CURDATE(), ?, ?)";
    
    $params = [
        $input['request_id'],
        $disbursement_number,
        $input['amount'],
        $input['disbursed_by'],
        $input['receipt_number']
    ];
    
    if (executeQuery($sql, $params)) {
        // Update request status to disbursed
        $updateSql = "UPDATE assistance_requests SET status = 'disbursed', disbursement_date = CURDATE() WHERE id = ?";
        executeQuery($updateSql, [$input['request_id']]);
        
        $id = getLastInsertId();
        sendResponse(201, 'Disbursement created successfully', ['id' => $id, 'disbursement_number' => $disbursement_number]);
    } else {
        sendResponse(500, 'Failed to create disbursement');
    }
}

function updateDailyCeiling($input) {
    if (!isset($input['ceiling_amount'])) {
        sendResponse(400, 'Missing ceiling amount');
        return;
    }
    
    $sql = "UPDATE daily_ceiling_settings SET ceiling_amount = ? WHERE is_active = TRUE";
    
    if (executeQuery($sql, [$input['ceiling_amount']])) {
        sendResponse(200, 'Daily ceiling updated successfully');
    } else {
        sendResponse(500, 'Failed to update daily ceiling');
    }
}

function updateFundingSources($input) {
    if (!isset($input['funds']) || !is_array($input['funds'])) {
        sendResponse(400, 'Invalid funds data');
        return;
    }
    
    try {
        beginTransaction();
        
        foreach ($input['funds'] as $fund) {
            if (!isset($fund['id']) || !isset($fund['budget'])) {
                throw new Exception('Invalid fund data');
            }
            
            $sql = "UPDATE funding_sources SET budget = ? WHERE id = ?";
            if (!executeQuery($sql, [$fund['budget'], $fund['id']])) {
                throw new Exception('Failed to update fund');
            }
        }
        
        commitTransaction();
        sendResponse(200, 'Funding sources updated successfully');
    } catch (Exception $e) {
        rollbackTransaction();
        sendResponse(500, 'Failed to update funding sources: ' . $e->getMessage());
    }
}

// =====================================================
// PUT FUNCTIONS
// =====================================================

function updateAssistanceRequest($input) {
    if (!isset($input['id'])) {
        sendResponse(400, 'Missing request ID');
        return;
    }
    
    $allowedFields = ['beneficiary_name', 'beneficiary_contact', 'beneficiary_address', 'notes'];
    $updates = [];
    $params = [];
    
    foreach ($allowedFields as $field) {
        if (isset($input[$field])) {
            $updates[] = "$field = ?";
            $params[] = $input[$field];
        }
    }
    
    if (empty($updates)) {
        sendResponse(400, 'No fields to update');
        return;
    }
    
    $params[] = $input['id'];
    $sql = "UPDATE assistance_requests SET " . implode(', ', $updates) . " WHERE id = ?";
    
    if (executeQuery($sql, $params)) {
        sendResponse(200, 'Request updated successfully');
    } else {
        sendResponse(500, 'Failed to update request');
    }
}

function updateAssistanceCategory($input) {
    if (!isset($input['id'])) {
        sendResponse(400, 'Missing category ID');
        return;
    }
    
    $allowedFields = ['name', 'description', 'max_amount', 'icon', 'color_class'];
    $updates = [];
    $params = [];
    
    foreach ($allowedFields as $field) {
        if (isset($input[$field])) {
            $updates[] = "$field = ?";
            $params[] = $input[$field];
        }
    }
    
    if (empty($updates)) {
        sendResponse(400, 'No fields to update');
        return;
    }
    
    $params[] = $input['id'];
    $sql = "UPDATE assistance_categories SET " . implode(', ', $updates) . " WHERE id = ?";
    
    if (executeQuery($sql, $params)) {
        sendResponse(200, 'Category updated successfully');
    } else {
        sendResponse(500, 'Failed to update category');
    }
}

// =====================================================
// DELETE FUNCTIONS
// =====================================================

function deleteAssistanceRequest($id) {
    if (!$id) {
        sendResponse(400, 'Missing request ID');
        return;
    }
    
    // Check if request can be deleted (not disbursed)
    $sql = "SELECT status FROM assistance_requests WHERE id = ?";
    $request = fetchOne($sql, [$id]);
    
    if (!$request) {
        sendResponse(404, 'Request not found');
        return;
    }
    
    if ($request['status'] === 'disbursed') {
        sendResponse(400, 'Cannot delete disbursed request');
        return;
    }
    
    $sql = "DELETE FROM assistance_requests WHERE id = ?";
    
    if (executeQuery($sql, [$id])) {
        sendResponse(200, 'Request deleted successfully');
    } else {
        sendResponse(500, 'Failed to delete request');
    }
}

function deleteDisbursement($id) {
    if (!$id) {
        sendResponse(400, 'Missing disbursement ID');
        return;
    }
    
    // Get disbursement details
    $sql = "SELECT request_id, amount FROM disbursements WHERE id = ?";
    $disbursement = fetchOne($sql, [$id]);
    
    if (!$disbursement) {
        sendResponse(404, 'Disbursement not found');
        return;
    }
    
    try {
        beginTransaction();
        
        // Delete disbursement
        $deleteSql = "DELETE FROM disbursements WHERE id = ?";
        if (!executeQuery($deleteSql, [$id])) {
            throw new Exception('Failed to delete disbursement');
        }
        
        // Update request status back to approved
        $updateSql = "UPDATE assistance_requests SET status = 'approved', disbursement_date = NULL WHERE id = ?";
        if (!executeQuery($updateSql, [$disbursement['request_id']])) {
            throw new Exception('Failed to update request status');
        }
        
        commitTransaction();
        sendResponse(200, 'Disbursement deleted successfully');
    } catch (Exception $e) {
        rollbackTransaction();
        sendResponse(500, 'Failed to delete disbursement: ' . $e->getMessage());
    }
}

// =====================================================
// HELPER FUNCTIONS
// =====================================================

function getFundingSourcesData() {
    $sql = "SELECT * FROM v_fund_status";
    return fetchAll($sql);
}

function getAssistanceCategoriesData() {
    $sql = "SELECT * FROM v_category_totals_today";
    return fetchAll($sql);
}

function getDailySummaryData() {
    $sql = "SELECT * FROM v_today_summary";
    $summary = fetchOne($sql);
    
    if (!$summary) {
        $summary = [
            'total_approved' => 0.00,
            'total_requests' => 0,
            'approved_requests' => 0,
            'disbursed_requests' => 0
        ];
    }
    
    // Get ceiling info
    $ceilingSql = "SELECT ceiling_amount FROM daily_ceiling_settings WHERE is_active = TRUE LIMIT 1";
    $ceiling = fetchOne($ceilingSql);
    $summary['ceiling_amount'] = $ceiling ? $ceiling['ceiling_amount'] : 0.00;
    $summary['ceiling_utilization'] = $summary['ceiling_amount'] > 0 ? 
        round(($summary['total_approved'] / $summary['ceiling_amount']) * 100, 2) : 0.00;
    
    return $summary;
}

function getRecentRequests() {
    $sql = "SELECT ar.*, ac.name as category_name, fs.name as fund_source_name
            FROM assistance_requests ar
            JOIN assistance_categories ac ON ar.category_id = ac.id
            JOIN funding_sources fs ON ar.fund_source_id = fs.id
            ORDER BY ar.created_at DESC
            LIMIT 10";
    
    return fetchAll($sql);
}

function getDashboardStats() {
    $sql = "SELECT 
                COUNT(*) as total_requests,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_requests,
                COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_requests,
                COUNT(CASE WHEN status = 'disbursed' THEN 1 END) as disbursed_requests,
                COALESCE(AVG(approved_amount), 0) as avg_amount
            FROM assistance_requests
            WHERE request_date = CURDATE()";
    
    return fetchOne($sql);
}

function createTodaySummary() {
    $sql = "INSERT INTO daily_summaries (summary_date, total_approved, total_disbursed, total_requests, total_approved_requests, ceiling_amount, ceiling_utilization)
            VALUES (CURDATE(), 0.00, 0.00, 0, 0, 
                    (SELECT ceiling_amount FROM daily_ceiling_settings WHERE is_active = TRUE LIMIT 1), 0.00)";
    
    executeQuery($sql);
}

function getMonthlyReport($start_date, $end_date) {
    $sql = "SELECT 
                DATE(ar.request_date) as date,
                COUNT(*) as total_requests,
                COUNT(CASE WHEN ar.status = 'approved' THEN 1 END) as approved_requests,
                COUNT(CASE WHEN ar.status = 'disbursed' THEN 1 END) as disbursed_requests,
                COALESCE(SUM(ar.approved_amount), 0) as total_approved,
                COALESCE(SUM(d.amount), 0) as total_disbursed
            FROM assistance_requests ar
            LEFT JOIN disbursements d ON ar.id = d.request_id
            WHERE ar.request_date BETWEEN ? AND ?
            GROUP BY DATE(ar.request_date)
            ORDER BY date";
    
    return fetchAll($sql, [$start_date, $end_date]);
}

function getCategoryReport($start_date, $end_date) {
    $sql = "SELECT 
                ac.name as category_name,
                COUNT(*) as total_requests,
                COUNT(CASE WHEN ar.status = 'approved' THEN 1 END) as approved_requests,
                COUNT(CASE WHEN ar.status = 'disbursed' THEN 1 END) as disbursed_requests,
                COALESCE(SUM(ar.approved_amount), 0) as total_approved,
                COALESCE(SUM(d.amount), 0) as total_disbursed
            FROM assistance_requests ar
            JOIN assistance_categories ac ON ar.category_id = ac.id
            LEFT JOIN disbursements d ON ar.id = d.request_id
            WHERE ar.request_date BETWEEN ? AND ?
            GROUP BY ac.id, ac.name
            ORDER BY total_approved DESC";
    
    return fetchAll($sql, [$start_date, $end_date]);
}

function getFundReport($start_date, $end_date) {
    $sql = "SELECT 
                fs.name as fund_name,
                COUNT(*) as total_requests,
                COALESCE(SUM(ar.approved_amount), 0) as total_approved,
                COALESCE(SUM(d.amount), 0) as total_disbursed,
                fs.budget,
                fs.used_amount,
                (fs.budget - fs.used_amount) as remaining_budget,
                CASE WHEN fs.budget > 0 THEN ROUND((fs.used_amount / fs.budget) * 100, 2) ELSE 0 END as utilization_rate
            FROM assistance_requests ar
            JOIN funding_sources fs ON ar.fund_source_id = fs.id
            LEFT JOIN disbursements d ON ar.id = d.request_id
            WHERE ar.request_date BETWEEN ? AND ?
            GROUP BY fs.id, fs.name, fs.budget, fs.used_amount
            ORDER BY total_approved DESC";
    
    return fetchAll($sql, [$start_date, $end_date]);
}

function generateRequestNumber() {
    $prefix = 'AR-' . date('Y');
    $sql = "SELECT COUNT(*) as count FROM assistance_requests WHERE YEAR(request_date) = YEAR(CURDATE())";
    $result = fetchOne($sql);
    $count = ($result ? $result['count'] : 0) + 1;
    
    return $prefix . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);
}

function generateDisbursementNumber() {
    $prefix = 'DIS-' . date('Y');
    $sql = "SELECT COUNT(*) as count FROM disbursements WHERE YEAR(disbursement_date) = YEAR(CURDATE())";
    $result = fetchOne($sql);
    $count = ($result ? $result['count'] : 0) + 1;
    
    return $prefix . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);
}

function validateRequired($input, $required) {
    foreach ($required as $field) {
        if (!isset($input[$field]) || empty($input[$field])) {
            return false;
        }
    }
    return true;
}

function sendResponse($status, $message, $data = null) {
    http_response_code($status);
    
    $response = [
        'status' => $status,
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    echo json_encode($response, JSON_PRETTY_PRINT);
    exit;
}
?>
