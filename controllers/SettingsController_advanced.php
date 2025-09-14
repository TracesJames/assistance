<?php
require_once __DIR__ . '/../config/database.php';

class SettingsController {
    
    public function index() {
        $page = 'settings';
        $pageTitle = 'Advanced System Settings';
        $pageSubtitle = 'Master control panel for system configuration and management';
        
        // Handle POST requests for settings updates
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handleSettingsUpdate();
        }
        
        // Get comprehensive settings data
        $settingsData = $this->getAdvancedSettingsData();
        
        // Start output buffering
        ob_start();
        include 'views/settings_advanced.php';
        $content = ob_get_clean();
        
        // Include the layout
        include 'views/layout.php';
    }
    
    private function handleSettingsUpdate() {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'update_system_settings':
                $this->updateSystemSettings();
                break;
            case 'reset_database':
                $this->resetDatabase();
                break;
            case 'backup_database':
                $this->backupDatabase();
                break;
            case 'restore_database':
                $this->restoreDatabase();
                break;
            case 'clear_all_data':
                $this->clearAllData();
                break;
            case 'reset_system':
                $this->resetSystem();
                break;
            case 'update_categories':
                $this->updateCategories();
                break;
            case 'update_funding_sources':
                $this->updateFundingSources();
                break;
            case 'test_database_connection':
                $this->testDatabaseConnection();
                break;
        }
    }
    
    private function updateSystemSettings() {
        try {
            $settings = [
                'organization_name' => $_POST['organization_name'] ?? '',
                'system_title' => $_POST['system_title'] ?? '',
                'currency' => $_POST['currency'] ?? 'PHP',
                'currency_symbol' => $_POST['currency_symbol'] ?? '₱',
                'timezone' => $_POST['timezone'] ?? 'Asia/Manila',
                'date_format' => $_POST['date_format'] ?? 'Y-m-d',
                'time_format' => $_POST['time_format'] ?? 'H:i:s',
                'max_file_size' => $_POST['max_file_size'] ?? 5242880,
                'auto_backup' => isset($_POST['auto_backup']) ? 1 : 0,
                'maintenance_mode' => isset($_POST['maintenance_mode']) ? 1 : 0
            ];
            
            foreach ($settings as $key => $value) {
                $this->updateSystemSetting($key, $value);
            }
            
            $this->setMessage('System settings updated successfully!', 'success');
        } catch (Exception $e) {
            $this->setMessage('Error updating settings: ' . $e->getMessage(), 'error');
        }
    }
    
    private function resetDatabase() {
        try {
            $confirm = $_POST['confirm_reset'] ?? '';
            if ($confirm !== 'RESET') {
                throw new Exception('Confirmation text not provided');
            }
            
            // Drop and recreate all tables
            $this->recreateDatabase();
            
            $this->setMessage('Database reset successfully! All data has been cleared.', 'success');
        } catch (Exception $e) {
            $this->setMessage('Error resetting database: ' . $e->getMessage(), 'error');
        }
    }
    
    private function backupDatabase() {
        try {
            $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
            $backupPath = __DIR__ . '/../backups/' . $filename;
            
            // Create backups directory if it doesn't exist
            if (!is_dir(__DIR__ . '/../backups')) {
                mkdir(__DIR__ . '/../backups', 0755, true);
            }
            
            $this->createDatabaseBackup($backupPath);
            
            $this->setMessage('Database backup created successfully: ' . $filename, 'success');
        } catch (Exception $e) {
            $this->setMessage('Error creating backup: ' . $e->getMessage(), 'error');
        }
    }
    
    private function clearAllData() {
        try {
            $confirm = $_POST['confirm_clear'] ?? '';
            if ($confirm !== 'CLEAR ALL') {
                throw new Exception('Confirmation text not provided');
            }
            
            // Clear all data but keep structure
            $tables = ['assistance_requests', 'daily_summaries', 'audit_logs'];
            foreach ($tables as $table) {
                executeQuery("TRUNCATE TABLE $table");
            }
            
            // Reset funding sources
            executeQuery("UPDATE funding_sources SET allocated = 0, remaining = budget, utilization = 0");
            
            $this->setMessage('All data cleared successfully!', 'success');
        } catch (Exception $e) {
            $this->setMessage('Error clearing data: ' . $e->getMessage(), 'error');
        }
    }
    
    private function resetSystem() {
        try {
            $confirm = $_POST['confirm_system_reset'] ?? '';
            if ($confirm !== 'RESET SYSTEM') {
                throw new Exception('Confirmation text not provided');
            }
            
            // Complete system reset
            $this->recreateDatabase();
            $this->resetSystemSettings();
            
            $this->setMessage('System reset to factory defaults successfully!', 'success');
        } catch (Exception $e) {
            $this->setMessage('Error resetting system: ' . $e->getMessage(), 'error');
        }
    }
    
    private function getAdvancedSettingsData() {
        try {
            $db = getDB();
            
            // Get system settings from database
            $systemSettings = $this->getSystemSettingsFromDB();
            
            // Get assistance categories
            $categories = fetchAll("SELECT * FROM assistance_categories ORDER BY name");
            
            // Get funding sources
            $fundingSources = fetchAll("SELECT * FROM funding_sources ORDER BY name");
            
            // Get database statistics
            $dbStats = $this->getDatabaseStatistics();
            
            // Get system health
            $systemHealth = $this->getSystemHealth();
            
            // Get recent activity
            $recentActivity = $this->getRecentActivity();
            
            return [
                'system_settings' => $systemSettings,
                'assistance_categories' => $categories,
                'funding_sources' => $fundingSources,
                'database_stats' => $dbStats,
                'system_health' => $systemHealth,
                'recent_activity' => $recentActivity,
                'backups' => $this->getBackupList()
            ];
        } catch (Exception $e) {
            return [
                'system_settings' => $this->getDefaultSystemSettings(),
                'assistance_categories' => [],
                'funding_sources' => [],
                'database_stats' => [],
                'system_health' => ['status' => 'error', 'message' => $e->getMessage()],
                'recent_activity' => [],
                'backups' => []
            ];
        }
    }
    
    private function getSystemSettingsFromDB() {
        $settings = fetchAll("SELECT setting_key, setting_value FROM system_settings");
        $result = [];
        
        foreach ($settings as $setting) {
            $result[$setting['setting_key']] = $setting['setting_value'];
        }
        
        // Merge with defaults
        return array_merge($this->getDefaultSystemSettings(), $result);
    }
    
    private function getDefaultSystemSettings() {
        return [
            'organization_name' => 'The City Government of Valencia, Bukidnon',
            'system_title' => 'Financial Assistance Disbursement Tracker',
            'currency' => 'PHP',
            'currency_symbol' => '₱',
            'timezone' => 'Asia/Manila',
            'date_format' => 'Y-m-d',
            'time_format' => 'H:i:s',
            'max_file_size' => '5242880',
            'auto_backup' => '1',
            'maintenance_mode' => '0'
        ];
    }
    
    private function getDatabaseStatistics() {
        try {
            $stats = [];
            
            // Table sizes
            $tables = ['assistance_requests', 'assistance_categories', 'funding_sources', 'daily_summaries'];
            foreach ($tables as $table) {
                $count = fetchOne("SELECT COUNT(*) as count FROM $table");
                $stats[$table] = $count['count'] ?? 0;
            }
            
            // Database size
            $size = fetchOne("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb FROM information_schema.tables WHERE table_schema = DATABASE()");
            $stats['database_size_mb'] = $size['size_mb'] ?? 0;
            
            return $stats;
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
    
    private function getSystemHealth() {
        try {
            $health = ['status' => 'healthy', 'checks' => []];
            
            // Database connection
            $db = getDB();
            if ($db) {
                $health['checks']['database'] = ['status' => 'ok', 'message' => 'Connected'];
            } else {
                $health['checks']['database'] = ['status' => 'error', 'message' => 'Connection failed'];
                $health['status'] = 'error';
            }
            
            // Disk space
            $freeBytes = disk_free_space(__DIR__);
            $totalBytes = disk_total_space(__DIR__);
            $freePercent = ($freeBytes / $totalBytes) * 100;
            
            if ($freePercent > 20) {
                $health['checks']['disk_space'] = ['status' => 'ok', 'message' => round($freePercent, 1) . '% free'];
            } else {
                $health['checks']['disk_space'] = ['status' => 'warning', 'message' => round($freePercent, 1) . '% free - Low space'];
                if ($health['status'] === 'healthy') $health['status'] = 'warning';
            }
            
            // PHP version
            $phpVersion = PHP_VERSION;
            if (version_compare($phpVersion, '7.4.0', '>=')) {
                $health['checks']['php_version'] = ['status' => 'ok', 'message' => $phpVersion];
            } else {
                $health['checks']['php_version'] = ['status' => 'warning', 'message' => $phpVersion . ' - Consider upgrading'];
                if ($health['status'] === 'healthy') $health['status'] = 'warning';
            }
            
            return $health;
        } catch (Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
    
    private function getRecentActivity() {
        try {
            // Get recent assistance requests
            $recentRequests = fetchAll("
                SELECT ar.*, ac.name as category_name, fs.name as fund_source_name
                FROM assistance_requests ar
                JOIN assistance_categories ac ON ar.category_id = ac.id
                JOIN funding_sources fs ON ar.fund_source_id = fs.id
                ORDER BY ar.created_at DESC
                LIMIT 10
            ");
            
            return $recentRequests;
        } catch (Exception $e) {
            return [];
        }
    }
    
    private function getBackupList() {
        $backupDir = __DIR__ . '/../backups/';
        $backups = [];
        
        if (is_dir($backupDir)) {
            $files = glob($backupDir . '*.sql');
            foreach ($files as $file) {
                $backups[] = [
                    'filename' => basename($file),
                    'size' => filesize($file),
                    'created' => date('Y-m-d H:i:s', filemtime($file))
                ];
            }
        }
        
        return $backups;
    }
    
    private function updateSystemSetting($key, $value) {
        $existing = fetchOne("SELECT id FROM system_settings WHERE setting_key = ?", [$key]);
        
        if ($existing) {
            executeQuery("UPDATE system_settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?", [$value, $key]);
        } else {
            executeQuery("INSERT INTO system_settings (setting_key, setting_value, description, created_at) VALUES (?, ?, ?, NOW())", [$key, $value, 'System setting']);
        }
    }
    
    private function recreateDatabase() {
        // Read and execute the database setup script
        $sqlFile = __DIR__ . '/../database_setup.sql';
        if (file_exists($sqlFile)) {
            $sql = file_get_contents($sqlFile);
            $statements = explode(';', $sql);
            
            foreach ($statements as $statement) {
                $statement = trim($statement);
                if (!empty($statement)) {
                    executeQuery($statement);
                }
            }
        }
    }
    
    private function createDatabaseBackup($backupPath) {
        $db = getDB();
        $tables = ['assistance_requests', 'assistance_categories', 'funding_sources', 'daily_summaries', 'system_settings'];
        
        $backup = "-- Database Backup\n";
        $backup .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
        
        foreach ($tables as $table) {
            $backup .= "-- Table: $table\n";
            $backup .= "DROP TABLE IF EXISTS `$table`;\n";
            
            // Get table structure
            $createTable = fetchOne("SHOW CREATE TABLE `$table`");
            if ($createTable) {
                $backup .= $createTable['Create Table'] . ";\n\n";
            }
            
            // Get table data
            $rows = fetchAll("SELECT * FROM `$table`");
            if (!empty($rows)) {
                $backup .= "INSERT INTO `$table` VALUES\n";
                $values = [];
                foreach ($rows as $row) {
                    $rowValues = array_map(function($value) {
                        return $value === null ? 'NULL' : "'" . addslashes($value) . "'";
                    }, array_values($row));
                    $values[] = "(" . implode(', ', $rowValues) . ")";
                }
                $backup .= implode(",\n", $values) . ";\n\n";
            }
        }
        
        file_put_contents($backupPath, $backup);
    }
    
    private function resetSystemSettings() {
        // Reset to default settings
        $defaults = $this->getDefaultSystemSettings();
        foreach ($defaults as $key => $value) {
            $this->updateSystemSetting($key, $value);
        }
    }
    
    private function setMessage($message, $type = 'info') {
        $_SESSION['settings_message'] = $message;
        $_SESSION['settings_message_type'] = $type;
    }
    
    private function getMessage() {
        if (isset($_SESSION['settings_message'])) {
            $message = $_SESSION['settings_message'];
            $type = $_SESSION['settings_message_type'] ?? 'info';
            unset($_SESSION['settings_message'], $_SESSION['settings_message_type']);
            return ['message' => $message, 'type' => $type];
        }
        return null;
    }
}
?>
