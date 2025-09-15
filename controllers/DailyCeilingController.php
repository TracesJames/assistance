<?php
require_once __DIR__ . '/../config/database.php';

class DailyCeilingController {
    
    public function index() {
        $page = 'daily-ceiling';
        $pageTitle = 'Daily Ceiling';
        $pageSubtitle = 'Manage daily spending limits and monitoring';
        $currentPage = 'daily-ceiling';
        
        // Get daily ceiling data
        $ceilingData = $this->getDailyCeilingData();
        
        // Start output buffering
        ob_start();
        include __DIR__ . '/../views/daily-ceiling.php';
        $pageContent = ob_get_clean();
        
        // Include the layout
        include __DIR__ . '/../views/layout.php';
    }
    
    private function getDailyCeilingData() {
        // Get current ceiling settings
        $ceilingSql = "SELECT * FROM daily_ceiling_settings WHERE is_active = TRUE LIMIT 1";
        $ceiling = fetchOne($ceilingSql);
        
        if (!$ceiling) {
            // Create default ceiling if none exists
            $this->createDefaultCeiling();
            $ceiling = fetchOne($ceilingSql);
        }
        
        // Get today's spending by category
        $categorySpendingSql = "SELECT 
            ac.name as category_name,
            ac.id as assistance_type_id,
            COALESCE(SUM(ar.amount), 0) as total_spent,
            COUNT(ar.request_id) as request_count
        FROM assistance_categories ac
        LEFT JOIN assistance_requests ar ON ac.id = ar.assistance_type_id 
            AND ar.status = 'approved' 
            AND DATE(ar.created_at) = CURDATE()
        WHERE ac.is_active = TRUE
        GROUP BY ac.id, ac.name
        ORDER BY total_spent DESC";
        
        $categorySpending = fetchAll($categorySpendingSql);
        
        // Get total spending today
        $totalSpendingSql = "SELECT 
            COALESCE(SUM(amount), 0) as total_spent
        FROM assistance_requests 
        WHERE status = 'approved' 
        AND DATE(created_at) = CURDATE()";
        
        $totalSpending = fetchOne($totalSpendingSql);
        $totalSpent = $totalSpending ? $totalSpending['total_spent'] : 0;
        
        // Calculate utilization
        $currentCeiling = $ceiling ? $ceiling['ceiling_amount'] : 0;
        $utilizationPercentage = $currentCeiling > 0 ? round(($totalSpent / $currentCeiling) * 100, 1) : 0;
        
        // Get funding sources for recommended ceiling calculation
        $fundingSourcesSql = "SELECT SUM(budget) as total_budget FROM funding_sources WHERE status = 'Active'";
        $fundingSources = fetchOne($fundingSourcesSql);
        $totalBudget = $fundingSources ? $fundingSources['total_budget'] : 0;
        $recommendedCeiling = $totalBudget * 0.02; // 2% of total budget
        
        return [
            'current_ceiling' => $currentCeiling,
            'total_spent' => $totalSpent,
            'remaining_ceiling' => max(0, $currentCeiling - $totalSpent),
            'utilization_percentage' => $utilizationPercentage,
            'recommended_ceiling' => $recommendedCeiling,
            'total_budget' => $totalBudget,
            'category_spending' => $categorySpending,
            'ceiling_settings' => $ceiling
        ];
    }
    
    private function createDefaultCeiling() {
        $sql = "INSERT INTO daily_ceiling_settings (ceiling_amount, is_active, created_at) 
                VALUES (50000, TRUE, NOW())";
        executeQuery($sql);
    }
    
    public function updateCeiling() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['ceiling_amount']) || !is_numeric($input['ceiling_amount'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid ceiling amount']);
                exit;
            }
            
            $sql = "UPDATE daily_ceiling_settings SET ceiling_amount = ? WHERE is_active = TRUE";
            $result = executeQuery($sql, [$input['ceiling_amount']]);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Daily ceiling updated successfully']);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Failed to update daily ceiling']);
            }
        }
    }
}
?>
