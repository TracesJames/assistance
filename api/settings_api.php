<?php
// Start output buffering to prevent header issues
ob_start();

// Set headers first before any output
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'reset_transactions':
            $input = json_decode(file_get_contents('php://input'), true);
            $result = resetAllTransactions($input);
            echo json_encode($result);
            break;
            
        case 'reset_all_data':
            $input = json_decode(file_get_contents('php://input'), true);
            $result = resetAllData($input);
            echo json_encode($result);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function resetAllTransactions($data) {
    try {
        // Verify confirmation
        if (!isset($data['confirm']) || !$data['confirm']) {
            return ['success' => false, 'message' => 'Confirmation required'];
        }
        
        $pdo = getDB();
        
        // Start transaction
        $pdo->beginTransaction();
        
        try {
            // Disable foreign key checks temporarily
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            
            // Get counts before deletion for logging
            $counts = [];
            $tables = [
                'disbursements' => 'disbursements',
                'assistance_requests' => 'assistance requests',
                'daily_summaries' => 'daily summaries',
                'fund_daily_totals' => 'fund daily totals',
                'category_daily_totals' => 'category daily totals'
            ];
            
            foreach ($tables as $table => $description) {
                try {
                    $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
                    $counts[$table] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                } catch (Exception $e) {
                    // Table doesn't exist, skip it
                    $counts[$table] = 0;
                }
            }
            
            // Delete transaction-related data in correct order
            $deleteQueries = [
                "DELETE FROM disbursements",
                "DELETE FROM assistance_requests", 
                "DELETE FROM daily_summaries",
                "DELETE FROM fund_daily_totals",
                "DELETE FROM category_daily_totals"
            ];
            
            foreach ($deleteQueries as $query) {
                try {
                    $pdo->exec($query);
                } catch (Exception $e) {
                    // Table might not exist, continue with other deletions
                    error_log("Warning: Could not delete from table in query '$query': " . $e->getMessage());
                }
            }
            
            // Reset funding source used amounts
            try {
                $pdo->exec("UPDATE funding_sources SET used_amount = 0, updated_at = NOW()");
            } catch (Exception $e) {
                error_log("Warning: Could not reset funding sources: " . $e->getMessage());
            }
            
            // Reset assistance category totals
            try {
                $pdo->exec("UPDATE assistance_categories SET total_approved = 0, total_requests = 0, updated_at = NOW()");
            } catch (Exception $e) {
                error_log("Warning: Could not reset assistance categories: " . $e->getMessage());
            }
            
            // Re-enable foreign key checks
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            
            // Commit transaction
            $pdo->commit();
            
            // Prepare success message
            $totalDeleted = array_sum($counts);
            $message = "Successfully reset all transactions. Deleted $totalDeleted records: ";
            $details = [];
            foreach ($counts as $table => $count) {
                if ($count > 0) {
                    $details[] = "$count " . $tables[$table];
                }
            }
            $message .= implode(', ', $details);
            
            return [
                'success' => true, 
                'message' => $message,
                'deleted_counts' => $counts
            ];
            
        } catch (Exception $e) {
            // Re-enable foreign key checks before rollback
            try {
                $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            } catch (Exception $fkError) {
                error_log("Warning: Could not re-enable foreign key checks: " . $fkError->getMessage());
            }
            
            $pdo->rollback();
            throw $e;
        }
        
    } catch (Exception $e) {
        error_log("Error resetting transactions: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to reset transactions: ' . $e->getMessage()];
    }
}

function resetAllData($data) {
    try {
        // Verify confirmation
        if (!isset($data['confirm']) || !$data['confirm']) {
            return ['success' => false, 'message' => 'Confirmation required'];
        }
        
        $pdo = getDB();
        
        // Start transaction
        $pdo->beginTransaction();
        
        try {
            // Disable foreign key checks temporarily
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            
            // Get counts before deletion for logging
            $counts = [];
            $tables = [
                'disbursements' => 'disbursements',
                'assistance_requests' => 'assistance requests',
                'daily_summaries' => 'daily summaries',
                'fund_daily_totals' => 'fund daily totals',
                'category_daily_totals' => 'category daily totals',
                'daily_ceilings' => 'daily ceilings',
                'audit_log' => 'audit log',
                'budgets' => 'budgets',
                'funding_sources' => 'funding sources',
                'assistance_categories' => 'assistance categories',
                'daily_ceiling_settings' => 'daily ceiling settings'
            ];
            
            // Check which tables exist and get counts
            foreach ($tables as $table => $description) {
                try {
                    $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
                    $counts[$table] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                } catch (Exception $e) {
                    // Table doesn't exist, skip it
                    $counts[$table] = 0;
                }
            }
            
            // Delete all data in correct order (child tables first, then parent tables)
            $deleteQueries = [
                "DELETE FROM disbursements",
                "DELETE FROM assistance_requests", 
                "DELETE FROM daily_summaries",
                "DELETE FROM fund_daily_totals",
                "DELETE FROM category_daily_totals",
                "DELETE FROM daily_ceilings",
                "DELETE FROM audit_log",
                "DELETE FROM budgets",
                "DELETE FROM funding_sources",
                "DELETE FROM assistance_categories",
                "DELETE FROM daily_ceiling_settings"
            ];
            
            foreach ($deleteQueries as $query) {
                try {
                    $pdo->exec($query);
                } catch (Exception $e) {
                    // Table might not exist, continue with other deletions
                    error_log("Warning: Could not delete from table in query '$query': " . $e->getMessage());
                }
            }
            
            // Reset auto-increment counters for tables that exist
            $resetQueries = [
                "ALTER TABLE assistance_requests AUTO_INCREMENT = 1",
                "ALTER TABLE disbursements AUTO_INCREMENT = 1",
                "ALTER TABLE budgets AUTO_INCREMENT = 1",
                "ALTER TABLE daily_ceilings AUTO_INCREMENT = 1",
                "ALTER TABLE funding_sources AUTO_INCREMENT = 1",
                "ALTER TABLE assistance_categories AUTO_INCREMENT = 1",
                "ALTER TABLE daily_ceiling_settings AUTO_INCREMENT = 1",
                "ALTER TABLE audit_log AUTO_INCREMENT = 1"
            ];
            
            foreach ($resetQueries as $query) {
                try {
                    $pdo->exec($query);
                } catch (Exception $e) {
                    // Table might not exist, continue
                    error_log("Warning: Could not reset auto-increment for query '$query': " . $e->getMessage());
                }
            }
            
            // Re-enable foreign key checks
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            
            // Commit transaction
            $pdo->commit();
            
            // Prepare success message
            $totalDeleted = array_sum($counts);
            $message = "Successfully reset all data. Deleted $totalDeleted records: ";
            $details = [];
            foreach ($counts as $table => $count) {
                if ($count > 0) {
                    $details[] = "$count " . $tables[$table];
                }
            }
            $message .= implode(', ', $details);
            
            return [
                'success' => true, 
                'message' => $message,
                'deleted_counts' => $counts
            ];
            
        } catch (Exception $e) {
            // Re-enable foreign key checks before rollback
            try {
                $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            } catch (Exception $fkError) {
                error_log("Warning: Could not re-enable foreign key checks: " . $fkError->getMessage());
            }
            
            $pdo->rollback();
            throw $e;
        }
        
    } catch (Exception $e) {
        error_log("Error resetting all data: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to reset all data: ' . $e->getMessage()];
    }
}
?>
