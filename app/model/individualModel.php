<?php
require_once __DIR__ . '/../model/database.php';


class IndividualModel {
    private $connection;
    private $table = "individual";
private $timeoutMinutes = 30;

    public function __construct($pdo = null) {
        if ($pdo instanceof PDO) {
            $this->connection = $pdo;
        } else {
            $database = new Database();
            $this->connection = $database->getConnection();
        }
        $this->createTableIfNotExists();
        $this->ensureColumns();
        $this->dropUnusedColumns();
    }

    private function createTableIfNotExists() {
        try {
            $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT NULL COMMENT 'User who created this certificate',
                `first_name` VARCHAR(100) NOT NULL,
                `middle_name` VARCHAR(100),
                `last_name` VARCHAR(100) NOT NULL,

                -- Base contacts
                `email` VARCHAR(255) NULL UNIQUE,
                `phone_number` VARCHAR(20) NULL,
                `alternate_phone_number` VARCHAR(20) NULL,

                `dob_ad` DATE NULL,
                `dob_bs` VARCHAR(10) NULL,

                `citizenship_type` ENUM('citizenship','passport') DEFAULT 'citizenship',
                `citizenship_passport_no` VARCHAR(100) NULL,
                `issuing_office` VARCHAR(255) NULL DEFAULT 'Office of Company Register',
                `date_of_issue` DATE NULL,
                `duration_of_validity` VARCHAR(50) NULL,

                -- Permanent Address
                `perm_province` ENUM('PROVINCENO1','MADHESHPROVINCE','BAGMATIPROVINCE','GANDAKIPROVINCE','LUMBANIPROVINCE','KARNALIPROVINCE','SUDURPASHCHIMPROVINCE') NULL,
                `perm_district` VARCHAR(100) NULL,
                `perm_vdc_municipality` VARCHAR(100) NULL,
                `perm_city` VARCHAR(100) NULL,
                `perm_ward_no` VARCHAR(20) NULL,
                `perm_post_box_no` VARCHAR(50) NULL,
                `perm_contact_number` VARCHAR(20) NULL,

                -- Secondary Address
                `sec_province` ENUM('PROVINCENO1','MADHESHPROVINCE','BAGMATIPROVINCE','GANDAKIPROVINCE','LUMBANIPROVINCE','KARNALIPROVINCE','SUDURPASHCHIMPROVINCE') NULL,
                `sec_district` VARCHAR(100) NULL,
                `sec_vdc_municipality` VARCHAR(100) NULL,
                `sec_city` VARCHAR(100) NULL,
                `sec_ward_no` VARCHAR(20) NULL,
                `sec_post_box_no` VARCHAR(50) NULL,
                `sec_contact_number` VARCHAR(20) NULL,

                `certificate_class` VARCHAR(10) NULL,
                `certificate_types` VARCHAR(20) NULL,
                `certificate_validity` VARCHAR(20) NULL COMMENT 'Validity period (YEAR1 or YEAR2)',
                `max_txn_threshold` DECIMAL(15,2) NULL COMMENT 'Maximum threshold of each transaction',

                `attachments_json` LONGTEXT NULL,
                `applicant_name` VARCHAR(255) NULL,
                `payment_status` ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
                `payment_reference` VARCHAR(100),
                `payment_at` DATETIME NULL,
                `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

                UNIQUE KEY `uniq_email` (`email`),
                UNIQUE KEY `uniq_phone_number` (`phone_number`),
                UNIQUE KEY `uniq_alternate_phone_number` (`alternate_phone_number`),
                UNIQUE KEY `uniq_citizenship_passport_no` (`citizenship_passport_no`),

                INDEX `idx_user_id` (`user_id`),
                INDEX `idx_payment_status` (`payment_status`),
                INDEX `idx_created_at` (`created_at`),
                
                FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci";
            $this->connection->exec($sql);
        } catch (PDOException $e) {
            die("Table creation error: " . $e->getMessage());
        }
    }

    private function ensureColumns() {
        $stmt = $this->connection->prepare("SHOW COLUMNS FROM `{$this->table}`");
        $stmt->execute();
        $existing = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');

        if (!in_array('id', $existing, true)) {
            $this->connection->exec("ALTER TABLE `{$this->table}` ADD COLUMN `id` INT AUTO_INCREMENT PRIMARY KEY FIRST");
        }

        $needed = [
            'user_id' => "INT NULL COMMENT 'User who created this certificate'",
            'first_name' => "VARCHAR(100) NOT NULL",
            'middle_name' => "VARCHAR(100) NULL",
            'last_name' => "VARCHAR(100) NOT NULL",

            'email' => "VARCHAR(255) NULL",
            'phone_number' => "VARCHAR(20) NULL",
            'alternate_phone_number' => "VARCHAR(20) NULL",
            'dob_ad' => "DATE NULL",
            'dob_bs' => "VARCHAR(10) NULL",
            'gender' => "ENUM('male','female','other') NULL COMMENT 'Gender/Sex of the individual'",

            'citizenship_type' => "ENUM('citizenship','passport') DEFAULT 'citizenship'",
            'citizenship_passport_no' => "VARCHAR(100) NULL",
            'issuing_office' => "VARCHAR(255) NULL DEFAULT 'Office of Company Register'",
            'date_of_issue' => "DATE NULL",
            'duration_of_validity' => "VARCHAR(50) NULL",

            'perm_province' => "ENUM('PROVINCENO1','MADHESHPROVINCE','BAGMATIPROVINCE','GANDAKIPROVINCE','LUMBANIPROVINCE','KARNALIPROVINCE','SUDURPASHCHIMPROVINCE') NULL",
            'perm_district' => "VARCHAR(100) NULL",
            'perm_vdc_municipality' => "VARCHAR(100) NULL",
            'perm_city' => "VARCHAR(100) NULL",
            'perm_ward_no' => "VARCHAR(20) NULL",
            'perm_post_box_no' => "VARCHAR(50) NULL",
            'perm_contact_number' => "VARCHAR(20) NULL",

            'sec_province' => "ENUM('PROVINCENO1','MADHESHPROVINCE','BAGMATIPROVINCE','GANDAKIPROVINCE','LUMBANIPROVINCE','KARNALIPROVINCE','SUDURPASHCHIMPROVINCE') NULL",
            'sec_district' => "VARCHAR(100) NULL",
            'sec_vdc_municipality' => "VARCHAR(100) NULL",
            'sec_city' => "VARCHAR(100) NULL",
            'sec_ward_no' => "VARCHAR(20) NULL",
            'sec_post_box_no' => "VARCHAR(50) NULL",
            'sec_contact_number' => "VARCHAR(20) NULL",

            'certificate_class' => "VARCHAR(10) NULL",
            'certificate_types' => "VARCHAR(50) NULL COMMENT 'Certificate types: SIGNING, ENCRYPTION, or BOTH'",
            'certificate_validity' => "VARCHAR(20) NULL COMMENT 'Certificate validity period: YEAR1, YEAR2, YEAR3'",
            'max_txn_threshold' => "DECIMAL(15,2) NULL COMMENT 'Maximum threshold of each transaction'",
            'applicant_name' => "VARCHAR(255) NULL",
            'attachments_json' => "LONGTEXT NULL",
            'certificate_status' => "ENUM('pending','approved','generating','complete','renew') DEFAULT 'pending' COMMENT 'Certificate processing status'",
            'editing_lock' => "VARCHAR(255) NULL COMMENT 'Session ID of user currently editing this certificate'",
            'lock_timestamp' => "DATETIME NULL COMMENT 'When the editing lock was acquired'",
            'payment_status' => "ENUM('pending','paid','failed','refunded') DEFAULT 'pending'",
            'payment_reference' => "VARCHAR(255) NULL COMMENT 'Payment reference number'",
            'payment_at' => "DATETIME NULL",
            'expiry_date' => "DATE NULL COMMENT 'Certificate expiry date'",
            'is_renew' => "VARCHAR(10) DEFAULT '0' COMMENT 'Renewal count (numbers only)'",
            'created_at' => "TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP",
            'updated_at' => "TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
        ];

        foreach ($needed as $col => $def) {
            if (!in_array($col, $existing, true)) {
                try {
                    $this->connection->exec("ALTER TABLE `{$this->table}` ADD COLUMN `{$col}` {$def}");
                    error_log("✓ Added column: {$col}");
                } catch (PDOException $e) {
                    error_log("⚠️ Failed to add column {$col}: " . $e->getMessage());
                }
            }
        }


        $this->migrateZoneToProvince();

        $this->ensureUniqueIndexes();
        $this->ensureUserIdIndex();
    }

    private function migrateZoneToProvince() {
        $stmt = $this->connection->prepare("SHOW COLUMNS FROM `{$this->table}`");
        $stmt->execute();
        $existing = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');


        if (in_array('perm_zone', $existing, true)) {
            try {


                $this->connection->exec("UPDATE `{$this->table}` SET `perm_province` = `perm_zone` WHERE `perm_zone` IS NOT NULL AND `perm_province` IS NULL");
            } catch (PDOException $e) {
                error_log("Zone to province migration failed: " . $e->getMessage());
            }
        }

        if (in_array('sec_zone', $existing, true)) {
            try {
                $this->connection->exec("UPDATE `{$this->table}` SET `sec_province` = `sec_zone` WHERE `sec_zone` IS NOT NULL AND `sec_province` IS NULL");
            } catch (PDOException $e) {
                error_log("Zone to province migration failed: " . $e->getMessage());
            }
        }
    }

    private function ensureUserIdIndex() {
        try {
            $stmt = $this->connection->prepare("SHOW INDEX FROM `{$this->table}` WHERE Key_name = 'idx_user_id'");
            $stmt->execute();
            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                $this->connection->exec("ALTER TABLE `{$this->table}` ADD INDEX `idx_user_id` (`user_id`)");
                error_log("✓ idx_user_id index added");
            }
        } catch (PDOException $e) {
            error_log("User ID index creation skipped: " . $e->getMessage());
        }
    }

    private function dropUnusedColumns() {
        $toDrop = [

            'digital_signature_class1','digital_signature_class2','digital_signature_class3',
            'encryption','encryption_2years','course_primary','course_telephone_no',
            'purpose_detail','fees_detail','photo_path','signature_path','citizenship_copy_path','alternate_email',

            'district','city','contact_number',
'status',
            'certificate_type',
            'perm_zone',
            'sec_zone'
        ];

        $stmt = $this->connection->prepare("SHOW COLUMNS FROM `{$this->table}`");
        $stmt->execute();
        $existing = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');

        foreach ($toDrop as $col) {
            if (in_array($col, $existing, true)) {
                try {
                    $this->connection->exec("ALTER TABLE `{$this->table}` DROP COLUMN `{$col}`");
                } catch (PDOException $e) {
                    error_log("Drop column '{$col}' failed: " . $e->getMessage());
                }
            }
        }


        try {
            $stmt = $this->connection->prepare("SHOW INDEX FROM `{$this->table}` WHERE Key_name = 'idx_status'");
            $stmt->execute();
            if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                $this->connection->exec("DROP INDEX `idx_status` ON `{$this->table}`");
            }
        } catch (PDOException $e) {
            error_log("Drop index 'idx_status' skipped: " . $e->getMessage());
        }
    }

    private function ensureUniqueIndexes() {
        $stmt = $this->connection->prepare("SHOW INDEX FROM `{$this->table}`");
        $stmt->execute();
        $indexes = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Key_name');

        $uniques = [
            'uniq_email' => '(`email`)',
            'uniq_phone_number' => '(`phone_number`)',
'uniq_alternate_phone_number' => '(`alternate_phone_number`)',
            'uniq_citizenship_passport_no' => '(`citizenship_passport_no`)',
        ];

        foreach ($uniques as $name => $cols) {
            if (!in_array($name, $indexes, true)) {
                try {
                    $this->connection->exec("CREATE UNIQUE INDEX `{$name}` ON `{$this->table}` {$cols}");
                } catch (PDOException $e) {
                    error_log("Unique index '{$name}' creation skipped: " . $e->getMessage());
                }
            }
        }
    }

    public function create($data) {
        try {
            if (empty($data)) throw new Exception("No data to insert");


            if (empty($data['applicant_name'])) {
                $parts = array_filter([trim($data['first_name'] ?? ''), trim($data['middle_name'] ?? ''), trim($data['last_name'] ?? '')]);
                $data['applicant_name'] = trim(implode(' ', $parts));
            }


            $ctype = $data['citizenship_type'] ?? 'citizenship';
            if ($ctype !== 'passport') {
                $data['date_of_issue'] = null;
                $data['duration_of_validity'] = null;
            }

            $keys = array_keys($data);
            $cols = '`' . implode('`, `', $keys) . '`';
            $phs  = ':' . implode(', :', $keys);
            $sql = "INSERT INTO `{$this->table}` ({$cols}) VALUES ({$phs})";
            $stmt = $this->connection->prepare($sql);

            foreach ($data as $key => $value) {
                $stmt->bindValue(":{$key}", $value);
            }
            $stmt->execute();
            return (int)$this->connection->lastInsertId();
        } catch(PDOException $e) {

            if ($e->getCode() === '23000' && isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1062) {
                $msg = $e->getMessage();
                if (strpos($msg, 'uniq_email') !== false) throw new Exception("Email address already exists");
                if (strpos($msg, 'uniq_phone_number') !== false) throw new Exception("Phone number already exists");
                if (strpos($msg, 'uniq_alternate_phone_number') !== false) throw new Exception("Alternate phone number already exists");
                if (strpos($msg, 'uniq_citizenship_passport_no') !== false) throw new Exception("Citizenship/Passport number already exists");
                throw new Exception("Duplicate entry detected");
            }
            throw new Exception("Database error: " . $e->getMessage());
        }
    }

    public function getAll() {
        try {
            $sql = "SELECT * FROM `{$this->table}` ORDER BY created_at DESC";
            $stmt = $this->connection->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            throw new Exception("Fetch error: " . $exception->getMessage());
        }
    }

    public function getById($id) {
        try {
            $sql = "SELECT * FROM `{$this->table}` WHERE id = :id LIMIT 1";
            $stmt = $this->connection->prepare($sql);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            throw new Exception("Fetch error: " . $exception->getMessage());
        }
    }

    public function update($id, $data) {
        try {

            $currentRecord = $this->getById($id);


            if (isset($data['payment_status']) && $data['payment_status'] === 'paid') {

                if ($currentRecord && $currentRecord['certificate_status'] === 'pending') {
                    $data['certificate_status'] = 'approved';
                }
            }


            if (isset($data['certificate_status']) && $data['certificate_status'] === 'complete') {
                $currentStatus = $currentRecord['certificate_status'] ?? '';
                

                if ($currentStatus !== 'complete') {
                    $expiryDate = $this->calculateExpiryDate($data);
                    if ($expiryDate) {
                        $data['expiry_date'] = $expiryDate;
                        error_log("✓ Auto-calculated expiry date for individual certificate ID {$id}: {$expiryDate}");
                    }
                }
            }

            if (empty($data['applicant_name'])) {
                $parts = array_filter([trim($data['first_name'] ?? ''), trim($data['middle_name'] ?? ''), trim($data['last_name'] ?? '')]);
                if ($parts) $data['applicant_name'] = trim(implode(' ', $parts));
            }
            $ctype = $data['citizenship_type'] ?? null;
            if ($ctype && $ctype !== 'passport') {
                $data['date_of_issue'] = null;
                $data['duration_of_validity'] = null;
            }


            $this->checkForDuplicates($data, $id);

            $setParts = [];
            foreach($data as $key => $value) $setParts[] = "`{$key}` = :{$key}";
            $sql = "UPDATE `{$this->table}` SET " . implode(', ', $setParts) . " WHERE id = :id";
            $stmt = $this->connection->prepare($sql);

            foreach($data as $key => $value) $stmt->bindValue(":{$key}", $value);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);

            return $stmt->execute();
        } catch(PDOException $e) {
            if ($e->getCode() === '23000' && isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1062) {
                $msg = $e->getMessage();
                if (strpos($msg, 'uniq_email') !== false) throw new Exception("Duplicate email");
                if (strpos($msg, 'uniq_phone_number') !== false) throw new Exception("Duplicate phone number");
                if (strpos($msg, 'uniq_citizenship_passport_no') !== false) throw new Exception("Duplicate citizenship/passport no");
            }
            throw new Exception("Update error: " . $e->getMessage());
        }
    }

    private function checkForDuplicates($data, $excludeId = null) {
        $checks = [
            'email' => 'uniq_email',
            'phone_number' => 'uniq_phone_number',
            'alternate_phone_number' => 'uniq_alternate_phone_number',
            'citizenship_passport_no' => 'uniq_citizenship_passport_no'
        ];

        foreach ($checks as $field => $indexName) {
            if (!empty($data[$field])) {

                $tables = ['individual', 'institutional', 'old_certificate'];
$emailColumn = 'email';

                foreach ($tables as $table) {
                    $sql = "SELECT COUNT(*) as count FROM `{$table}` WHERE `{$emailColumn}` = :value";
                    $params = [':value' => $data[$field]];

                    if ($excludeId !== null && $table === $this->table) {
                        $sql .= " AND id != :exclude_id";
                        $params[':exclude_id'] = $excludeId;
                    }

                    try {
                        $stmt = $this->connection->prepare($sql);
                        foreach ($params as $param => $value) {
                            $stmt->bindValue($param, $value);
                        }
                        $stmt->execute();
                        $result = $stmt->fetch(PDO::FETCH_ASSOC);

                        if ($result['count'] > 0) {
                            $fieldNames = [
                                'email' => 'Email address',
                                'phone_number' => 'Phone number',
                                'alternate_phone_number' => 'Alternate phone number',
                                'citizenship_passport_no' => 'Citizenship/Passport number'
                            ];
                            throw new Exception($fieldNames[$field] . " already exists");
                        }
                    } catch (PDOException $e) {

                        continue;
                    }
                }
            }
        }
    }

    public function delete($id) {
        try {
            $sql = "DELETE FROM `{$this->table}` WHERE id = :id";
            $stmt = $this->connection->prepare($sql);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch(PDOException $exception) {
            throw new Exception("Delete error: " . $exception->getMessage());
        }
    }

    public function getRecentPending($limit = 10) {
        try {
            $sql = "SELECT * FROM `{$this->table}` 
                    WHERE payment_status = 'pending' 
                    ORDER BY created_at DESC 
                    LIMIT :limit";
            $stmt = $this->connection->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            throw new Exception("Fetch error: " . $exception->getMessage());
        }
    }


    public function getByUserIdOrEmail($userId, $email) {
        try {
            $sql = "SELECT * FROM `{$this->table}` 
                    WHERE user_id = :user_id 
                    OR email = :email 
                    ORDER BY created_at DESC";
            $stmt = $this->connection->prepare($sql);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':email', strtolower(trim($email)));
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch(PDOException $exception) {
            throw new Exception("Fetch error: " . $exception->getMessage());
        }
    }

    public function canEdit($id, $sessionId) {
        try {
            $record = $this->getById($id);
            if (!$record) {
                return ['canEdit' => false, 'reason' => 'Record not found'];
            }
            

            $allowedStatuses = ['pending', 'approved'];
            if (!in_array($record['certificate_status'], $allowedStatuses)) {
                return ['canEdit' => false, 'reason' => 'Record cannot be edited in current status'];
            }
            

            $lock = $record['editing_lock'] ?? null;
            if ($lock && $lock !== $sessionId) {

                $lockTime = $record['lock_timestamp'] ?? null;
                if ($lockTime && (time() - strtotime($lockTime)) > ($this->timeoutMinutes * 60)) {

                    $this->clearEditLock($id);
                } else {
                    return ['canEdit' => false, 'reason' => 'Record is being edited by another user'];
                }
            }
            
            return ['canEdit' => true];
        } catch (Exception $e) {
            return ['canEdit' => false, 'reason' => 'Error: ' . $e->getMessage()];
        }
    }

    public function acquireEditLock($id, $sessionId) {
        try {
            $result = $this->canEdit($id, $sessionId);
            if (!$result['canEdit']) {
                return $result;
            }
            
            $sql = "UPDATE `{$this->table}` 
                    SET editing_lock = :session_id, lock_timestamp = NOW() 
                    WHERE id = :id";
            $stmt = $this->connection->prepare($sql);
            $stmt->bindParam(':session_id', $sessionId);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                return ['canEdit' => true];
            }
            
            return ['canEdit' => false, 'reason' => 'Failed to acquire lock'];
        } catch (Exception $e) {
            return ['canEdit' => false, 'reason' => 'Error: ' . $e->getMessage()];
        }
    }

    public function releaseEditLock($id, $sessionId) {
        try {
            $sql = "UPDATE `{$this->table}` 
                    SET editing_lock = NULL, lock_timestamp = NULL 
                    WHERE id = :id AND editing_lock = :session_id";
            $stmt = $this->connection->prepare($sql);
            $stmt->bindParam(':session_id', $sessionId);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log('Release edit lock failed: ' . $e->getMessage());
            return false;
        }
    }


    public function clearExpiredLocks() {
        try {
            $sql = "UPDATE `{$this->table}` 
                    SET editing_lock = NULL, lock_timestamp = NULL 
                    WHERE lock_timestamp < DATE_SUB(NOW(), INTERVAL {$this->timeoutMinutes} MINUTE)";
            $stmt = $this->connection->prepare($sql);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log('Clear expired locks failed: ' . $e->getMessage());
            return false;
        }
    }

    public function clearEditLock($id) {
        try {
            $sql = "UPDATE `{$this->table}` 
                    SET editing_lock = NULL, lock_timestamp = NULL 
                    WHERE id = :id";
            $stmt = $this->connection->prepare($sql);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log('Clear edit lock failed: ' . $e->getMessage());
            return false;
        }
    }

    public function getExpiringCertificates($userEmail) {
        try {
            $sql = "SELECT * FROM `{$this->table}` 
                    WHERE email = :email 
                    AND (
                        expiry_date IS NULL 
                        OR expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                    )
                    AND certificate_status = 'complete'
                    ORDER BY expiry_date ASC";
            $stmt = $this->connection->prepare($sql);
            $stmt->bindValue(':email', strtolower(trim($userEmail)));
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log('Get expiring certificates failed: ' . $e->getMessage());
            return [];
        }
    }

    public function renewCertificate($id, $userEmail) {
        try {

            $cert = $this->getById($id);
            if (!$cert || strtolower($cert['email']) !== strtolower($userEmail)) {
                throw new Exception('Certificate not found or access denied');
            }


$validityMonths = 12;
            if ($cert['certificate_validity'] === 'YEAR2') {
                $validityMonths = 24;
            } elseif ($cert['certificate_validity'] === 'YEAR3') {
                $validityMonths = 36;
            }

            $newExpiryDate = date('Y-m-d', strtotime("+{$validityMonths} months"));


            $updateData = [
                'payment_status' => 'pending',
                'certificate_status' => 'pending',
                'expiry_date' => $newExpiryDate,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
                'payment_reference' => null,
                'payment_at' => null
            ];

            return $this->update($id, $updateData);
        } catch (Exception $e) {
            error_log('Renew certificate failed: ' . $e->getMessage());
            throw $e;
        }
    }

    private function calculateExpiryDate($data) {

        $baseDate = date('Y-m-d');
        

        $validity = $data['certificate_validity'] ?? 'YEAR1';
$months = 12;
        
        switch (strtoupper($validity)) {
            case 'YEAR2':
            case '2':
                $months = 24;
                break;
            case 'YEAR3':
            case '3':
                $months = 36;
                break;
            case 'YEAR1':
            case '1':
            default:
                $months = 12;
                break;
        }
        
        return date('Y-m-d', strtotime("+{$months} months", strtotime($baseDate)));
    }
}
?>
