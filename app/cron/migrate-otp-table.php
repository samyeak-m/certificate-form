<?php
if (!isset($_GET['secret']) || $_GET['secret'] !== 'migrate_2024') {
    die('Access denied. Use: ?secret=migrate_2024');
}

require_once __DIR__ . '/../model/database.php';

try {
    $db = (new Database())->getConnection();
    $table = 'otp';
    
    echo "<h2>OTP Table Migration</h2>";
    echo "<pre>";
    

    $stmt = $db->prepare("SHOW COLUMNS FROM `{$table}`");
    $stmt->execute();
    $existing = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
    
    echo "Existing columns: " . implode(', ', $existing) . "\n\n";
    

    if (in_array('otp_hash', $existing) && !in_array('otp_code', $existing)) {
        echo "Migrating from otp_hash to otp_code (plain text)...\n";
        $db->exec("ALTER TABLE `{$table}` 
            CHANGE COLUMN `otp_hash` `otp_code` VARCHAR(10) NOT NULL COMMENT 'Plain text OTP for development'");
        echo "✓ Migrated to otp_code\n\n";
    } elseif (!in_array('otp_code', $existing)) {
        echo "Adding otp_code column...\n";
        $db->exec("ALTER TABLE `{$table}` 
            ADD COLUMN `otp_code` VARCHAR(10) NOT NULL COMMENT 'Plain text OTP for development' 
            AFTER `email`");
        echo "✓ otp_code column added\n\n";
    } else {
        echo "✓ otp_code column already exists\n\n";
    }
    

    if (!in_array('expires_at', $existing)) {
        echo "Adding expires_at column...\n";
        $db->exec("ALTER TABLE `{$table}` 
            ADD COLUMN `expires_at` DATETIME NOT NULL DEFAULT DATE_ADD(NOW(), INTERVAL 10 MINUTE) 
            COMMENT 'OTP valid until this time (10 minutes)' 
            AFTER `created_at`");
        
        $db->exec("UPDATE `{$table}` 
            SET `expires_at` = DATE_ADD(`created_at`, INTERVAL 10 MINUTE)");
        
        $db->exec("ALTER TABLE `{$table}` ADD INDEX `idx_expires_at` (`expires_at`)");
        echo "✓ expires_at column added\n\n";
    } else {
        echo "✓ expires_at column already exists\n\n";
    }
    

    if (!in_array('delete_at', $existing)) {
        echo "Adding delete_at column...\n";
        $db->exec("ALTER TABLE `{$table}` 
            ADD COLUMN `delete_at` DATE NOT NULL DEFAULT (CURDATE() + INTERVAL 2 DAY) 
            COMMENT 'Physical deletion date (next day at 12 AM)' 
            AFTER `expires_at`");
        
        $db->exec("UPDATE `{$table}` 
            SET `delete_at` = DATE_ADD(DATE(`created_at`), INTERVAL 2 DAY)");
        
        $db->exec("ALTER TABLE `{$table}` ADD INDEX `idx_delete_at` (`delete_at`)");
        echo "✓ delete_at column added\n\n";
    } else {
        echo "✓ delete_at column already exists\n\n";
    }
    

    $stmt = $db->prepare("DESCRIBE `{$table}`");
    $stmt->execute();
    $structure = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Final table structure:\n";
    echo "╔═══════════════════╦═══════════════════╦══════╦═════╦═════════╦════════════════╗\n";
    echo "║ Field             ║ Type              ║ Null ║ Key ║ Default ║ Extra          ║\n";
    echo "╠═══════════════════╬═══════════════════╬══════╬═════╬═════════╬════════════════╣\n";
    foreach ($structure as $col) {
        echo sprintf(
            "║ %-17s ║ %-17s ║ %-4s ║ %-3s ║ %-7s ║ %-14s ║\n",
            $col['Field'],
            $col['Type'],
            $col['Null'],
            $col['Key'],
            $col['Default'] ?? 'NULL',
            $col['Extra']
        );
    }
    echo "╚═══════════════════╩═══════════════════╩══════╩═════╩═════════╩════════════════╝\n\n";
    

    echo "Current OTPs in database:\n";
    $stmt = $db->query("SELECT email, otp_code, type, created_at, expires_at, delete_at FROM `{$table}` ORDER BY created_at DESC LIMIT 10");
    $otps = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($otps) > 0) {
        echo "╔════════════════════════════╦══════════╦══════════════╦═════════════════════╦═════════════════════╦════════════╗\n";
        echo "║ Email                      ║ OTP Code ║ Type         ║ Created             ║ Expires             ║ Delete On  ║\n";
        echo "╠════════════════════════════╬══════════╬══════════════╬═════════════════════╬═════════════════════╬════════════╣\n";
        foreach ($otps as $otp) {
            echo sprintf(
                "║ %-26s ║ %-8s ║ %-12s ║ %-19s ║ %-19s ║ %-10s ║\n",
                substr($otp['email'], 0, 26),
                $otp['otp_code'],
                $otp['type'],
                $otp['created_at'],
                $otp['expires_at'],
                $otp['delete_at']
            );
        }
        echo "╚════════════════════════════╩══════════╩══════════════╩═════════════════════╩═════════════════════╩════════════╝\n\n";
    } else {
        echo "No OTPs currently in database.\n\n";
    }
    
    echo "\n✅ Migration completed successfully!\n";
    echo "\n⚠️  NOTE: OTPs are now stored in PLAIN TEXT for development/debugging.\n";
    echo "    This is NOT recommended for production environments.\n";
    echo "</pre>";
    
} catch (Exception $e) {
    echo "<pre>";
    echo "❌ Migration failed: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString();
    echo "</pre>";
}
?>