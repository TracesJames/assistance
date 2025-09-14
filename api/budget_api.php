<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get_budget_data':
            $view = $_GET['view'] ?? 'yearly';
            $period = $_GET['period'] ?? date('Y');
            
            $data = getBudgetData($view, $period);
            echo json_encode(['success' => true, 'data' => $data]);
            break;
            
        case 'add_funding_source':
            $input = json_decode(file_get_contents('php://input'), true);
            $result = addFundingSource($input);
            echo json_encode($result);
            break;
            
        case 'update_funding_source':
            $input = json_decode(file_get_contents('php://input'), true);
            $result = updateFundingSource($input);
            echo json_encode($result);
            break;
            
        case 'delete_funding_source':
            $input = json_decode(file_get_contents('php://input'), true);
            $result = deleteFundingSource($input['id']);
            echo json_encode($result);
            break;
            
        case 'mark_funding_source_inactive':
            $input = json_decode(file_get_contents('php://input'), true);
            $result = markFundingSourceInactive($input['id']);
            echo json_encode($result);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function getBudgetData($view, $period) {
    $pdo = getDB();
    
    switch ($view) {
        case 'yearly':
            return getYearlyData($pdo, $period);
        case 'quarterly':
            return getQuarterlyData($pdo, $period);
        case 'monthly':
            return getMonthlyData($pdo, $period);
        case 'weekly':
            return getWeeklyData($pdo, $period);
        case 'daily':
            return getDailyData($pdo, $period);
        default:
            return getYearlyData($pdo, $period);
    }
}

function getYearlyData($pdo, $year) {
    // Get total budget from funding sources
    $budgetQuery = "SELECT SUM(budget) as total_budget FROM funding_sources WHERE status = 'Active'";
    $budgetStmt = $pdo->prepare($budgetQuery);
    $budgetStmt->execute();
    $totalBudget = $budgetStmt->fetch(PDO::FETCH_ASSOC)['total_budget'] ?? 0;
    
    // Get quarterly breakdown
    $quarterlyQuery = "
        SELECT 
            QUARTER(ar.created_at) as quarter,
            SUM(ar.approved_amount) as used_amount
        FROM assistance_requests ar
        WHERE YEAR(ar.created_at) = ? AND ar.status = 'approved'
        GROUP BY QUARTER(ar.created_at)
        ORDER BY quarter
    ";
    $quarterlyStmt = $pdo->prepare($quarterlyQuery);
    $quarterlyStmt->execute([$year]);
    $quarterlyData = $quarterlyStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate quarterly budget (divide yearly by 4)
    $quarterlyBudget = $totalBudget / 4;
    $totalUsed = 0;
    $breakdown = [];
    
    for ($i = 1; $i <= 4; $i++) {
        $used = 0;
        foreach ($quarterlyData as $data) {
            if ($data['quarter'] == $i) {
                $used = $data['used_amount'];
                $totalUsed += $used;
                break;
            }
        }
        
        $breakdown[] = [
            'label' => "Q$i",
            'budget' => $quarterlyBudget,
            'used' => $used
        ];
    }
    
    return [
        'total_budget' => $totalBudget,
        'total_used' => $totalUsed,
        'total_available' => $totalBudget - $totalUsed,
        'utilization' => $totalBudget > 0 ? round(($totalUsed / $totalBudget) * 100, 1) : 0,
        'breakdown' => $breakdown
    ];
}

