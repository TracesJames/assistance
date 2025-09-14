<?php
/**
 * Database Configuration
 * Financial Assistance Disbursement Tracker
 * The City Government of Valencia, Bukidnon
 */

class Database {
    private $host = 'localhost';
    private $db_name = 'assistance_tracker';
    private $username = 'root';
    private $password = '';
    private $conn;
    
    public function getConnection() {
        $this->conn = null;
        
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException $exception) {
            error_log("Connection error: " . $exception->getMessage());
        }
        
        return $this->conn;
    }
    
    public function closeConnection() {
        $this->conn = null;
    }
}

// Database configuration constants
define('DB_HOST', 'localhost');
define('DB_NAME', 'assistance_tracker');
define('DB_USER', 'root');
define('DB_PASS', '');

// Create global database instance
function getDB() {
    static $db = null;
    if ($db === null) {
        $db = new Database();
    }
    return $db->getConnection();
}

// Helper function to execute queries safely
function executeQuery($sql, $params = []) {
    try {
        $db = getDB();
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log("Database Error: " . $e->getMessage());
        return false;
    }
}

// Helper function to fetch single row
function fetchOne($sql, $params = []) {
    $stmt = executeQuery($sql, $params);
    if ($stmt) {
        return $stmt->fetch();
    }
    return false;
}

// Helper function to fetch all rows
function fetchAll($sql, $params = []) {
    $stmt = executeQuery($sql, $params);
    if ($stmt) {
        return $stmt->fetchAll();
    }
    return [];
}

// Helper function to get last insert ID
function getLastInsertId() {
    try {
        $db = getDB();
        return $db->lastInsertId();
    } catch (PDOException $e) {
        error_log("Error getting last insert ID: " . $e->getMessage());
        return false;
    }
}

// Helper function to begin transaction
function beginTransaction() {
    try {
        $db = getDB();
        if ($db) {
            // Disable autocommit and begin transaction
            $db->setAttribute(PDO::ATTR_AUTOCOMMIT, false);
            return $db->beginTransaction();
        }
        return false;
    } catch (PDOException $e) {
        error_log("Error beginning transaction: " . $e->getMessage());
        return false;
    }
}

// Helper function to commit transaction
function commitTransaction() {
    try {
        $db = getDB();
        if ($db && $db->inTransaction()) {
            $result = $db->commit();
            // Re-enable autocommit
            $db->setAttribute(PDO::ATTR_AUTOCOMMIT, true);
            return $result;
        }
        return false;
    } catch (PDOException $e) {
        error_log("Error committing transaction: " . $e->getMessage());
        return false;
    }
}

// Helper function to rollback transaction
function rollbackTransaction() {
    try {
        $db = getDB();
        if ($db && $db->inTransaction()) {
            $result = $db->rollback();
            // Re-enable autocommit
            $db->setAttribute(PDO::ATTR_AUTOCOMMIT, true);
            return $result;
        }
        return false;
    } catch (PDOException $e) {
        error_log("Error rolling back transaction: " . $e->getMessage());
        return false;
    }
}
?>
