<?php
// Reports page entry point
// This file ensures proper path resolution when accessing the reports page

// Set the current page
$currentPage = 'reports';

// Initialize the Reports Controller
require_once 'controllers/ReportsController.php';

// Create controller instance and handle the request
$controller = new ReportsController();

// Check if this is an export request
if (isset($_GET['format'])) {
    $controller->exportReport();
} else {
    // Display the reports page
    $controller->index();
}
?>