function getQuarterlyData($pdo, $quarter) {
    $year = date('Y');
    $quarterNum = (int)$quarter;
    
    // Calculate month range for quarter
    $startMonth = ($quarterNum - 1) * 3 + 1;
    $endMonth = $quarterNum * 3;
    
    // Get total budget
    $budgetQuery = "SELECT SUM(budget) as total_budget FROM funding_sources WHERE status = 'Active'";
    $budgetStmt = $pdo->prepare($budgetQuery);
    $budgetStmt->execute();
    $totalBudget = $budgetStmt->fetch(PDO::FETCH_ASSOC)['total_budget'] ?? 0;
    
    // Get monthly breakdown for quarter
    $monthlyQuery = "
        SELECT 
            MONTH(ar.created_at) as month,
            SUM(ar.approved_amount) as used_amount
        FROM assistance_requests ar
        WHERE YEAR(ar.created_at) = ? 
        AND MONTH(ar.created_at) BETWEEN ? AND ?
        AND ar.status = 'approved'
        GROUP BY MONTH(ar.created_at)
        ORDER BY month
    ";
    $monthlyStmt = $pdo->prepare($monthlyQuery);
    $monthlyStmt->execute([$year, $startMonth, $endMonth]);
    $monthlyData = $monthlyStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate monthly budget (divide quarterly by 3)
    $quarterlyBudget = $totalBudget / 4;
    $monthlyBudget = $quarterlyBudget / 3;
    $totalUsed = 0;
    $breakdown = [];
    
    $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    
    for ($i = $startMonth; $i <= $endMonth; $i++) {
        $used = 0;
        foreach ($monthlyData as $data) {
            if ($data['month'] == $i) {
                $used = $data['used_amount'];
                $totalUsed += $used;
                break;
            }
        }
        
        $breakdown[] = [
            'label' => $monthNames[$i - 1],
            'budget' => $monthlyBudget,
            'used' => $used
        ];
    }
    
    return [
        'total_budget' => $quarterlyBudget,
        'total_used' => $totalUsed,
        'total_available' => $quarterlyBudget - $totalUsed,
        'utilization' => $quarterlyBudget > 0 ? round(($totalUsed / $quarterlyBudget) * 100, 1) : 0,
        'breakdown' => $breakdown
    ];
}

function getMonthlyData($pdo, $month) {
    $year = date('Y');
    $monthNum = date('n'); // Current month if not specified
    
    // Get total budget
    $budgetQuery = "SELECT SUM(budget) as total_budget FROM funding_sources WHERE status = 'Active'";
    $budgetStmt = $pdo->prepare($budgetQuery);
    $budgetStmt->execute();
    $totalBudget = $budgetStmt->fetch(PDO::FETCH_ASSOC)['total_budget'] ?? 0;
    
    // Get weekly breakdown for month
    $weeklyQuery = "
        SELECT 
            WEEK(ar.created_at) as week,
            SUM(ar.approved_amount) as used_amount
        FROM assistance_requests ar
        WHERE YEAR(ar.created_at) = ? 
        AND MONTH(ar.created_at) = ?
        AND ar.status = 'approved'
        GROUP BY WEEK(ar.created_at)
        ORDER BY week
    ";
    $weeklyStmt = $pdo->prepare($weeklyQuery);
    $weeklyStmt->execute([$year, $monthNum]);
    $weeklyData = $weeklyStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate weekly budget (divide monthly by 4)
    $monthlyBudget = $totalBudget / 12;
    $weeklyBudget = $monthlyBudget / 4;
    $totalUsed = 0;
    $breakdown = [];
    
    for ($i = 1; $i <= 4; $i++) {
        $used = 0;
        foreach ($weeklyData as $data) {
            if ($data['week'] == $i) {
                $used = $data['used_amount'];
                $totalUsed += $used;
                break;
            }
        }
        
        $breakdown[] = [
            'label' => "Week $i",
            'budget' => $weeklyBudget,
            'used' => $used
        ];
    }
    
    return [
        'total_budget' => $monthlyBudget,
        'total_used' => $totalUsed,
        'total_available' => $monthlyBudget - $totalUsed,
        'utilization' => $monthlyBudget > 0 ? round(($totalUsed / $monthlyBudget) * 100, 1) : 0,
        'breakdown' => $breakdown
    ];
}

