<?php
// Simple Router for the Financial Assistance System
require_once 'error_handler.php';
require_once 'config/database.php';

// Get the requested page
$page = $_GET['page'] ?? 'dashboard';

// Route to appropriate controller
switch ($page) {
    case 'dashboard':
        require_once 'controllers/DashboardController.php';
        $controller = new DashboardController();
        $controller->index();
        break;
        
    case 'budget':
        require_once 'controllers/BudgetController.php';
        $controller = new BudgetController();
        $controller->index();
        break;
        
    case 'daily-ceiling':
        require_once 'controllers/DailyCeilingController.php';
        $controller = new DailyCeilingController();
        $controller->index();
        break;
        
    case 'reports':
        require_once 'controllers/ReportsController.php';
        $controller = new ReportsController();
        $controller->index();
        break;
        
    case 'settings':
        require_once 'controllers/SettingsController.php';
        $controller = new SettingsController();
        $controller->index();
        break;
        
    default:
        // Default to dashboard
        require_once 'controllers/DashboardController.php';
        $controller = new DashboardController();
        $controller->index();
        break;
}
?>
