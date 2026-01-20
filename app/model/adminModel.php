
<?php
require_once __DIR__ . '/database.php';

class AdminModel {
    private $db;
    private $table = 'admins';

    public function __construct($pdo = null) {
        if ($pdo != null) {
            $this->db = $pdo;
        } else {
            $this->db = (new Database())->getConnection();
        }
        $this->ensureTable();
        $this->createDefaultAdmin();
    }

    private function ensureTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(255) NOT NULL,
            `email` VARCHAR(255) NOT NULL UNIQUE,
            `password` VARCHAR(255) NOT NULL,
            `role` ENUM('super_admin','admin','viewer') DEFAULT 'admin',
            `permissions` JSON NULL,
            `is_active` TINYINT(1) DEFAULT 1,
            `last_login` DATETIME NULL,
            `created_by` INT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_email` (`email`),
            INDEX `idx_role` (`role`),
            INDEX `idx_is_active` (`is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci";
        $this->db->exec($sql);
    }

    private function createDefaultAdmin() {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM `{$this->table}`");
        $stmt->execute();
        $count = $stmt->fetchColumn();
        
        if ($count == 0) {

            $this->create([
                'name' => 'Super Admin',
                'email' => 'info@ncc.com.np',
                'password' => password_hash('admin123', PASSWORD_BCRYPT),
                'role' => 'super_admin',
                'is_active' => 1
            ]);
        }
    }

    public function create($data) {
        $sql = "INSERT INTO `{$this->table}` 
                (`name`, `email`, `password`, `role`, `permissions`, `is_active`, `created_by`) 
                VALUES (:name, :email, :password, :role, :permissions, :is_active, :created_by)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':name', $data['name']);
        $stmt->bindValue(':email', strtolower(trim($data['email'])));
        $stmt->bindValue(':password', $data['password']);
        $stmt->bindValue(':role', $data['role'] ?? 'admin');
        $stmt->bindValue(':permissions', isset($data['permissions']) ? json_encode($data['permissions']) : null);
        $stmt->bindValue(':is_active', $data['is_active'] ?? 1, PDO::PARAM_INT);
        $stmt->bindValue(':created_by', $data['created_by'] ?? null, PDO::PARAM_INT);
        $stmt->execute();
        
        return (int)$this->db->lastInsertId();
    }

    public function getAll() {
        $sql = "SELECT * FROM `{$this->table}` ORDER BY role ASC, created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $sql = "SELECT * FROM `{$this->table}` WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function getByEmail($email) {
        $sql = "SELECT * FROM `{$this->table}` WHERE email = :email AND is_active = 1 LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':email', strtolower(trim($email)));
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function update($id, $data) {
        $setParts = [];
        foreach($data as $key => $value) {
            if ($key !== 'id') {
                $setParts[] = "`{$key}` = :{$key}";
            }
        }
        
        $sql = "UPDATE `{$this->table}` SET " . implode(', ', $setParts) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        
        foreach($data as $key => $value) {
            if ($key !== 'id') {
                if ($key === 'permissions' && is_array($value)) {
                    $stmt->bindValue(":{$key}", json_encode($value));
                } else {
                    $stmt->bindValue(":{$key}", $value);
                }
            }
        }
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    public function updateLastLogin($id) {
        $sql = "UPDATE `{$this->table}` SET last_login = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function delete($id) {

        $admin = $this->getById($id);
        if ($admin && $admin['role'] === 'super_admin') {
            throw new Exception('Cannot delete super admin');
        }
        
        $sql = "DELETE FROM `{$this->table}` WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function verifyPassword($email, $password) {
        $admin = $this->getByEmail($email);
        
        if (!$admin) {
            return null;
        }
        
        if (password_verify($password, $admin['password'])) {
            $this->updateLastLogin($admin['id']);
            return $admin;
        }
        
        return null;
    }

    public function changePassword($id, $newPassword) {
        $sql = "UPDATE `{$this->table}` SET password = :password WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':password', password_hash($newPassword, PASSWORD_BCRYPT));
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }


    public function hasPermission($adminId, $permission) {
        $admin = $this->getById($adminId);
        if (!$admin) return false;
        

        if ($admin['role'] === 'super_admin') return true;
        

        if ($admin['is_active'] != 1) return false;
        

        if ($admin['permissions']) {
            $permissions = json_decode($admin['permissions'], true);
            return in_array($permission, $permissions ?? []);
        }
        
        return false;
    }
    

    public function canPerformAction($adminId, $action) {
        $admin = $this->getById($adminId);
        if (!$admin) return false;
        

        if ($admin['role'] === 'super_admin') return true;
        

        if ($admin['is_active'] != 1) return false;
        

        if ($admin['role'] === 'admin') {

            if (in_array($action, ['view', 'list'])) return true;
            

            return $this->hasPermission($adminId, $action);
        }
        

        if ($admin['role'] === 'viewer') {
            return in_array($action, ['view', 'list']);
        }
        
        return false;
    }
}
?>
