<?php
require_once 'config/database.php';

class DashboardController {
    public function index() {
        $page = 'dashboard';
        $pageTitle = 'Dashboard';
        $pageSubtitle = 'Overview of assistance tracking and fund management';
        $currentPage = 'dashboard'; // Add this variable for layout.php
        
        // Include dashboard functions
        require_once __DIR__ . '/../dashboard_functions.php';
        
        // Get dashboard data using the comprehensive function
        $dashboardData = getDashboardData();
        
        // Start output buffering
        ob_start();
        include __DIR__ . '/../views/dashboard.php';
        $pageContent = ob_get_clean();
        
        // Include the layout
        include __DIR__ . '/../views/layout.php';
    }
    
    private function getDashboardData() {
        // Get funding sources from database
        $fundingSources = $this->getFundingSourcesFromDatabase();
        
        return [
            'assistance_categories' => [
                'medicine' => ['name' => 'Medicine', 'icon' => 'fas fa-pills', 'amount' => 0, 'color' => 'text-blue-600', 'bg_color' => 'bg-blue-50', 'hover_bg' => 'hover:bg-blue-100', 'border_color' => 'border-blue-200', 'hover_border' => 'hover:border-blue-300'],
                'hospitalization' => ['name' => 'Hospitalization', 'icon' => 'fas fa-hospital', 'amount' => 0, 'color' => 'text-green-600', 'bg_color' => 'bg-green-50', 'hover_bg' => 'hover:bg-green-100', 'border_color' => 'border-green-200', 'hover_border' => 'hover:border-green-300'],
                'educational' => ['name' => 'Educational', 'icon' => 'fas fa-graduation-cap', 'amount' => 0, 'color' => 'text-yellow-600', 'bg_color' => 'bg-yellow-50', 'hover_bg' => 'hover:bg-yellow-100', 'border_color' => 'border-yellow-200', 'hover_border' => 'hover:border-yellow-300'],
                'burial' => ['name' => 'Burial', 'icon' => 'fas fa-cross', 'amount' => 0, 'color' => 'text-gray-600', 'bg_color' => 'bg-gray-50', 'hover_bg' => 'hover:bg-gray-100', 'border_color' => 'border-gray-200', 'hover_border' => 'hover:border-gray-300'],
                'subsistence' => ['name' => 'Subsistence', 'icon' => 'fas fa-home', 'amount' => 0, 'color' => 'text-orange-600', 'bg_color' => 'bg-orange-50', 'hover_bg' => 'hover:bg-orange-100', 'border_color' => 'border-orange-200', 'hover_border' => 'hover:border-orange-300']
            ],
            'funding_sources' => $fundingSources,
            'daily_summary' => [
                'total_approved' => 0,
                'available_funds' => array_sum(array_column($fundingSources, 'remaining')),
                'utilization_rate' => $this->calculateUtilizationRate($fundingSources)
            ],
            'daily_ceiling' => $this->getDailyCeilingData()
        ];
    }
    
    private function getFundingSourcesFromDatabase() {
        $sources = fetchAll("SELECT * FROM funding_sources WHERE status = 'Active' ORDER BY name");
        $formattedSources = [];
        
        foreach ($sources as $source) {
            $formattedSources[] = [
                'name' => $source['name'],
                'budget' => $source['budget'],
                'used' => $source['allocated'],
                'remaining' => $source['remaining'],
                'utilization' => $source['utilization'],
                'status' => $source['status']
            ];
        }
        
        return $formattedSources;
    }
    
    private function calculateUtilizationRate($fundingSources) {
        $totalBudget = array_sum(array_column($fundingSources, 'budget'));
        $totalUsed = array_sum(array_column($fundingSources, 'used'));
        
        if ($totalBudget > 0) {
            return ($totalUsed / $totalBudget) * 100;
        }
        
        return 0;
    }
    
    private function getDailyCeilingData() {
        // Get current daily ceiling
        $ceilingSql = "SELECT ceiling_amount FROM daily_ceiling_settings WHERE is_active = TRUE LIMIT 1";
        $ceiling = fetchOne($ceilingSql);
        $currentCeiling = $ceiling ? $ceiling['ceiling_amount'] : 0;
        
        // Get total budget
        $budgetSql = "SELECT SUM(budget) as total FROM funding_sources WHERE status = 'Active'";
        $budget = fetchOne($budgetSql);
        $totalBudget = $budget ? $budget['total'] : 0;
        
        // Calculate recommended ceiling (2% of total budget)
        $recommendedCeiling = $totalBudget * 0.02;
        
        // Get today's spending
        $spendingSql = "SELECT COALESCE(SUM(ar.amount), 0) as total_spent
                        FROM assistance_requests ar 
                        WHERE ar.status = 'approved' 
                        AND DATE(ar.created_at) = CURDATE()";
        $spending = fetchOne($spendingSql);
        $totalSpent = $spending ? $spending['total_spent'] : 0;
        
        // Calculate utilization percentage
        $utilizationPercentage = $currentCeiling > 0 ? round(($totalSpent / $currentCeiling) * 100, 1) : 0;
        
        return [
            'current_ceiling' => $currentCeiling,
            'recommended_ceiling' => $recommendedCeiling,
            'total_budget' => $totalBudget,
            'today_spending' => $totalSpent,
            'utilization_percentage' => $utilizationPercentage
        ];
    }
}
?>
