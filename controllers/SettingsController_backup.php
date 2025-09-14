<?php
class SettingsController {
    public function index() {
        $page = 'settings';
        $pageTitle = 'Settings';
        $pageSubtitle = 'Configure system settings and preferences';
        
        // Get settings data
        $settingsData = $this->getSettingsData();
        
        // Start output buffering
        ob_start();
        include 'views/settings.php';
        $content = ob_get_clean();
        
        // Include the layout
        include 'views/layout.php';
    }
    
    private function getSettingsData() {
        // In a real application, this would come from a database
        return [
            'system_settings' => [
                'organization_name' => 'The City Government of Valencia, Bukidnon',
                'system_title' => 'Financial Assistance Disbursement Tracker',
                'currency' => 'PHP',
                'currency_symbol' => '₱',
                'timezone' => 'Asia/Manila',
                'date_format' => 'Y-m-d',
                'time_format' => 'H:i:s'
            ],
            'assistance_categories' => [
                'medicine' => ['name' => 'Medicine', 'enabled' => true, 'max_amount' => 10000],
                'hospitalization' => ['name' => 'Hospitalization', 'enabled' => true, 'max_amount' => 50000],
                'educational' => ['name' => 'Educational', 'enabled' => true, 'max_amount' => 25000],
                'burial' => ['name' => 'Burial', 'enabled' => true, 'max_amount' => 30000],
                'subsistence' => ['name' => 'Subsistence', 'enabled' => true, 'max_amount' => 15000]
            ],
            'funding_sources' => [
                'gad' => ['name' => 'GAD Fund', 'enabled' => true, 'budget_limit' => 500000],
                'cmo' => ['name' => 'CMO Fund', 'enabled' => true, 'budget_limit' => 300000]
            ]
        ];
    }
}
?>
