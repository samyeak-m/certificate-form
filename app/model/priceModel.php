<?php
require_once __DIR__ . '/database.php';

class PriceModel {
    private $db;
    private $table = 'price';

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
            `pid` INT AUTO_INCREMENT PRIMARY KEY,
            `class` VARCHAR(10) NOT NULL,
            `type` ENUM('individual','institutional') NOT NULL,
            `validity` VARCHAR(10) NOT NULL,
            `company` VARCHAR(100) NULL,
            `price` DECIMAL(10,2) NOT NULL,
            `qr_code` LONGTEXT NULL,
            `display` TINYINT(1) DEFAULT 1,
            `created_by` INT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_class` (`class`),
            INDEX `idx_type` (`type`),
            INDEX `idx_company` (`company`(50))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci";
        $this->db->exec($sql);

        $settingsTable = 'settings';
        $settingsSql = "CREATE TABLE IF NOT EXISTS `{$settingsTable}` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `key` VARCHAR(100) NOT NULL UNIQUE,
            `value` TEXT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci";
        $this->db->exec($settingsSql);
    }

    public function create(array $data): int {
        $this->checkForDuplicates($data);

        $sql = "INSERT INTO `{$this->table}`
                (`class`, `type`, `validity`, `company`, `price`, `qr_code`, `display`, `created_by`)
                VALUES (:class, :type, :validity, :company, :price, :qr_code, :display, :created_by)";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':class', $data['class']);
        $stmt->bindValue(':type', $data['type']);
        $stmt->bindValue(':validity', $data['validity']);
        $stmt->bindValue(':company', $data['company'] ?? null);
        $stmt->bindValue(':price', $data['price']);
        $stmt->bindValue(':qr_code', $data['qr_code'] ?? null);
        $stmt->bindValue(':display', $data['display'] ?? 1, PDO::PARAM_INT);
        $stmt->bindValue(':created_by', $data['created_by'] ?? null, PDO::PARAM_INT);
        $stmt->execute();

        return (int)$this->db->lastInsertId();
    }

    public function getAll(bool $includeHidden = false): array {
        $sql = "SELECT * FROM `{$this->table}`";
        if (!$includeHidden) {
            $sql .= " WHERE `display` = 1";
        }
        $sql .= " ORDER BY `class`, `type`, `validity`, `company`, created_at DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllVisible(): array {
        return $this->getAll(false);
    }

    public function getById(int $id): ?array {
        $sql = "SELECT * FROM `{$this->table}` WHERE pid = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function update(int $id, array $data): bool {
        $this->checkForDuplicates($data, $id);

        $setParts = [];
        foreach(['class', 'type', 'validity', 'company', 'price', 'qr_code', 'display'] as $key) {
            if (array_key_exists($key, $data)) {
                $setParts[] = "`{$key}` = :{$key}";
            }
        }
        
        if (isset($data['updated_by'])) {
            $setParts[] = "`updated_by` = :updated_by";
        }

        if (empty($setParts)) {
            return false;
        }
        
        $sql = "UPDATE `{$this->table}` SET " . implode(', ', $setParts) . " WHERE pid = :id";
        $stmt = $this->db->prepare($sql);
        
        foreach($data as $key => $value) {
            if (in_array($key, ['class', 'type', 'validity', 'company', 'price', 'qr_code', 'display', 'updated_by'])) {
                if ($key === 'price' && is_numeric($value)) {
                    $stmt->bindValue(":{$key}", (float)$value);
                } elseif ($key === 'display') {
                    $stmt->bindValue(":{$key}", (int)$value, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue(":{$key}", $value);
                }
            }
        }
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    public function softDelete(int $id): bool {
        return $this->update($id, ['display' => 0]);
    }

    public function restore(int $id): bool {
        return $this->update($id, ['display' => 1]);
    }

    public function delete(int $id): bool {
        $sql = "DELETE FROM `{$this->table}` WHERE pid = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function getByFilters(array $filters): array {
        $where = [];
        $params = [];

        if (isset($filters['display'])) {
            $where[] = "`display` = :display";
            $params[':display'] = $filters['display'];
        } else {
            $where[] = "`display` = 1";
        }

        if (!empty($filters['class'])) {
            $where[] = "`class` = :class";
            $params[':class'] = $filters['class'];
        }

        if (!empty($filters['type'])) {
            $where[] = "`type` = :type";
            $params[':type'] = $filters['type'];
        }

        if (!empty($filters['validity'])) {
            $where[] = "`validity` = :validity";
            $params[':validity'] = $filters['validity'];
        }

        if (!empty($filters['company'])) {
            $where[] = "`company` = :company";
            $params[':company'] = $filters['company'];
        }

        if (!empty($filters['min_price'])) {
            $where[] = "`price` >= :min_price";
            $params[':min_price'] = (float)$filters['min_price'];
        }

        if (!empty($filters['max_price'])) {
            $where[] = "`price` <= :max_price";
            $params[':max_price'] = (float)$filters['max_price'];
        }

        $sql = "SELECT * FROM `{$this->table}`";
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY `class`, `type`, `validity`, `company`, created_at DESC";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPrice(int $class, string $type, string $validity, ?string $company = null): ?array {
        $sql = "SELECT * FROM `{$this->table}` 
                WHERE `class` = :class 
                AND `type` = :type 
                AND `validity` = :validity 
                AND `display` = 1";
        $params = [
            ':class' => $class,
            ':type' => $type,
            ':validity' => $validity
        ];

        if ($company !== null) {
            $sql .= " AND `company` = :company";
            $params[':company'] = $company;
        } else {
            $sql .= " AND `company` IS NULL";
        }

        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function getUniqueValues(): array {
        return [
            'classes' => $this->getDistinctValues('class'),
            'types' => $this->getDistinctValues('type'),
            'validities' => $this->getDistinctValues('validity'),
            'companies' => $this->getDistinctValues('company'),
        ];
    }

    private function getDistinctValues(string $column): array {
        $sql = "SELECT DISTINCT `{$column}` FROM `{$this->table}` 
                WHERE `{$column}` IS NOT NULL 
                ORDER BY `{$column}`";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    private function checkForDuplicates(array $data, int $excludeId = null): void {
        if (empty($data['class']) || empty($data['type']) || empty($data['validity'])) {
            return;
        }

        try {
            $sql = "SELECT COUNT(*) AS cnt FROM `{$this->table}` 
                    WHERE `class` = :class 
                    AND `type` = :type 
                    AND `validity` = :validity";
            
            $params = [
                ':class' => $data['class'],
                ':type' => $data['type'],
                ':validity' => $data['validity']
            ];

            if (isset($data['company'])) {
                if ($data['company'] === null || $data['company'] === '') {
                    $sql .= " AND `company` IS NULL";
                } else {
                    $sql .= " AND `company` = :company";
                    $params[':company'] = $data['company'];
                }
            } else {
                $sql .= " AND `company` IS NULL";
            }

            if ($excludeId) {
                $sql .= " AND pid != :excludeId";
                $params[':excludeId'] = $excludeId;
            }

            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row && (int)$row['cnt'] > 0) {
                $company = $data['company'] ?? 'NULL';
                throw new Exception("Price already exists for class: {$data['class']}, type: {$data['type']}, validity: {$data['validity']}, company: {$company}");
            }
        } catch (PDOException $e) {
            error_log("Error checking duplicates in price: " . $e->getMessage());
            throw new Exception("Database error while checking duplicates");
        }
    }
}
?>

