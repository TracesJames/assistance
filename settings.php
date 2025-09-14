<?php
// Settings page entry point
// This file ensures proper path resolution when accessing the settings page

// Set the current page
$currentPage = 'settings';

// Initialize the Settings Controller
require_once 'controllers/SettingsController.php';

// Create controller instance and handle the request
$controller = new SettingsController();

// Check if this is an API request
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    switch ($action) {
        case 'save':
            $controller->saveSettings();
            break;
        case 'reset':
            $controller->resetSettings();
            break;
        case 'categories':
            $controller->getCategories();
            break;
        case 'update_category':
            $controller->updateCategory();
            break;
        case 'reset_transactions':
            $controller->resetTransactions();
            break;
        case 'reset_all_data':
            $controller->resetAllData();
            break;
        default:
            $controller->index();
    }
} else {
    // Display the settings page
    $controller->index();
}
?>
