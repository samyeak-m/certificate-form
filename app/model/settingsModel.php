<?php
require_once __DIR__ . '/database.php';

class SettingsModel {
    private $db;
    private $table = 'settings';

    public function __construct($pdo = null) {
        if ($pdo instanceof PDO) {
            $this->db = $pdo;
        } else {
            $this->db = (new Database())->getConnection();
        }
        $this->ensureTable();
    }

    private function ensureTable(): void {
        $checkSql = "SELECT DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS 
                     WHERE TABLE_SCHEMA = DATABASE() 
                     AND TABLE_NAME = '{$this->table}' 
                     AND COLUMN_NAME = 'value'";
        $stmt = $this->db->prepare($checkSql);
        $stmt->execute();
        $columnInfo = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($columnInfo && $columnInfo['DATA_TYPE'] !== 'longtext') {
            $this->db->exec("DROP TABLE IF EXISTS `{$this->table}`");
        }

        $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `key` VARCHAR(100) NOT NULL UNIQUE,
            `value` LONGTEXT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci";
        $this->db->exec($sql);
    }

    public function get($key) {
        $sql = "SELECT `value` FROM `{$this->table}` WHERE `key` = :key LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':key', $key);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['value'] : null;
    }

    public function set($key, $value) {
        $existing = $this->get($key);
        
        if ($existing !== null) {
            $sql = "UPDATE `{$this->table}` SET `value` = :value WHERE `key` = :key";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':value', $value);
            $stmt->bindValue(':key', $key);
            return $stmt->execute();
        } else {
            $sql = "INSERT INTO `{$this->table}` (`key`, `value`) VALUES (:key, :value)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':key', $key);
            $stmt->bindValue(':value', $value);
            return $stmt->execute();
        }
    }

    public function delete($key) {
        $sql = "DELETE FROM `{$this->table}` WHERE `key` = :key";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':key', $key);
        return $stmt->execute();
    }

    public function getAll() {
        $sql = "SELECT * FROM `{$this->table}` ORDER BY `key`";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

