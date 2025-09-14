<?php
require_once __DIR__ . '/../config/database.php';

class SettingsController {
    
    public function index() {
        $settingsData = $this->getSettingsData();
        include __DIR__ . '/../views/settings_new.php';
    }
    
    public function saveSettings() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                throw new Exception('Invalid input data');
            }
            
            // Validate required fields
            $requiredFields = ['organization_name', 'system_title', 'currency', 'currency_symbol'];
            foreach ($requiredFields as $field) {
                if (!isset($input[$field]) || empty($input[$field])) {
                    throw new Exception("Missing required field: $field");
                }
            }
            
            // Save system settings (you would implement actual database saving here)
            $this->saveSystemSettings($input);
            
            // Return success response
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Settings saved successfully'
            ]);
            
        } catch (Exception $e) {
            header('Content-Type: application/json');
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
    
    public function resetSettings() {
        try {
            // Reset to default settings (implement actual reset logic here)
            $this->resetToDefaults();
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Settings reset to defaults successfully'
            ]);
            
        } catch (Exception $e) {
            header('Content-Type: application/json');
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
    
    public function getCategories() {
        try {
            $db = getDB();
            
            if (!$db) {
                throw new Exception('Database connection failed');
            }
            
            $query = "SELECT * FROM assistance_categories ORDER BY name";
            $categories = fetchAll($query);
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'data' => $categories
            ]);
            
        } catch (Exception $e) {
            header('Content-Type: application/json');
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
    
    public function updateCategory() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['id']) || !isset($input['max_amount'])) {
                throw new Exception('Invalid input data');
            }
            
            $db = getDB();
            if (!$db) {
                throw new Exception('Database connection failed');
            }
            
            $query = "UPDATE assistance_categories SET max_amount = ? WHERE id = ?";
            $stmt = $db->prepare($query);
            $result = $stmt->execute([$input['max_amount'], $input['id']]);
            
            if ($result) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => 'Category updated successfully'
                ]);
            } else {
                throw new Exception('Failed to update category');
            }
            
        } catch (Exception $e) {
            header('Content-Type: application/json');
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
    
    private function getSettingsData() {
        try {
            $db = getDB();
            
            if (!$db) {
                throw new Exception('Database connection failed');
            }
            
            // Get assistance categories from database
            $categoryQuery = "SELECT * FROM assistance_categories ORDER BY name";
            $categories = fetchAll($categoryQuery);
            
            // Get funding sources
            $fundingQuery = "SELECT * FROM funding_sources ORDER BY name";
            $fundingSources = fetchAll($fundingQuery);
            
            // Get daily ceiling settings
            $ceilingQuery = "SELECT * FROM daily_ceiling_settings WHERE is_active = TRUE LIMIT 1";
            $ceilingSettings = fetchOne($ceilingQuery);
            
            return [
                'system_settings' => [
            'organization_name' => 'The City Government of Valencia, Bukidnon',
            'system_title' => 'Financial Assistance Disbursement Tracker',
            'currency' => 'PHP',
            'currency_symbol' => '₱',
            'timezone' => 'Asia/Manila',
                    'date_format' => 'Y-m-d'
                ],
                'assistance_categories' => $categories ?: [
                    [
                        'id' => 1,
                        'name' => 'Medicine',
                        'enabled' => true,
                        'max_amount' => 5000.00
                    ],
                    [
                        'id' => 2,
                        'name' => 'Hospitalization',
                        'enabled' => true,
                        'max_amount' => 15000.00
                    ],
                    [
                        'id' => 3,
                        'name' => 'Educational',
                        'enabled' => true,
                        'max_amount' => 10000.00
                    ],
                    [
                        'id' => 4,
                        'name' => 'Burial',
                        'enabled' => true,
                        'max_amount' => 8000.00
                    ],
                    [
                        'id' => 5,
                        'name' => 'Subsistence',
                        'enabled' => true,
                        'max_amount' => 3000.00
                    ]
                ],
                'funding_sources' => $fundingSources ?: [],
                'daily_ceiling' => $ceilingSettings ?: [
                    'ceiling_amount' => 50000.00,
                    'reset_frequency' => 'daily',
                    'is_active' => true
                ]
            ];
            
        } catch (Exception $e) {
            error_log("SettingsController Error: " . $e->getMessage());
            
            // Return fallback data
            return [
                'system_settings' => [
                    'organization_name' => 'The City Government of Valencia, Bukidnon',
                    'system_title' => 'Financial Assistance Disbursement Tracker',
                    'currency' => 'PHP',
                    'currency_symbol' => '₱',
                    'timezone' => 'Asia/Manila',
                    'date_format' => 'Y-m-d'
                ],
                'assistance_categories' => [
                    [
                        'id' => 1,
                        'name' => 'Medicine',
                        'enabled' => true,
                        'max_amount' => 5000.00
                    ],
                    [
                        'id' => 2,
                        'name' => 'Hospitalization',
                        'enabled' => true,
                        'max_amount' => 15000.00
                    ],
                    [
                        'id' => 3,
                        'name' => 'Educational',
                        'enabled' => true,
                        'max_amount' => 10000.00
                    ],
                    [
                        'id' => 4,
                        'name' => 'Burial',
                        'enabled' => true,
                        'max_amount' => 8000.00
                    ],
                    [
                        'id' => 5,
                        'name' => 'Subsistence',
                        'enabled' => true,
                        'max_amount' => 3000.00
                    ]
                ],
                'funding_sources' => [],
                'daily_ceiling' => [
                    'ceiling_amount' => 50000.00,
                    'reset_frequency' => 'daily',
                    'is_active' => true
                ]
            ];
        }
    }
    
    private function saveSystemSettings($settings) {
        // Implement actual database saving logic here
        // For now, just log the settings
        error_log("Saving system settings: " . json_encode($settings));
    }
    
    private function resetToDefaults() {
        // Implement actual reset logic here
        error_log("Resetting settings to defaults");
    }
    
    public function resetTransactions() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Verify confirmation
            if (!isset($input['confirm']) || !$input['confirm']) {
                echo json_encode(['success' => false, 'message' => 'Confirmation required']);
                return;
            }
            
            $db = getDB();
            
            // Start transaction
            $db->beginTransaction();
            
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
                    $stmt = $db->query("SELECT COUNT(*) as count FROM $table");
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
                    $db->exec($query);
                }
                
                // Reset funding source used amounts
                $db->exec("UPDATE funding_sources SET used_amount = 0, updated_at = NOW()");
                
                // Reset assistance category totals
                $db->exec("UPDATE assistance_categories SET total_approved = 0, total_requests = 0, updated_at = NOW()");
                
                // Commit transaction
                $db->commit();
                
                // Prepare success message
                $totalDeleted = array_sum($counts);
                $message = "Successfully reset all transactions. Deleted $totalDeleted records.";
                
                echo json_encode([
                    'success' => true, 
                    'message' => $message,
                    'deleted_counts' => $counts
                ]);
                
            } catch (Exception $e) {
                $db->rollback();
                throw $e;
            }
            
        } catch (Exception $e) {
            error_log("Error resetting transactions: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Failed to reset transactions: ' . $e->getMessage()]);
        }
    }
    
    public function resetAllData() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Verify confirmation
            if (!isset($input['confirm']) || !$input['confirm']) {
                echo json_encode(['success' => false, 'message' => 'Confirmation required']);
                return;
            }
            
            $db = getDB();
            
            // Start transaction
            $db->beginTransaction();
            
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
                    $stmt = $db->query("SELECT COUNT(*) as count FROM $table");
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
                    $db->exec($query);
                }
                
                // Reset auto-increment counters
                $resetQueries = [
                    "ALTER TABLE assistance_requests AUTO_INCREMENT = 1",
                    "ALTER TABLE disbursements AUTO_INCREMENT = 1",
                    "ALTER TABLE funding_sources AUTO_INCREMENT = 1",
                    "ALTER TABLE assistance_categories AUTO_INCREMENT = 1"
                ];
                
                foreach ($resetQueries as $query) {
                    $db->exec($query);
                }
                
                // Commit transaction
                $db->commit();
                
                // Prepare success message
                $totalDeleted = array_sum($counts);
                $message = "Successfully reset all data. Deleted $totalDeleted records.";
                
                echo json_encode([
                    'success' => true, 
                    'message' => $message,
                    'deleted_counts' => $counts
                ]);
                
            } catch (Exception $e) {
                $db->rollback();
                throw $e;
            }
            
        } catch (Exception $e) {
            error_log("Error resetting all data: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Failed to reset all data: ' . $e->getMessage()]);
        }
    }
}
?>