<?php
require_once '../config/database.php';

header('Content-Type: application/json');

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
            // Get counts before deletion for logging
            $counts = [];
            $tables = [
                'assistance_requests' => 'assistance requests',
                'disbursements' => 'disbursements',
                'daily_summaries' => 'daily summaries',
                'fund_daily_totals' => 'fund daily totals'
            ];
            
            foreach ($tables as $table => $description) {
                $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
                $counts[$table] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            }
            
            // Delete transaction-related data
            $deleteQueries = [
                "DELETE FROM disbursements",
                "DELETE FROM assistance_requests", 
                "DELETE FROM daily_summaries",
                "DELETE FROM fund_daily_totals"
            ];
            
            foreach ($deleteQueries as $query) {
                $pdo->exec($query);
            }
            
            // Reset funding source used amounts
            $pdo->exec("UPDATE funding_sources SET used_amount = 0, updated_at = NOW()");
            
            // Reset assistance category totals
            $pdo->exec("UPDATE assistance_categories SET total_approved = 0, total_requests = 0, updated_at = NOW()");
            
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
            // Get counts before deletion for logging
            $counts = [];
            $tables = [
                'assistance_requests' => 'assistance requests',
                'disbursements' => 'disbursements',
                'daily_summaries' => 'daily summaries',
                'fund_daily_totals' => 'fund daily totals',
                'funding_sources' => 'funding sources',
                'assistance_categories' => 'assistance categories'
            ];
            
            foreach ($tables as $table => $description) {
                $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
                $counts[$table] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            }
            
            // Delete all data in correct order (respecting foreign key constraints)
            $deleteQueries = [
                "DELETE FROM disbursements",
                "DELETE FROM assistance_requests", 
                "DELETE FROM daily_summaries",
                "DELETE FROM fund_daily_totals",
                "DELETE FROM funding_sources",
                "DELETE FROM assistance_categories"
            ];
            
            foreach ($deleteQueries as $query) {
                $pdo->exec($query);
            }
            
            // Reset auto-increment counters
            $resetQueries = [
                "ALTER TABLE assistance_requests AUTO_INCREMENT = 1",
                "ALTER TABLE disbursements AUTO_INCREMENT = 1",
                "ALTER TABLE funding_sources AUTO_INCREMENT = 1",
                "ALTER TABLE assistance_categories AUTO_INCREMENT = 1"
            ];
            
            foreach ($resetQueries as $query) {
                $pdo->exec($query);
            }
            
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
            $pdo->rollback();
            throw $e;
        }
        
    } catch (Exception $e) {
        error_log("Error resetting all data: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to reset all data: ' . $e->getMessage()];
    }
}
?>
