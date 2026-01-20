<?php
require_once __DIR__ . '/database.php';

class OldCertificateModel {
    private $db;
    private $table = 'old_certificates';

    public function __construct($pdo = null) {
        if ($pdo instanceof PDO) {
            $this->db = $pdo;
        } else {
            $this->db = (new Database())->getConnection();
        }
        $this->ensureTable();
    }

    private function ensureTable(): void {
        $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `email` VARCHAR(255) NOT NULL UNIQUE,
            `certificate_type` ENUM('individual','institutional') NOT NULL,
            `certificate_class` VARCHAR(10) NULL,
            `expiry_date` DATE NOT NULL,
            `company` VARCHAR(100) NULL,
            `documents_json` LONGTEXT NULL,
            `notes` TEXT NULL,
            `created_by` VARCHAR(100) NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_certificate_type` (`certificate_type`),
            INDEX `idx_expiry_date` (`expiry_date`),
            INDEX `idx_email` (`email`(100))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci";
        $this->db->exec($sql);


        try {
            $this->db->exec("ALTER TABLE `{$this->table}` ADD UNIQUE KEY `unique_email` (`email`)");
        } catch (Exception $e) {

        }
    }

    public function create(array $data): int {

        $this->checkForDuplicates($data);

        $sql = "INSERT INTO `{$this->table}`
                (`email`, `certificate_type`, `certificate_class`, `expiry_date`, `company`, `documents_json`, `notes`, `created_by`)
                VALUES (:email, :certificate_type, :certificate_class, :expiry_date, :company, :documents_json, :notes, :created_by)";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':email', strtolower(trim($data['email'])));
        $stmt->bindValue(':certificate_type', $data['certificate_type']);
        $stmt->bindValue(':certificate_class', $data['certificate_class'] ?? null);
        $stmt->bindValue(':expiry_date', $data['expiry_date']);
        $stmt->bindValue(':company', $data['company'] ?? null);
        $stmt->bindValue(':documents_json', $data['documents_json'] ?? null);
        $stmt->bindValue(':notes', $data['notes'] ?? null);
        $stmt->bindValue(':created_by', $data['created_by'] ?? null);
        $stmt->execute();

        return (int)$this->db->lastInsertId();
    }

    public function getAll(): array {
        $sql = "SELECT * FROM `{$this->table}` ORDER BY expiry_date DESC, created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array {
        $sql = "SELECT * FROM `{$this->table}` WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function getByEmail(string $email): array {
        $sql = "SELECT * FROM `{$this->table}` WHERE email = :email ORDER BY expiry_date DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':email', strtolower(trim($email)));
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function update(int $id, array $data): bool {
        $setParts = [];
        foreach($data as $key => $value) {
            $setParts[] = "`{$key}` = :{$key}";
        }
        
        $sql = "UPDATE `{$this->table}` SET " . implode(', ', $setParts) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        
        foreach($data as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    public function delete(int $id): bool {
        $sql = "DELETE FROM `{$this->table}` WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function getExpiredCertificates(): array {
        $sql = "SELECT * FROM `{$this->table}` WHERE expiry_date < CURDATE() ORDER BY expiry_date DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getExpiringCertificates(int $days = 30): array {
        $sql = "SELECT * FROM `{$this->table}` 
                WHERE expiry_date >= CURDATE() 
                AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL :days DAY)
                ORDER BY expiry_date ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':days', $days, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function checkForDuplicates(array $data, int $excludeId = null): void {
        if (empty($data['email'])) {
            return;
        }

        try {
            $sql = "SELECT COUNT(*) AS cnt FROM `{$this->table}` WHERE email = :email";
            if ($excludeId) {
                $sql .= " AND id != :excludeId";
            }

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':email', strtolower(trim($data['email'])));
            if ($excludeId) {
                $stmt->bindValue(':excludeId', $excludeId, PDO::PARAM_INT);
            }
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row && (int)$row['cnt'] > 0) {
                throw new Exception("Duplicate old certificate for email: " . $data['email']);
            }
        } catch (PDOException $e) {
            error_log("Error checking duplicates in old_certificates: " . $e->getMessage());
            throw new Exception("Database error while checking duplicates");
        }
    }
}