<?php
// Clean, efficient API with proper error handling
error_reporting(0);
ini_set('display_errors', 0);

// Start output buffering to prevent header issues
ob_start();

// Set JSON headers first before any output
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

// Load database configuration
require_once __DIR__ . '/../config/database.php';

// Simple response function
function jsonResponse($data, $httpCode = 200) {
    http_response_code($httpCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $action = $_GET['action'] ?? '';
    
    // Test database connection
    $pdo = getDB();
    if (!$pdo) {
        jsonResponse([
            'success' => false,
            'message' => 'Database connection failed. Please start MySQL service.',
            'error_type' => 'database_error'
        ], 503);
    }
    
    switch ($action) {
        case 'get_budget_data':
            $view = $_GET['view'] ?? 'yearly';
            $period = $_GET['period'] ?? date('Y');
            $data = getBudgetData($view, $period);
            jsonResponse(['success' => true, 'data' => $data]);
            break;
            
        case 'add_funding_source':
            $input = json_decode(file_get_contents('php://input'), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                jsonResponse(['success' => false, 'message' => 'Invalid JSON input'], 400);
            }
            $result = addFundingSource($input);
            jsonResponse($result);
            break;
            
        case 'update_funding_source':
            $input = json_decode(file_get_contents('php://input'), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                jsonResponse(['success' => false, 'message' => 'Invalid JSON input'], 400);
            }
            $result = updateFundingSource($input);
            jsonResponse($result);
            break;
            
        case 'delete_funding_source':
            $input = json_decode(file_get_contents('php://input'), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                jsonResponse(['success' => false, 'message' => 'Invalid JSON input'], 400);
            }
            $result = deleteFundingSource($input['id']);
            jsonResponse($result);
            break;
            
        case 'mark_funding_source_inactive':
            $input = json_decode(file_get_contents('php://input'), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                jsonResponse(['success' => false, 'message' => 'Invalid JSON input'], 400);
            }
            $result = markFundingSourceInactive($input['id']);
            jsonResponse($result);
            break;
            
        case 'delete_funding_source_with_cascade':
            $input = json_decode(file_get_contents('php://input'), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                jsonResponse(['success' => false, 'message' => 'Invalid JSON input'], 400);
            }
            $result = deleteFundingSourceWithCascade($input['id'], $input['reassign_to'] ?? null);
            jsonResponse($result);
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
    }
} catch (Exception $e) {
    jsonResponse([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage(),
        'error_type' => 'api_error'
    ], 500);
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
            QUARTER(ar.date_requested) as quarter,
            SUM(ar.amount) as used_amount
        FROM assistance_requests ar
        WHERE YEAR(ar.date_requested) = ? AND ar.status = 'Approved'
        GROUP BY QUARTER(ar.date_requested)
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
            MONTH(ar.date_requested) as month,
            SUM(ar.amount) as used_amount
        FROM assistance_requests ar
        WHERE YEAR(ar.date_requested) = ? 
        AND MONTH(ar.date_requested) BETWEEN ? AND ?
        AND ar.status = 'Approved'
        GROUP BY MONTH(ar.date_requested)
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
            WEEK(ar.date_requested) as week,
            SUM(ar.amount) as used_amount
        FROM assistance_requests ar
        WHERE YEAR(ar.date_requested) = ? 
        AND MONTH(ar.date_requested) = ?
        AND ar.status = 'Approved'
        GROUP BY WEEK(ar.date_requested)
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
            DAYOFWEEK(ar.date_requested) as day,
            SUM(ar.amount) as used_amount
        FROM assistance_requests ar
        WHERE YEAR(ar.date_requested) = ? 
        AND WEEK(ar.date_requested) = ?
        AND ar.status = 'Approved'
        GROUP BY DAYOFWEEK(ar.date_requested)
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
            HOUR(ar.date_requested) as hour,
            SUM(ar.amount) as used_amount
        FROM assistance_requests ar
        WHERE DATE(ar.date_requested) = ? 
        AND ar.status = 'Approved'
        GROUP BY HOUR(ar.date_requested)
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
        
        // Allow duplicate names - no need to check for existing names
        
        // Insert new funding source
        $sql = "INSERT INTO funding_sources (name, budget, description, status, created_at) 
                VALUES (?, ?, ?, 'Active', NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['name'],
            $data['budget'],
            $data['description'] ?? ''
        ]);
        
        $fundingSourceId = $pdo->lastInsertId();
        
        // Create corresponding budget record for today
        $budgetSql = "INSERT INTO budgets (funding_source_id, total_amount, date_set) VALUES (?, ?, ?)";
        $budgetStmt = $pdo->prepare($budgetSql);
        $budgetStmt->execute([$fundingSourceId, $data['budget'], date('Y-m-d')]);
        
        $budgetId = $pdo->lastInsertId();
        
        // Create corresponding daily ceiling record
        $ceilingSql = "INSERT INTO daily_ceilings (budget_id, amount_limit, date_set) VALUES (?, 50000.00, ?)";
        $ceilingStmt = $pdo->prepare($ceilingSql);
        $ceilingStmt->execute([$budgetId, date('Y-m-d')]);
        
        return ['success' => true, 'message' => 'Funding source added successfully', 'id' => $fundingSourceId];
        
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
        
        // Allow duplicate names - no need to check for existing names
        
        // Update funding source
        $sql = "UPDATE funding_sources 
                SET name = ?, budget = ?, description = ?, updated_at = NOW() 
                WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['name'],
            $data['budget'],
            $data['description'] ?? '',
            $data['id']
        ]);
        
        // Update corresponding budget record for today
        $budgetSql = "UPDATE budgets SET total_amount = ? WHERE funding_source_id = ? AND date_set = ?";
        $budgetStmt = $pdo->prepare($budgetSql);
        $budgetStmt->execute([$data['budget'], $data['id'], date('Y-m-d')]);
        
        // If no budget record exists for today, create one
        if ($budgetStmt->rowCount() == 0) {
            $insertBudgetSql = "INSERT INTO budgets (funding_source_id, total_amount, date_set) VALUES (?, ?, ?)";
            $insertBudgetStmt = $pdo->prepare($insertBudgetSql);
            $insertBudgetStmt->execute([$data['id'], $data['budget'], date('Y-m-d')]);
        }
        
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
        
        // Check for related assistance requests first (through budgets table)
        $requestsStmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM assistance_requests ar 
            JOIN budgets b ON ar.budget_id = b.budget_id 
            WHERE b.funding_source_id = ?
        ");
        $requestsStmt->execute([$id]);
        $requestsCount = $requestsStmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        if ($requestsCount > 0) {
            return [
                'success' => false, 
                'message' => "Cannot delete funding source \"$sourceName\". It is currently being used by $requestsCount assistance request(s). Please reassign or delete those requests first.",
                'has_dependencies' => true,
                'dependency_count' => $requestsCount
            ];
        }
        
        // Check for budget allocations (these will be automatically deleted)
        $allocationsStmt = $pdo->prepare("SELECT COUNT(*) as count FROM budgets WHERE funding_source_id = ?");
        $allocationsStmt->execute([$id]);
        $allocationsCount = $allocationsStmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Note: Budget allocations will be automatically deleted with the funding source
        // due to the CASCADE constraint in the database
        
        // If we reach here, it's safe to delete
        try {
            $pdo->beginTransaction();
            
            // Delete related fund_daily_totals records (no CASCADE constraint)
            $deleteTotalsSql = "DELETE FROM fund_daily_totals WHERE fund_source_id = ?";
            $deleteTotalsStmt = $pdo->prepare($deleteTotalsSql);
            $deleteTotalsStmt->execute([$id]);
            
            // Delete the funding source (this will CASCADE delete budgets and daily_ceilings)
            $sql = "DELETE FROM funding_sources WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);
            
            if ($stmt->rowCount() > 0) {
                $pdo->commit();
                return ['success' => true, 'message' => "Funding source \"$sourceName\" has been deleted successfully"];
            } else {
                $pdo->rollback();
                return ['success' => false, 'message' => 'Funding source not found or already deleted'];
            }
            
        } catch (Exception $e) {
            $pdo->rollback();
            error_log("Error deleting funding source: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to delete funding source: ' . $e->getMessage()];
        }
        
    } catch (Exception $e) {
        error_log("Error deleting funding source: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to delete funding source: ' . $e->getMessage()];
    }
}

