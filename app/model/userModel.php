<?php
require_once __DIR__ . '/database.php';

class UserModel {
    private $db;
    private $table = 'users';

    public function __construct($pdo = null) {
        if ($pdo != null) {
            $this->db = $pdo;
        } else {
            $this->db = (new Database())->getConnection();
        }
        $this->ensureTable();
    }

    private function ensureTable() {
        try {

            $stmt = $this->db->query("SHOW TABLES LIKE '{$this->table}'");
            $tableExists = $stmt->rowCount() > 0;
            
            if (!$tableExists) {
                error_log("Creating users table...");
                $sql = "CREATE TABLE `{$this->table}` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `email` VARCHAR(255) NOT NULL UNIQUE,
                    `type` ENUM('individual','institutional','renew') NOT NULL,
                    `is_active` TINYINT(1) DEFAULT 1,
                    `last_login` DATETIME NULL,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_email` (`email`),
                    INDEX `idx_type` (`type`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci";
                $this->db->exec($sql);
                error_log("✓ Users table created successfully");
            } else {

                $this->ensureColumns();
            }
        } catch (PDOException $e) {
            error_log("Error creating users table: " . $e->getMessage());
            throw $e;
        }
    }

    private function ensureColumns(): void {
        try {
            $stmt = $this->db->prepare("SHOW COLUMNS FROM `{$this->table}`");
            $stmt->execute();
            $existing = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
            
            error_log("Users table - Existing columns: " . implode(', ', $existing));
            

            $legacyColumns = ['user_type', 'no_of_certificates', 'last_certificate_date', 'status', 'display'];
            foreach ($legacyColumns as $col) {
                if (in_array($col, $existing, true)) {
                    error_log("Dropping legacy column: $col");
                    try {
                        $this->db->exec("ALTER TABLE `{$this->table}` DROP COLUMN `{$col}`");
                    } catch (PDOException $e) {
                        error_log("Warning: Could not drop column $col: " . $e->getMessage());
                    }
                }
            }
            

            $needed = [
                'id' => "INT AUTO_INCREMENT PRIMARY KEY",
                'email' => "VARCHAR(255) NOT NULL UNIQUE",
                'type' => "ENUM('individual','institutional') NOT NULL",
                'is_active' => "TINYINT(1) DEFAULT 1",
                'last_login' => "DATETIME NULL",
                'created_at' => "TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
                'updated_at' => "TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
            ];
            

            $stmt = $this->db->prepare("SHOW COLUMNS FROM `{$this->table}`");
            $stmt->execute();
            $existing = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
            
            foreach ($needed as $col => $def) {
                if (!in_array($col, $existing, true)) {
                    error_log("Adding missing column: $col");
                    $this->db->exec("ALTER TABLE `{$this->table}` ADD COLUMN `{$col}` {$def}");
                }
            }
            

            $this->ensureIndexes();
            
            error_log("Users table structure updated successfully");
            
        } catch (PDOException $e) {
            error_log("Error ensuring columns: " . $e->getMessage());
        }
    }

    private function ensureIndexes(): void {
        try {
            $stmt = $this->db->prepare("SHOW INDEX FROM `{$this->table}`");
            $stmt->execute();
            $indexes = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Key_name');
            
            if (!in_array('idx_email', $indexes)) {
                $this->db->exec("ALTER TABLE `{$this->table}` ADD INDEX `idx_email` (`email`)");
            }
            
            if (!in_array('idx_type', $indexes)) {
                $this->db->exec("ALTER TABLE `{$this->table}` ADD INDEX `idx_type` (`type`)");
            }
        } catch (PDOException $e) {
            error_log("Error ensuring indexes: " . $e->getMessage());
        }
    }

    public function createOrUpdateUser(string $email, string $type): int {
        $email = strtolower(trim($email));
        

        $stmt = $this->db->prepare("SELECT id FROM `{$this->table}` WHERE email = :email LIMIT 1");
        $stmt->bindValue(':email', $email);
        $stmt->execute();
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {

            $updateStmt = $this->db->prepare("
                UPDATE `{$this->table}` 
                SET type = :type, updated_at = CURRENT_TIMESTAMP 
                WHERE email = :email
            ");
            $updateStmt->bindValue(':email', $email);
            $updateStmt->bindValue(':type', $type);
            $updateStmt->execute();
            
            error_log("Updated existing user: $email (type: $type)");
            return (int)$existing['id'];
        } else {

            $insertStmt = $this->db->prepare("
                INSERT INTO `{$this->table}` (email, type) 
                VALUES (:email, :type)
            ");
            $insertStmt->bindValue(':email', $email);
            $insertStmt->bindValue(':type', $type);
            $insertStmt->execute();
            
            $userId = (int)$this->db->lastInsertId();
            error_log("Created new user: $email (type: $type, id: $userId)");
            return $userId;
        }
    }

    public function getUserByEmail(string $email): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `{$this->table}` WHERE email = :email AND is_active = 1 LIMIT 1");
        $stmt->bindValue(':email', strtolower(trim($email)));
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function updateLastLogin(int $userId): void {
        $stmt = $this->db->prepare("UPDATE `{$this->table}` SET last_login = NOW() WHERE id = :id");
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function deactivateUser(string $email): bool {
        $stmt = $this->db->prepare("UPDATE `{$this->table}` SET is_active = 0 WHERE email = :email");
        $stmt->bindValue(':email', strtolower(trim($email)));
        return $stmt->execute();
    }

    public function activateUser(string $email): bool {
        $stmt = $this->db->prepare("UPDATE `{$this->table}` SET is_active = 1 WHERE email = :email");
        $stmt->bindValue(':email', strtolower(trim($email)));
        return $stmt->execute();
    }

    public function getAllUsers(): array {
        $stmt = $this->db->query("SELECT * FROM `{$this->table}` ORDER BY created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUserStats(): array {
        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN type = 'individual' THEN 1 ELSE 0 END) as individual_count,
                SUM(CASE WHEN type = 'institutional' THEN 1 ELSE 0 END) as institutional_count,
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_count
            FROM `{$this->table}`
        ");
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>