<?php
/**
 * Global Error Handler for Assistance Tracker
 * Handles all PHP errors and exceptions gracefully
 */

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors to users
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

// Custom error handler
function customErrorHandler($severity, $message, $file, $line) {
    $error = [
        'type' => 'PHP Error',
        'severity' => $severity,
        'message' => $message,
        'file' => $file,
        'line' => $line,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    // Log the error
    error_log("PHP Error: " . json_encode($error));
    
    // Return appropriate response for API calls
    if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
        // Only set headers if they haven't been sent yet
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json');
        }
        echo json_encode([
            'status' => 500,
            'message' => 'Internal server error',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }
    
    return false; // Let PHP handle the error normally
}

// Custom exception handler
function customExceptionHandler($exception) {
    $error = [
        'type' => 'Uncaught Exception',
        'message' => $exception->getMessage(),
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
        'trace' => $exception->getTraceAsString(),
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    // Log the exception
    error_log("Uncaught Exception: " . json_encode($error));
    
    // Return appropriate response for API calls
    if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
        // Only set headers if they haven't been sent yet
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json');
        }
        echo json_encode([
            'status' => 500,
            'message' => 'Internal server error',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }
    
    // For web pages, show a user-friendly error
    echo "<!DOCTYPE html>
    <html>
    <head>
        <title>Error - Assistance Tracker</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 40px; }
            .error { background: #f8f9fa; border: 1px solid #dee2e6; padding: 20px; border-radius: 5px; }
            .error h1 { color: #dc3545; }
        </style>
    </head>
    <body>
        <div class='error'>
            <h1>System Error</h1>
            <p>We're sorry, but something went wrong. Please try again later.</p>
            <p>If the problem persists, please contact the system administrator.</p>
        </div>
    </body>
    </html>";
    exit;
}

// Set the error handlers
set_error_handler('customErrorHandler');
set_exception_handler('customExceptionHandler');

// Handle fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        customErrorHandler($error['type'], $error['message'], $error['file'], $error['line']);
    }
});
?>
