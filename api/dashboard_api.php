<?php
// Start output buffering to prevent header issues
ob_start();

// Set headers first before any output
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../dashboard_functions.php';

try {
    $action = $_GET['action'] ?? 'get_dashboard_data';
    
    switch ($action) {
        case 'get_dashboard_data':
            $data = getDashboardData();
            
            // Ensure all numeric values are properly formatted
            if (isset($data['funding_sources'])) {
                foreach ($data['funding_sources'] as &$source) {
                    $source['budget'] = floatval($source['budget'] ?? 0);
                    $source['used'] = floatval($source['used'] ?? 0);
                    $source['remaining'] = floatval($source['remaining'] ?? 0);
                    $source['utilization'] = floatval($source['utilization'] ?? 0);
                }
            }
            
            if (isset($data['daily_summary'])) {
                $data['daily_summary']['total_approved'] = floatval($data['daily_summary']['total_approved'] ?? 0);
                $data['daily_summary']['available_funds'] = floatval($data['daily_summary']['available_funds'] ?? 0);
                $data['daily_summary']['utilization_rate'] = floatval($data['daily_summary']['utilization_rate'] ?? 0);
            }
            
            echo json_encode([
                'success' => true,
                'data' => $data,
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            break;
            
        case 'get_budget_overview':
            $data = getDashboardData();
            
            // Calculate budget overview metrics
            $totalBudget = 0;
            $totalUsed = 0;
            $totalAvailable = 0;
            
            foreach ($data['funding_sources'] as $source) {
                $totalBudget += floatval($source['budget'] ?? 0);
                $totalUsed += floatval($source['used'] ?? 0);
                $totalAvailable += floatval($source['remaining'] ?? 0);
            }
            
            $utilizationRate = $totalBudget > 0 ? round(($totalUsed / $totalBudget) * 100, 2) : 0;
            
            echo json_encode([
                'success' => true,
                'total_budget' => $totalBudget,
                'total_used' => $totalUsed,
                'available_funds' => $totalAvailable,
                'utilization_rate' => $utilizationRate,
                'funding_sources' => $data['funding_sources'],
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'message' => 'Invalid action'
            ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>

