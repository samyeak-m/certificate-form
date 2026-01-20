<?php
require_once __DIR__ . '/database.php';

class OtpModel {
    private $db;
    private $table = 'otp';

    public function __construct($pdo = null) {
        if ($pdo instanceof PDO) {
            $this->db = $pdo;
        } else {
            $this->db = (new Database())->getConnection();
        }
        $this->ensureTable();
        $this->ensureColumns();
        $this->cleanupOldOtps();
    }

    private function ensureTable(): void {
        $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
            `otp_id` INT AUTO_INCREMENT PRIMARY KEY,
            `email` VARCHAR(255) NOT NULL UNIQUE,
            `otp_code` VARCHAR(10) NOT NULL COMMENT 'Plain text OTP for development',
            `type` VARCHAR(32) NOT NULL DEFAULT 'individual',
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `expires_at` DATETIME NOT NULL COMMENT 'OTP valid until this time (10 minutes)',
            `delete_at` DATE NOT NULL COMMENT 'Physical deletion date (next day at 12 AM)',
            INDEX `idx_expires_at` (`expires_at`),
            INDEX `idx_delete_at` (`delete_at`),
            INDEX `idx_type` (`type`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci";
        $this->db->exec($sql);
    }

    private function ensureColumns(): void {
        try {

            $stmt = $this->db->prepare("SHOW COLUMNS FROM `{$this->table}`");
            $stmt->execute();
            $existing = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');

            error_log("OTP Table - Existing columns: " . implode(', ', $existing));


            if (in_array('otp_hash', $existing) && !in_array('otp_code', $existing)) {
                error_log("Migrating otp_hash to otp_code...");
                $this->db->exec("ALTER TABLE `{$this->table}` 
                    CHANGE COLUMN `otp_hash` `otp_code` VARCHAR(10) NOT NULL COMMENT 'Plain text OTP for development'");
                error_log("✓ Migrated otp_hash to otp_code");
            } elseif (!in_array('otp_code', $existing)) {
                error_log("Adding otp_code column...");
                $this->db->exec("ALTER TABLE `{$this->table}` 
                    ADD COLUMN `otp_code` VARCHAR(10) NOT NULL DEFAULT '000000' COMMENT 'Plain text OTP for development' 
                    AFTER `email`");
                error_log("✓ otp_code column added");
            }


            if (!in_array('expires_at', $existing)) {
                error_log("Adding expires_at column...");
                $this->db->exec("ALTER TABLE `{$this->table}` 
                    ADD COLUMN `expires_at` DATETIME NOT NULL DEFAULT (DATE_ADD(NOW(), INTERVAL 10 MINUTE)) 
                    COMMENT 'OTP valid until this time (10 minutes)' 
                    AFTER `created_at`");
                

                $this->db->exec("UPDATE `{$this->table}` 
                    SET `expires_at` = DATE_ADD(`created_at`, INTERVAL 10 MINUTE) 
                    WHERE `expires_at` = '0000-00-00 00:00:00' OR `expires_at` IS NULL");
                
                error_log("✓ expires_at column added");
            }


            if (!in_array('delete_at', $existing)) {
                error_log("Adding delete_at column...");
                $this->db->exec("ALTER TABLE `{$this->table}` 
                    ADD COLUMN `delete_at` DATE NOT NULL DEFAULT (DATE_ADD(CURDATE(), INTERVAL 2 DAY)) 
                    COMMENT 'Physical deletion date (next day at 12 AM)' 
                    AFTER `expires_at`");
                

                $this->db->exec("UPDATE `{$this->table}` 
                    SET `delete_at` = DATE_ADD(DATE(`created_at`), INTERVAL 2 DAY) 
                    WHERE `delete_at` = '0000-00-00' OR `delete_at` IS NULL");
                
                error_log("✓ delete_at column added");
            }


            $this->ensureIndexes();

            error_log("OTP table structure updated successfully");

        } catch (PDOException $e) {

            $errorMsg = "OTP Table Error: " . $e->getMessage() . " (Code: " . $e->getCode() . ")";
            error_log($errorMsg);
            

            if (strpos($e->getMessage(), 'DEFAULT') !== false) {
                error_log("Your MySQL version may not support DEFAULT expressions. Using fallback method...");
                $this->ensureColumnsLegacy();
            } else {
                throw new Exception($errorMsg);
            }
        }
    }


    private function ensureColumnsLegacy(): void {
        try {
            $stmt = $this->db->prepare("SHOW COLUMNS FROM `{$this->table}`");
            $stmt->execute();
            $existing = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');


            if (!in_array('otp_code', $existing)) {
                $this->db->exec("ALTER TABLE `{$this->table}` 
                    ADD COLUMN `otp_code` VARCHAR(10) NOT NULL 
                    COMMENT 'Plain text OTP for development' 
                    AFTER `email`");
                error_log("✓ otp_code column added (legacy mode)");
            }

            if (!in_array('expires_at', $existing)) {
                $this->db->exec("ALTER TABLE `{$this->table}` 
                    ADD COLUMN `expires_at` DATETIME NOT NULL 
                    COMMENT 'OTP valid until this time (10 minutes)' 
                    AFTER `created_at`");
                

                $this->db->exec("UPDATE `{$this->table}` 
                    SET `expires_at` = DATE_ADD(`created_at`, INTERVAL 10 MINUTE)");
                
                error_log("✓ expires_at column added (legacy mode)");
            }

            if (!in_array('delete_at', $existing)) {
                $this->db->exec("ALTER TABLE `{$this->table}` 
                    ADD COLUMN `delete_at` DATE NOT NULL 
                    COMMENT 'Physical deletion date (next day at 12 AM)' 
                    AFTER `expires_at`");
                

                $this->db->exec("UPDATE `{$this->table}` 
                    SET `delete_at` = DATE_ADD(DATE(`created_at`), INTERVAL 2 DAY)");
                
                error_log("✓ delete_at column added (legacy mode)");
            }

            $this->ensureIndexes();
            error_log("OTP table structure updated successfully (legacy mode)");

        } catch (PDOException $e) {
            error_log("Legacy mode also failed: " . $e->getMessage());
            throw new Exception("Failed to update OTP table structure. Error: " . $e->getMessage());
        }
    }

    private function ensureIndexes(): void {
        try {
            $stmt = $this->db->prepare("SHOW INDEX FROM `{$this->table}`");
            $stmt->execute();
            $indexes = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Key_name');

            if (!in_array('idx_expires_at', $indexes)) {
                $this->db->exec("ALTER TABLE `{$this->table}` ADD INDEX `idx_expires_at` (`expires_at`)");
                error_log("✓ idx_expires_at index added");
            }

            if (!in_array('idx_delete_at', $indexes)) {
                $this->db->exec("ALTER TABLE `{$this->table}` ADD INDEX `idx_delete_at` (`delete_at`)");
                error_log("✓ idx_delete_at index added");
            }

            if (!in_array('idx_type', $indexes)) {
                $this->db->exec("ALTER TABLE `{$this->table}` ADD INDEX `idx_type` (`type`)");
                error_log("✓ idx_type index added");
            }
        } catch (PDOException $e) {
            error_log("Error ensuring OTP indexes: " . $e->getMessage());

        }
    }

    public function upsertOtp(string $email, string $otpPlain, string $type = 'individual', int $ttlMinutes = 10): void {
        $expiresAt = date('Y-m-d H:i:s', time() + ($ttlMinutes * 60));
        $deleteAt = date('Y-m-d', strtotime('+1 day', strtotime('tomorrow')));
        
        $stmt = $this->db->prepare("
            INSERT INTO `{$this->table}` (`email`, `otp_code`, `type`, `expires_at`, `delete_at`)
            VALUES (:email, :otp_code, :type, :expires_at, :delete_at)
            ON DUPLICATE KEY UPDATE 
                `otp_code` = VALUES(`otp_code`),
                `type` = VALUES(`type`),
                `created_at` = CURRENT_TIMESTAMP,
                `expires_at` = VALUES(`expires_at`),
                `delete_at` = VALUES(`delete_at`)
        ");
        
        $stmt->bindValue(':email', strtolower(trim($email)));
        $stmt->bindValue(':otp_code', $otpPlain);
        $stmt->bindValue(':type', $type);
        $stmt->bindValue(':expires_at', $expiresAt);
        $stmt->bindValue(':delete_at', $deleteAt);
        $stmt->execute();
        
        error_log("OTP stored for $email: $otpPlain (expires: $expiresAt, delete: $deleteAt)");
    }

    public function verifyAndConsume(string $email, string $otpPlain, string $type = 'individual'): bool {
        $stmt = $this->db->prepare("
            SELECT `otp_id`, `otp_code`, `expires_at`, `created_at`
            FROM `{$this->table}`
            WHERE `email` = :email AND `type` = :type
            LIMIT 1
        ");
        $stmt->bindValue(':email', strtolower(trim($email)));
        $stmt->bindValue(':type', $type);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$row) {
            error_log("OTP verification failed: No OTP found for email: $email, type: $type");
            return false;
        }


        if (strtotime($row['expires_at']) < time()) {
            error_log("OTP verification failed: OTP expired for email: $email. Expired at: {$row['expires_at']}");
            return false;
        }


        $ok = ($otpPlain === $row['otp_code']);
        
        if ($ok) {

            $this->deleteById((int)$row['otp_id']);
            error_log("OTP verification successful: OTP verified and consumed for email: $email");
        } else {
            error_log("OTP verification failed: Invalid OTP for email: $email. Expected: {$row['otp_code']}, Got: $otpPlain");
        }
        
        return $ok;
    }

    private function deleteById(int $id): void {
        $del = $this->db->prepare("DELETE FROM `{$this->table}` WHERE `otp_id` = :id");
        $del->bindValue(':id', $id, PDO::PARAM_INT);
        $del->execute();
    }

    public function cleanupOldOtps(): int {
        $today = date('Y-m-d');
        
        $stmt = $this->db->prepare("
            DELETE FROM `{$this->table}` 
            WHERE `delete_at` <= :today
        ");
        $stmt->bindValue(':today', $today);
        $stmt->execute();
        
        $count = $stmt->rowCount();
        if ($count > 0) {
            error_log("OTP Cleanup: Deleted $count old OTP(s) scheduled for deletion on or before $today");
        }
        
        return $count;
    }

    public function getExpiredOtps(): array {
        $stmt = $this->db->prepare("
            SELECT `otp_id`, `email`, `otp_code`, `type`, `created_at`, `expires_at`, `delete_at`
            FROM `{$this->table}`
            WHERE `expires_at` < NOW() AND `delete_at` > CURDATE()
            ORDER BY `created_at` DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllOtps(): array {
        $stmt = $this->db->prepare("
            SELECT `otp_id`, `email`, `otp_code`, `type`, `created_at`, `expires_at`, `delete_at`,
                   CASE 
                       WHEN `expires_at` >= NOW() THEN 'active'
                       ELSE 'expired'
                   END as status
            FROM `{$this->table}`
            ORDER BY `created_at` DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStats(): array {
        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN expires_at >= NOW() THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN expires_at < NOW() THEN 1 ELSE 0 END) as expired
            FROM `{$this->table}`
        ");
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>