function getWeeklyData($pdo, $week) {
    $year = date('Y');
    $weekNum = date('W'); // Current week if not specified
    
    // Get total budget
    $budgetQuery = "SELECT SUM(budget) as total_budget FROM funding_sources WHERE status = 'Active'";
    $budgetStmt = $pdo->prepare($budgetQuery);
    $budgetStmt->execute();
    $totalBudget = $budgetStmt->fetch(PDO::FETCH_ASSOC)['total_budget'] ?? 0;
    
    // Get daily breakdown for week
    $dailyQuery = "
        SELECT 
            DAYOFWEEK(ar.created_at) as day,
            SUM(ar.approved_amount) as used_amount
        FROM assistance_requests ar
        WHERE YEAR(ar.created_at) = ? 
        AND WEEK(ar.created_at) = ?
        AND ar.status = 'approved'
        GROUP BY DAYOFWEEK(ar.created_at)
        ORDER BY day
    ";
    $dailyStmt = $pdo->prepare($dailyQuery);
    $dailyStmt->execute([$year, $weekNum]);
    $dailyData = $dailyStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate daily budget (divide weekly by 5 workdays)
    $weeklyBudget = $totalBudget / 52; // 52 weeks per year
    $dailyBudget = $weeklyBudget / 5; // 5 workdays per week
    $totalUsed = 0;
    $breakdown = [];
    
    $dayNames = ['', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    
    for ($i = 2; $i <= 6; $i++) { // Monday to Friday
        $used = 0;
        foreach ($dailyData as $data) {
            if ($data['day'] == $i) {
                $used = $data['used_amount'];
                $totalUsed += $used;
                break;
            }
        }
        
        $breakdown[] = [
            'label' => $dayNames[$i],
            'budget' => $dailyBudget,
            'used' => $used
        ];
    }
    
    return [
        'total_budget' => $weeklyBudget,
        'total_used' => $totalUsed,
        'total_available' => $weeklyBudget - $totalUsed,
        'utilization' => $weeklyBudget > 0 ? round(($totalUsed / $weeklyBudget) * 100, 1) : 0,
        'breakdown' => $breakdown
    ];
}

function getDailyData($pdo, $date) {
    $dateStr = $date ?? date('Y-m-d');
    
    // Get total budget
    $budgetQuery = "SELECT SUM(budget) as total_budget FROM funding_sources WHERE status = 'Active'";
    $budgetStmt = $pdo->prepare($budgetQuery);
    $budgetStmt->execute();
    $totalBudget = $budgetStmt->fetch(PDO::FETCH_ASSOC)['total_budget'] ?? 0;
    
    // Get hourly breakdown for day
    $hourlyQuery = "
        SELECT 
            HOUR(ar.created_at) as hour,
            SUM(ar.approved_amount) as used_amount
        FROM assistance_requests ar
        WHERE DATE(ar.created_at) = ? 
        AND ar.status = 'approved'
        GROUP BY HOUR(ar.created_at)
        ORDER BY hour
    ";
    $hourlyStmt = $pdo->prepare($hourlyQuery);
    $hourlyStmt->execute([$dateStr]);
    $hourlyData = $hourlyStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate hourly budget (divide daily by 24)
    $dailyBudget = $totalBudget / 365; // 365 days per year
    $hourlyBudget = $dailyBudget / 24; // 24 hours per day
    $totalUsed = 0;
    $breakdown = [];
    
    // Sample hours for display
    $sampleHours = [0, 6, 12, 18];
    
    foreach ($sampleHours as $hour) {
        $used = 0;
        foreach ($hourlyData as $data) {
            if ($data['hour'] == $hour) {
                $used = $data['used_amount'];
                $totalUsed += $used;
                break;
            }
        }
        
        $breakdown[] = [
            'label' => sprintf('%02d:00', $hour),
            'budget' => $hourlyBudget,
            'used' => $used
        ];
    }
    
    return [
        'total_budget' => $dailyBudget,
        'total_used' => $totalUsed,
        'total_available' => $dailyBudget - $totalUsed,
        'utilization' => $dailyBudget > 0 ? round(($totalUsed / $dailyBudget) * 100, 1) : 0,
        'breakdown' => $breakdown
    ];
}

// CRUD Functions for Funding Sources
function addFundingSource($data) {
    try {
        $pdo = getDB();
        
        // Validate required fields
        if (empty($data['name']) || !isset($data['budget'])) {
            return ['success' => false, 'message' => 'Name and budget are required'];
        }
        
        // Check if name already exists
        $checkStmt = $pdo->prepare("SELECT id FROM funding_sources WHERE name = ?");
        $checkStmt->execute([$data['name']]);
        if ($checkStmt->fetch()) {
            return ['success' => false, 'message' => 'A funding source with this name already exists'];
        }
        
        // Insert new funding source
        $sql = "INSERT INTO funding_sources (name, budget, description, start_date, end_date, status, created_at) 
                VALUES (?, ?, ?, ?, ?, 'Active', NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['name'],
            $data['budget'],
            $data['description'] ?? '',
            $data['start_date'] ?? null,
            $data['end_date'] ?? null
        ]);
        
        return ['success' => true, 'message' => 'Funding source added successfully', 'id' => $pdo->lastInsertId()];
        
    } catch (Exception $e) {
        error_log("Error adding funding source: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to add funding source: ' . $e->getMessage()];
    }
}

function updateFundingSource($data) {
    try {
        $pdo = getDB();
        
        // Validate required fields
        if (empty($data['id']) || empty($data['name']) || !isset($data['budget'])) {
            return ['success' => false, 'message' => 'ID, name, and budget are required'];
        }
        
        // Check if name already exists for other sources
        $checkStmt = $pdo->prepare("SELECT id FROM funding_sources WHERE name = ? AND id != ?");
        $checkStmt->execute([$data['name'], $data['id']]);
        if ($checkStmt->fetch()) {
            return ['success' => false, 'message' => 'A funding source with this name already exists'];
        }
        
        // Update funding source
        $sql = "UPDATE funding_sources 
                SET name = ?, budget = ?, description = ?, start_date = ?, end_date = ?, updated_at = NOW() 
                WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['name'],
            $data['budget'],
            $data['description'] ?? '',
            $data['start_date'] ?? null,
            $data['end_date'] ?? null,
            $data['id']
        ]);
        
        if ($stmt->rowCount() > 0) {
            return ['success' => true, 'message' => 'Funding source updated successfully'];
        } else {
            return ['success' => false, 'message' => 'Funding source not found or no changes made'];
        }
        
    } catch (Exception $e) {
        error_log("Error updating funding source: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to update funding source: ' . $e->getMessage()];
    }
}

