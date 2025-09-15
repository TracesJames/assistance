<?php
// Clean, efficient database configuration
class Database {
    private $host = 'localhost';
    private $db_name = 'assistance_tracker';
    private $username = 'root';
    private $password = '';
    private $conn;
    
    public function getConnection() {
        if ($this->conn === null) {
            try {
                $this->conn = new PDO(
                    "mysql:host={$this->host};port=3306;dbname={$this->db_name};charset=utf8mb4",
                    $this->username,
                    $this->password,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false
                    ]
                );
            } catch(PDOException $e) {
                // Try to create database if it doesn't exist
                if (strpos($e->getMessage(), "Unknown database") !== false) {
                    try {
                        $tempConn = new PDO(
                            "mysql:host={$this->host};port=3306;charset=utf8mb4",
                            $this->username,
                            $this->password,
                            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                        );
                        $tempConn->exec("CREATE DATABASE IF NOT EXISTS {$this->db_name} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                        
                        // Connect again
                        $this->conn = new PDO(
                            "mysql:host={$this->host};port=3306;dbname={$this->db_name};charset=utf8mb4",
                            $this->username,
                            $this->password,
                            [
                                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                                PDO::ATTR_EMULATE_PREPARES => false
                            ]
                        );
                    } catch(PDOException $createException) {
                        throw new Exception("Database connection failed: " . $createException->getMessage());
                    }
                } else {
                    throw new Exception("Database connection failed: " . $e->getMessage());
                }
            }
        }
        return $this->conn;
    }
}

// Global database instance
function getDB() {
    static $db = null;
    if ($db === null) {
        $db = new Database();
    }
    return $db->getConnection();
}

// Essential helper functions
function executeQuery($sql, $params = []) {
    $db = getDB();
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function fetchOne($sql, $params = []) {
    $stmt = executeQuery($sql, $params);
    return $stmt->fetch() ?: false;
}

function fetchAll($sql, $params = []) {
    $stmt = executeQuery($sql, $params);
    return $stmt->fetchAll() ?: [];
}

function getLastInsertId() {
    return getDB()->lastInsertId();
}

// Transaction helper functions
function beginTransaction() {
    return getDB()->beginTransaction();
}

function commitTransaction() {
    return getDB()->commit();
}

function rollbackTransaction() {
    return getDB()->rollBack();
}
?>
