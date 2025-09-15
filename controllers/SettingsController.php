<?php
require_once __DIR__ . '/../config/database.php';

class SettingsController {
    
    public function index() {
        $currentPage = 'settings';
        $settingsData = $this->getSettingsData();
        include __DIR__ . '/../views/settings.php';
    }
    
    public function saveSettings($input = null) {
        try {
            // If no input provided, get from request
            if ($input === null) {
                $input = json_decode(file_get_contents('php://input'), true);
            }
            
            if (!$input) {
                throw new Exception('Invalid input data');
            }
            
            // Ensure system_settings table exists
            $this->ensureSystemSettingsTable();
            
            // Validate required fields
            $requiredFields = ['organization_name', 'system_title', 'currency', 'currency_symbol'];
            foreach ($requiredFields as $field) {
                if (!isset($input[$field]) || empty($input[$field])) {
                    throw new Exception("Missing required field: $field");
                }
            }
            
            // Save system settings
            $this->saveSystemSettings($input);
            
            return true;
            
        } catch (Exception $e) {
            error_log("Error saving settings: " . $e->getMessage());
            throw $e;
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
    
    public function getSettingsData() {
        try {
            $db = getDB();
            
            if (!$db) {
                throw new Exception('Database connection failed');
            }
            
            // Ensure system_settings table exists
            $this->ensureSystemSettingsTable();
            
            // Get assistance categories from database
            $categoryQuery = "SELECT id, name, description, max_amount, icon, color_class, is_active, created_at, updated_at FROM assistance_categories ORDER BY name";
            $categories = fetchAll($categoryQuery);
            
            // Map is_active to enabled for compatibility
            if ($categories) {
                foreach ($categories as &$category) {
                    $category['enabled'] = (bool)$category['is_active'];
                }
            }
            
            // Get funding sources
            $fundingQuery = "SELECT id, name, budget, allocated, remaining, utilization, status, description, created_at, updated_at FROM funding_sources ORDER BY name";
            $fundingSources = fetchAll($fundingQuery);
            
            // Map allocated to used for compatibility
            if ($fundingSources) {
                foreach ($fundingSources as &$source) {
                    $source['used'] = $source['allocated'];
                }
            }
            
            // Get daily ceiling settings
            $ceilingQuery = "SELECT * FROM daily_ceiling_settings WHERE is_active = TRUE LIMIT 1";
            $ceilingSettings = fetchOne($ceilingQuery);
            
            // Get system settings from database (with fallback)
            $systemSettingsData = [
                'organization_name' => 'The City Government of Valencia, Bukidnon',
                'system_title' => 'Financial Assistance Disbursement Tracker',
                'currency' => 'PHP',
                'currency_symbol' => '₱',
                'timezone' => 'Asia/Manila',
                'date_format' => 'Y-m-d',
                'email_notifications' => true,
                'budget_alerts' => true,
                'daily_reports' => false
            ];
            
            // Try to get system settings from database if table exists
            try {
                $systemSettingsQuery = "SELECT setting_key, setting_value FROM system_settings";
                $systemSettings = fetchAll($systemSettingsQuery);
                
                // Override defaults with database values
                foreach ($systemSettings as $setting) {
                    $key = $setting['setting_key'];
                    $value = $setting['setting_value'];
                    
                    // Convert string booleans to actual booleans
                    if (in_array($key, ['email_notifications', 'budget_alerts', 'daily_reports'])) {
                        $value = ($value === '1' || $value === 'true');
                    }
                    
                    $systemSettingsData[$key] = $value;
                }
            } catch (Exception $e) {
                // Table doesn't exist, use defaults
                error_log("System settings table not found, using defaults: " . $e->getMessage());
            }
            
            return [
                'system_settings' => $systemSettingsData,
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
    
    public function saveSystemSettings($settings) {
        try {
            $db = getDB();
            if (!$db) {
                throw new Exception('Database connection failed');
            }
            
            // Create system_settings table if it doesn't exist
            $createTable = "
            CREATE TABLE IF NOT EXISTS system_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                setting_key VARCHAR(100) NOT NULL UNIQUE,
                setting_value TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )";
            $db->exec($createTable);
            
            // Save system settings to system_settings table
            $settingsToSave = [
                'organization_name' => $settings['organization_name'],
                'system_title' => $settings['system_title'],
                'currency' => $settings['currency'],
                'currency_symbol' => $settings['currency_symbol'],
                'timezone' => $settings['timezone'],
                'date_format' => $settings['date_format'],
                'email_notifications' => isset($settings['email_notifications']) ? ($settings['email_notifications'] ? '1' : '0') : '1',
                'budget_alerts' => isset($settings['budget_alerts']) ? ($settings['budget_alerts'] ? '1' : '0') : '1',
                'daily_reports' => isset($settings['daily_reports']) ? ($settings['daily_reports'] ? '1' : '0') : '0'
            ];
            
            foreach ($settingsToSave as $key => $value) {
                $sql = "INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) 
                        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)";
                $stmt = $db->prepare($sql);
                $stmt->execute([$key, $value]);
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Error saving system settings: " . $e->getMessage());
            throw $e;
        }
    }
    
    public function resetToDefaults() {
        try {
            $db = getDB();
            if (!$db) {
                throw new Exception('Database connection failed');
            }
            
            // Ensure system_settings table exists
            $this->ensureSystemSettingsTable();
            
            // Reset system settings to defaults
            $defaultSettings = [
                'organization_name' => 'The City Government of Valencia, Bukidnon',
                'system_title' => 'Financial Assistance Disbursement Tracker',
                'currency' => 'PHP',
                'currency_symbol' => '₱',
                'timezone' => 'Asia/Manila',
                'date_format' => 'Y-m-d'
            ];
            
            foreach ($defaultSettings as $key => $value) {
                $sql = "INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) 
                        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)";
                $stmt = $db->prepare($sql);
                $stmt->execute([$key, $value]);
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Error resetting settings to defaults: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Ensure system_settings table exists
     */
    private function ensureSystemSettingsTable() {
        try {
            $db = getDB();
            
            // Check if table exists
            $stmt = $db->query("SHOW TABLES LIKE 'system_settings'");
            if ($stmt->rowCount() == 0) {
                // Create the table
                $createTable = "
                CREATE TABLE system_settings (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    setting_key VARCHAR(100) UNIQUE NOT NULL,
                    setting_value TEXT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
                
                $db->exec($createTable);
                error_log("Created system_settings table");
            }
        } catch (Exception $e) {
            error_log("Error ensuring system_settings table: " . $e->getMessage());
            throw $e;
        }
    }
    
    public function resetTransactions($input = null) {
        try {
            // If no input provided, get from request
            if ($input === null) {
                $input = json_decode(file_get_contents('php://input'), true);
            }
            
            // Verify confirmation
            if (!isset($input['confirm']) || !$input['confirm']) {
                throw new Exception('Confirmation required');
            }
            
            $db = getDB();
            
            // Start transaction
            $db->beginTransaction();
            
            try {
                // Disable foreign key checks temporarily
                $db->exec("SET FOREIGN_KEY_CHECKS = 0");
                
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
                        $stmt = $db->query("SELECT COUNT(*) as count FROM $table");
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
                        $db->exec($query);
                    } catch (Exception $e) {
                        // Table might not exist, continue with other deletions
                        error_log("Warning: Could not delete from table in query '$query': " . $e->getMessage());
                    }
                }
                
                // Reset funding source used amounts
                try {
                    $db->exec("UPDATE funding_sources SET used_amount = 0, updated_at = NOW()");
                } catch (Exception $e) {
                    error_log("Warning: Could not reset funding sources: " . $e->getMessage());
                }
                
                // Reset assistance category totals
                try {
                    $db->exec("UPDATE assistance_categories SET total_approved = 0, total_requests = 0, updated_at = NOW()");
                } catch (Exception $e) {
                    error_log("Warning: Could not reset assistance categories: " . $e->getMessage());
                }
                
                // Re-enable foreign key checks
                $db->exec("SET FOREIGN_KEY_CHECKS = 1");
                
                // Commit transaction
                $db->commit();
                
                // Prepare success message
                $totalDeleted = array_sum($counts);
                $message = "Successfully reset all transactions. Deleted $totalDeleted records.";
                
                return true;
                
            } catch (Exception $e) {
                // Re-enable foreign key checks before rollback
                try {
                    $db->exec("SET FOREIGN_KEY_CHECKS = 1");
                } catch (Exception $fkError) {
                    error_log("Warning: Could not re-enable foreign key checks: " . $fkError->getMessage());
                }
                
                $db->rollback();
                throw $e;
            }
            
        } catch (Exception $e) {
            error_log("Error resetting transactions: " . $e->getMessage());
            throw $e;
        }
    }
    
    public function resetAllData($input = null) {
        try {
            // If no input provided, get from request
            if ($input === null) {
                $input = json_decode(file_get_contents('php://input'), true);
            }
            
            // Verify confirmation
            if (!isset($input['confirm']) || !$input['confirm']) {
                throw new Exception('Confirmation required');
            }
            
            $db = getDB();
            
            // Start transaction
            $db->beginTransaction();
            
            try {
                // Disable foreign key checks temporarily
                $db->exec("SET FOREIGN_KEY_CHECKS = 0");
                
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
                        $stmt = $db->query("SELECT COUNT(*) as count FROM $table");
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
                        $db->exec($query);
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
                        $db->exec($query);
                    } catch (Exception $e) {
                        // Table might not exist, continue
                        error_log("Warning: Could not reset auto-increment for query '$query': " . $e->getMessage());
                    }
                }
                
                // Re-enable foreign key checks
                $db->exec("SET FOREIGN_KEY_CHECKS = 1");
                
                // Commit transaction
                $db->commit();
                
                // Prepare success message
                $totalDeleted = array_sum($counts);
                $message = "Successfully reset all data. Deleted $totalDeleted records.";
                
                return true;
                
            } catch (Exception $e) {
                // Re-enable foreign key checks before rollback
                try {
                    $db->exec("SET FOREIGN_KEY_CHECKS = 1");
                } catch (Exception $fkError) {
                    error_log("Warning: Could not re-enable foreign key checks: " . $fkError->getMessage());
                }
                
                $db->rollback();
                throw $e;
            }
            
        } catch (Exception $e) {
            error_log("Error resetting all data: " . $e->getMessage());
            throw $e;
        }
    }
}
?>