function deleteFundingSource($id) {
    try {
        $pdo = getDB();
        
        // First, get the funding source name for better error messages
        $nameStmt = $pdo->prepare("SELECT name FROM funding_sources WHERE id = ?");
        $nameStmt->execute([$id]);
        $fundingSource = $nameStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$fundingSource) {
            return ['success' => false, 'message' => 'Funding source not found'];
        }
        
        $sourceName = $fundingSource['name'];
        
        // Check if funding source has any associated requests
        $checkStmt = $pdo->prepare("SELECT COUNT(*) as count FROM assistance_requests WHERE fund_source_id = ?");
        $checkStmt->execute([$id]);
        $requestCount = $checkStmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        if ($requestCount > 0) {
            return [
                'success' => false, 
                'message' => "Cannot delete \"$sourceName\". It has $requestCount associated assistance request(s).",
                'error_type' => 'has_associated_requests',
                'request_count' => $requestCount,
                'source_name' => $sourceName,
                'suggestions' => [
                    'Transfer the associated requests to another funding source first',
                    'Mark the funding source as inactive instead of deleting it',
                    'Contact the administrator if you need to force delete'
                ]
            ];
        }
        
        // Soft delete by setting status to inactive
        $sql = "UPDATE funding_sources SET status = 'Inactive', updated_at = NOW() WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        
        if ($stmt->rowCount() > 0) {
            return ['success' => true, 'message' => "Funding source \"$sourceName\" has been successfully deleted"];
        } else {
            return ['success' => false, 'message' => 'Funding source not found or already deleted'];
        }
        
    } catch (Exception $e) {
        error_log("Error deleting funding source: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to delete funding source: ' . $e->getMessage()];
    }
}

function markFundingSourceInactive($id) {
    try {
        $pdo = getDB();
        
        // Get the funding source name for better messages
        $nameStmt = $pdo->prepare("SELECT name FROM funding_sources WHERE id = ?");
        $nameStmt->execute([$id]);
        $fundingSource = $nameStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$fundingSource) {
            return ['success' => false, 'message' => 'Funding source not found'];
        }
        
        $sourceName = $fundingSource['name'];
        
        // Mark as inactive
        $sql = "UPDATE funding_sources SET status = 'Inactive', updated_at = NOW() WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        
        if ($stmt->rowCount() > 0) {
            return ['success' => true, 'message' => "Funding source \"$sourceName\" has been marked as inactive"];
        } else {
            return ['success' => false, 'message' => 'Funding source not found or already inactive'];
        }
        
    } catch (Exception $e) {
        error_log("Error marking funding source as inactive: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to mark funding source as inactive: ' . $e->getMessage()];
    }
}
?>
