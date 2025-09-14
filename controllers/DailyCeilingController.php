<?php
class DailyCeilingController {
    public function index() {
        $page = 'daily-ceiling';
        $pageTitle = 'Daily Ceiling';
        $pageSubtitle = 'Manage daily spending limits and ceilings';
        
        // Get daily ceiling data
        $dailyCeilingData = $this->getDailyCeilingData();
        
        // Start output buffering
        ob_start();
        include 'views/daily-ceiling.php';
        $content = ob_get_clean();
        
        // Include the layout
        include 'views/layout.php';
    }
    
    private function getDailyCeilingData() {
        // In a real application, this would come from a database
        return [
            'current_ceiling' => 50000,
            'daily_spending' => [
                'medicine' => 0,
                'hospitalization' => 0,
                'educational' => 0,
                'burial' => 0,
                'subsistence' => 0
            ],
            'remaining_budget' => 50000,
            'utilization_percentage' => 0
        ];
    }
}
?>
