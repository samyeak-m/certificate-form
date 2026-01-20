<?php
require_once __DIR__ . '/../model/database.php';

class InstitutionalModel {
    private $connection;
    private $table = "institutional";
private $timeoutMinutes = 30;

    public function __construct($pdo = null) {
        if ($pdo instanceof PDO) {
            $this->connection = $pdo;
        } else {
            $this->connection = (new Database())->getConnection();
        }
        $this->createTableIfNotExists();
        $this->ensureColumns();
    }

    private function createTableIfNotExists() {
        try {
            $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT NULL,
                `company` ENUM('EBPS (Municipality)', 'ECHS (Indian Embassy)', 'Ncell Vendor', 'GIOMS (Government)') NULL,
                `organization` VARCHAR(255) NOT NULL UNIQUE,
                `org_type` ENUM('PROPRIETORSHIP','PARTNERSHIP','PRIVATE','PUBLIC','NGO_INGO','GOVERNMENT','OTHERS') NULL,
                `org_type_other` VARCHAR(255) NULL,
                `phone_number` VARCHAR(20) NULL,
                `email` VARCHAR(255) NULL UNIQUE,
                `website` VARCHAR(255) NULL,
                `post_box` VARCHAR(50) NULL,
                `pan_vat_no` VARCHAR(100) NULL,
                `tax_clearance` DATE NULL,
                `province` ENUM('PROVINCENO1','MADHESHPROVINCE','BAGMATIPROVINCE','GANDAKIPROVINCE','LUMBANIPROVINCE','KARNALIPROVINCE','SUDURPASHCHIMPROVINCE') NULL,
                `district` VARCHAR(100) NULL,
                `vdc_municipality` VARCHAR(100) NULL,
                `city` VARCHAR(100) NULL,
                `ward_no` VARCHAR(20) NULL,
                `issuing_office` VARCHAR(255) NULL,
                `issuing_date` DATE NULL,
                `certificate_class` VARCHAR(10) NULL,
                `types` VARCHAR(20) NULL,
                `validity` VARCHAR(10) NULL,
                `applicant_name` VARCHAR(255) NULL,
                `applicant_email` VARCHAR(255) NULL,
                `applicant_phone` VARCHAR(20) NULL,
                `designation` VARCHAR(100) NULL,
                `attachments_json` LONGTEXT NULL,
                `payment_status` ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
                `payment_reference` VARCHAR(100) NULL,
                `payment_at` DATETIME NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_user_id` (`user_id`),
                INDEX `idx_payment_status` (`payment_status`),
                INDEX `idx_created_at` (`created_at`),
                FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci";
            $this->connection->exec($sql);
        } catch (PDOException $e) {
            error_log("Error creating institutional table: " . $e->getMessage());
        }
    }

    private function ensureColumns() {
        $stmt = $this->connection->prepare("SHOW COLUMNS FROM `{$this->table}`");
        $stmt->execute();
        $existing = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');

        $needed = [
'company' => "ENUM('EBPS (Municipality)', 'ECHS (Indian Embassy)', 'Ncell Vendor', 'GIOMS (Government)') NOT NULL DEFAULT 'EBPS (Municipality)'",
            'id' => "INT AUTO_INCREMENT PRIMARY KEY",
            'user_id' => "INT NULL COMMENT 'User who created this certificate'",
            'organization' => "VARCHAR(255) NOT NULL",
            'org_type' => "ENUM('PROPRIETORSHIP','PARTNERSHIP','PRIVATE','PUBLIC','NGO_INGO','GOVERNMENT','OTHERS') NULL",
            'org_type_other' => "VARCHAR(255) NULL",
            'phone_number' => "VARCHAR(20) NULL",
            'email' => "VARCHAR(255) NULL",
            'website' => "VARCHAR(255) NULL",
            'post_box' => "VARCHAR(50) NULL",
            'pan_vat_no' => "VARCHAR(100) NULL",
            'tax_clearance' => "DATE NULL",
            'province' => "ENUM('PROVINCENO1','MADHESHPROVINCE','BAGMATIPROVINCE','GANDAKIPROVINCE','LUMBANIPROVINCE','KARNALIPROVINCE','SUDURPASHCHIMPROVINCE') NULL",
            'district' => "VARCHAR(100) NULL",
            'vdc_municipality' => "VARCHAR(100) NULL",
            'city' => "VARCHAR(100) NULL",
            'ward_no' => "VARCHAR(20) NULL",
            'issuing_office' => "VARCHAR(255) NULL",
            'issuing_date' => "DATE NULL",
            'certificate_class' => "VARCHAR(10) NULL",
            'types' => "VARCHAR(20) NULL",
            'validity' => "VARCHAR(10) NULL",
            'applicant_name' => "VARCHAR(255) NULL",
            'applicant_email' => "VARCHAR(255) NULL",
            'applicant_phone' => "VARCHAR(20) NULL",
            'designation' => "VARCHAR(100) NULL",
            'attachments_json' => "LONGTEXT NULL",
            'certificate_status' => "ENUM('pending','approved','generating','complete','renew') DEFAULT 'pending' COMMENT 'Certificate processing status'",
            'editing_lock' => "VARCHAR(255) NULL COMMENT 'Session ID of user currently editing this certificate'",
            'lock_timestamp' => "DATETIME NULL COMMENT 'When the editing lock was acquired'",
            'payment_status' => "ENUM('pending','paid','failed','refunded') DEFAULT 'pending'",
            'payment_reference' => "VARCHAR(100) NULL",
            'payment_at' => "DATETIME NULL",
            'expiry_date' => "DATE NULL COMMENT 'Certificate expiry date'",
            'is_renew' => "VARCHAR(10) DEFAULT '0' COMMENT 'Renewal count (numbers only)'",
            'created_at' => "TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP",
            'updated_at' => "TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
        ];

        foreach ($needed as $col => $def) {
            if (!in_array($col, $existing, true)) {
                $sql = "ALTER TABLE `{$this->table}` ADD COLUMN `$col` $def";
                $this->connection->exec($sql);
            }
        }

        $this->ensureUserIdIndex();
    }

    private function ensureUserIdIndex() {
        try {
            $stmt = $this->connection->prepare("SHOW INDEX FROM `{$this->table}` WHERE Key_name = 'idx_user_id'");
            $stmt->execute();
            if ($stmt->rowCount() == 0) {
                $this->connection->exec("ALTER TABLE `{$this->table}` ADD INDEX `idx_user_id` (`user_id`)");
            }
        } catch (PDOException $e) {
            error_log("Error ensuring user_id index: " . $e->getMessage());
        }
    }

    public function create($data) {
        try {
            $columns = array_keys($data);
            $placeholders = array_fill(0, count($columns), '?');
            $sql = "INSERT INTO `{$this->table}` (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $this->connection->prepare($sql);
            $stmt->execute(array_values($data));
            return (int)$this->connection->lastInsertId();
        } catch(PDOException $e) {
            error_log("Error creating institutional record: " . $e->getMessage());
            return false;
        }
    }

    public function getAll() {
        try {
            $stmt = $this->connection->prepare("SELECT * FROM `{$this->table}` ORDER BY created_at DESC");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            error_log("Error fetching all institutional records: " . $exception->getMessage());
            return [];
        }
    }

    public function getById($id) {
        try {
            $stmt = $this->connection->prepare("SELECT * FROM `{$this->table}` WHERE id = :id LIMIT 1");
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            error_log("Error fetching institutional record by ID: " . $exception->getMessage());
            return null;
        }
    }

    public function update($id, $data) {
        try {
            $currentRecord = $this->getById($id);

            if (isset($data['payment_status']) && $data['payment_status'] === 'paid') {
                if ($currentRecord && $currentRecord['certificate_status'] === 'pending') {
                    $data['certificate_status'] = 'approved';
                    error_log("✓ Auto-approving institutional certificate ID {$id} after payment");
                }
            }

            if (isset($data['certificate_status']) && $data['certificate_status'] === 'complete') {
                $currentStatus = $currentRecord['certificate_status'] ?? '';
                if ($currentStatus !== 'complete') {
                    $expiryDate = $this->calculateExpiryDate($data);
                    if ($expiryDate) {
                        $data['expiry_date'] = $expiryDate;
                        error_log("✓ Auto-calculated expiry date for institutional certificate ID {$id}: {$expiryDate}");
                    }
                }
            }

            $setParts = [];
            foreach($data as $key => $value) {
                $setParts[] = "`$key` = ?";
            }
            $sql = "UPDATE `{$this->table}` SET " . implode(', ', $setParts) . " WHERE id = ?";
            $stmt = $this->connection->prepare($sql);
            $values = array_values($data);
            $values[] = $id;
            return $stmt->execute($values);
        } catch(PDOException $e) {
            error_log("Error updating institutional record: " . $e->getMessage());
            return false;
        }
    }

    public function delete($id) {
        try {
            $stmt = $this->connection->prepare("DELETE FROM `{$this->table}` WHERE id = :id");
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch(PDOException $exception) {
            error_log("Error deleting institutional record: " . $exception->getMessage());
            return false;
        }
    }

    public function getRecentPending($limit = 10) {
        try {
            $stmt = $this->connection->prepare("SELECT * FROM `{$this->table}` WHERE certificate_status = 'pending' ORDER BY created_at DESC LIMIT :limit");
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            error_log("Error fetching recent pending institutional records: " . $exception->getMessage());
            return [];
        }
    }

    public function getByUserIdOrEmail($userId, $email) {
        try {
            $stmt = $this->connection->prepare("SELECT * FROM `{$this->table}` WHERE user_id = :userId OR email = :email ORDER BY created_at DESC");
            $stmt->bindValue(':userId', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':email', $email);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            error_log("Error fetching institutional records by user ID or email: " . $exception->getMessage());
            return [];
        }
    }

    public function canEdit($id, $sessionId) {
        try {
            $stmt = $this->connection->prepare("SELECT certificate_status, edit_lock_session, edit_lock_expires FROM `{$this->table}` WHERE id = :id");
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $record = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$record) {
                return ['canEdit' => false, 'reason' => 'Record not found'];
            }

            $nonEditableStatuses = ['generating', 'complete'];
            if (in_array($record['certificate_status'], $nonEditableStatuses)) {
                return ['canEdit' => false, 'reason' => 'Certificate is in a non-editable status'];
            }

            if ($record['edit_lock_session'] && $record['edit_lock_session'] !== $sessionId) {
                if ($record['edit_lock_expires'] && strtotime($record['edit_lock_expires']) > time()) {
                    return ['canEdit' => false, 'reason' => 'Record is locked by another user'];
                }
            }

            return ['canEdit' => true];
        } catch (Exception $e) {
            error_log("Error checking edit permission: " . $e->getMessage());
            return ['canEdit' => false, 'reason' => 'Database error'];
        }
    }

    public function acquireEditLock($id, $sessionId) {
        try {
            $expires = date('Y-m-d H:i:s', time() + ($this->timeoutMinutes * 60));
            $stmt = $this->connection->prepare("UPDATE `{$this->table}` SET edit_lock_session = :sessionId, edit_lock_expires = :expires WHERE id = :id AND (edit_lock_session IS NULL OR edit_lock_expires < NOW())");
            $stmt->bindValue(':sessionId', $sessionId);
            $stmt->bindValue(':expires', $expires);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $success = $stmt->execute();

            if ($success && $stmt->rowCount() > 0) {
                return ['canEdit' => true];
            } else {
                return ['canEdit' => false, 'reason' => 'Failed to acquire lock'];
            }
        } catch (Exception $e) {
            error_log("Error acquiring edit lock: " . $e->getMessage());
            return ['canEdit' => false, 'reason' => 'Failed to acquire lock'];
        }
    }

    public function releaseEditLock($id, $sessionId) {
        try {
            $stmt = $this->connection->prepare("UPDATE `{$this->table}` SET edit_lock_session = NULL, edit_lock_expires = NULL WHERE id = :id AND edit_lock_session = :sessionId");
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':sessionId', $sessionId);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Error releasing edit lock: " . $e->getMessage());
            return false;
        }
    }

    public function clearExpiredLocks() {
        try {
            $stmt = $this->connection->prepare("UPDATE `{$this->table}` SET edit_lock_session = NULL, edit_lock_expires = NULL WHERE edit_lock_expires < NOW()");
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Error clearing expired locks: " . $e->getMessage());
            return false;
        }
    }

    public function clearEditLock($id) {
        try {
            $stmt = $this->connection->prepare("UPDATE `{$this->table}` SET edit_lock_session = NULL, edit_lock_expires = NULL WHERE id = :id");
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Error clearing edit lock: " . $e->getMessage());
            return false;
        }
    }

    public function getExpiringCertificates($userEmail) {
        try {
            $stmt = $this->connection->prepare("SELECT * FROM `{$this->table}` WHERE email = :email AND expiry_date IS NOT NULL AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) ORDER BY expiry_date ASC");
            $stmt->bindValue(':email', $userEmail);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error fetching expiring certificates: " . $e->getMessage());
            return [];
        }
    }

    public function renewCertificate($id, $userEmail) {
        try {
            $updateData = [
                'certificate_status' => 'pending',
                'payment_status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
                'edit_lock_session' => null,
                'edit_lock_expires' => null
            ];
            return $this->update($id, $updateData);
        } catch (Exception $e) {
            error_log("Error renewing certificate: " . $e->getMessage());
            return false;
        }
    }

    private function checkForDuplicates($data, $excludeId = null) {
        $checks = [

        ];

        foreach ($checks as $field => $columnName) {
            if (isset($data[$field]) && !empty($data[$field])) {
                $stmt = $this->connection->prepare("SELECT COUNT(*) as count FROM `{$this->table}` WHERE `$columnName` = :value" . ($excludeId ? " AND id != :excludeId" : ""));
                $stmt->bindValue(':value', $data[$field]);
                if ($excludeId) {
                    $stmt->bindValue(':excludeId', $excludeId, PDO::PARAM_INT);
                }
                $stmt->execute();
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($result['count'] > 0) {
                    throw new Exception("Duplicate entry for $field: {$data[$field]}");
                }
            }
        }
    }

    private function calculateExpiryDate($data) {

        $baseDate = date('Y-m-d');


        $validity = $data['validity'] ?? 'YEAR1';
$months = 12;

        switch (strtoupper($validity)) {
            case 'YEAR1':
                $months = 12;
                break;
            case 'YEAR2':
                $months = 24;
                break;
            case 'YEAR3':
                $months = 36;
                break;
            default:

                if (is_numeric($validity)) {
                    $months = (int)$validity;
                }
                break;
        }


        $expiryDate = date('Y-m-d', strtotime("+$months months", strtotime($baseDate)));
        return $expiryDate;
    }
}
?>