function deleteFundingSourceWithCascade($id, $reassignToId = null) {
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
        
        // If reassign_to is provided, reassign assistance requests
        if ($reassignToId) {
            // Verify the target funding source exists
            $targetStmt = $pdo->prepare("SELECT name FROM funding_sources WHERE id = ?");
            $targetStmt->execute([$reassignToId]);
            $targetSource = $targetStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$targetSource) {
                return ['success' => false, 'message' => 'Target funding source for reassignment not found'];
            }
            
            try {
                $pdo->beginTransaction();
                
                // Reassign assistance requests
                $reassignStmt = $pdo->prepare("UPDATE assistance_requests SET budget_id = ? WHERE budget_id = ?");
                $reassignStmt->execute([$reassignToId, $id]);
                $reassignedCount = $reassignStmt->rowCount();
                
                // Delete the funding source
                $deleteStmt = $pdo->prepare("DELETE FROM funding_sources WHERE id = ?");
                $deleteStmt->execute([$id]);
                
                if ($deleteStmt->rowCount() > 0) {
                    $pdo->commit();
                    $message = "Funding source \"$sourceName\" has been deleted successfully";
                    if ($reassignedCount > 0) {
                        $message .= ". $reassignedCount assistance request(s) reassigned to \"{$targetSource['name']}\".";
                    }
                    return ['success' => true, 'message' => $message];
                } else {
                    $pdo->rollback();
                    return ['success' => false, 'message' => 'Funding source not found or already deleted'];
                }
                
            } catch (Exception $e) {
                $pdo->rollback();
                error_log("Error deleting funding source with cascade: " . $e->getMessage());
                return ['success' => false, 'message' => 'Failed to delete funding source: ' . $e->getMessage()];
            }
        } else {
            // No reassignment - just delete (this will fail if there are dependencies)
            return deleteFundingSource($id);
        }
        
    } catch (Exception $e) {
        error_log("Error deleting funding source with cascade: " . $e->getMessage());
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
