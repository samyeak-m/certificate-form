<?php
if (php_sapi_name() !== 'cli') {
    if (!isset($_GET['secret']) || $_GET['secret'] !== 'expiry_check_2024') {
        die('Access denied. Use: ?secret=expiry_check_2024');
    }
}

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../logs/expiry_notifications.log');

require_once __DIR__ . '/../model/database.php';
require_once __DIR__ . '/../model/oldCertificateModel.php';
require_once __DIR__ . '/../model/individualModel.php';
require_once __DIR__ . '/../model/institutionalModel.php';

class CertificateExpiryNotifier {
    private $db;
    private $oldCertModel;
    private $individualModel;
    private $institutionalModel;
    private $mailConfig;
    
    public function __construct() {
        $this->db = (new Database())->getConnection();
        $this->oldCertModel = new OldCertificateModel($this->db);
        $this->individualModel = new IndividualModel($this->db);
        $this->institutionalModel = new InstitutionalModel($this->db);
        $this->mailConfig = require __DIR__ . '/../config/mail.php';
        $this->ensureNotificationTable();
    }
    
    private function ensureNotificationTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `certificate_expiry_notifications` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `certificate_type` VARCHAR(50) NOT NULL,
            `certificate_id` INT NOT NULL,
            `notification_type` VARCHAR(20) NOT NULL,
            `email` VARCHAR(255) NOT NULL,
            `sent_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `unique_notification` (`certificate_type`, `certificate_id`, `notification_type`),
            INDEX `idx_sent_at` (`sent_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci";
        $this->db->exec($sql);
    }
    
    public function resetNotifications($certType = null) {
        if ($certType) {
            $stmt = $this->db->prepare("DELETE FROM certificate_expiry_notifications WHERE certificate_type = :type");
            $stmt->execute([':type' => $certType]);
        } else {
            $this->db->query("DELETE FROM certificate_expiry_notifications");
        }
        $this->log("🔄 Reset notifications" . ($certType ? " for {$certType}" : " (all)"));
    }
    
    public function showNotificationStatus() {
        $stmt = $this->db->query("SELECT * FROM certificate_expiry_notifications ORDER BY sent_at DESC");
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $this->log("=== Sent Notifications ===");
        if (empty($notifications)) {
            $this->log("No notifications sent yet.");
        } else {
            foreach ($notifications as $n) {
                $this->log("• {$n['certificate_type']} #{$n['certificate_id']}: {$n['notification_type']} → {$n['email']} ({$n['sent_at']})");
            }
        }
    }
    
    private function hasNotificationBeenSent($certType, $certId, $notificationType) {
        $stmt = $this->db->prepare("
            SELECT id FROM certificate_expiry_notifications 
            WHERE certificate_type = :cert_type AND certificate_id = :cert_id AND notification_type = :notif_type
            LIMIT 1
        ");
        $stmt->execute([':cert_type' => $certType, ':cert_id' => $certId, ':notif_type' => $notificationType]);
        return $stmt->fetch() !== false;
    }
    
    private function markNotificationSent($certType, $certId, $notificationType, $email) {
        $stmt = $this->db->prepare("
            INSERT IGNORE INTO certificate_expiry_notifications 
            (certificate_type, certificate_id, notification_type, email) 
            VALUES (:cert_type, :cert_id, :notif_type, :email)
        ");
        $stmt->execute([':cert_type' => $certType, ':cert_id' => $certId, ':notif_type' => $notificationType, ':email' => $email]);
    }
    
    private function calculateExpiryDate($createdAt, $validity) {
        if (empty($createdAt) || empty($validity)) return null;
        
        $created = new DateTime($createdAt);
        $years = (strtoupper($validity) === 'YEAR2') ? 2 : 1;
        $created->add(new DateInterval("P{$years}Y"));
        return $created->format('Y-m-d');
    }
    
    private function getDaysUntilExpiry($expiryDate) {
        $expiry = new DateTime($expiryDate);
        $today = new DateTime('today');
        $diff = $today->diff($expiry);
        return $expiry < $today ? -$diff->days : $diff->days;
    }
    
    public function run() {
        $this->log("=== Certificate Expiry Notification Job Started ===");
        $this->log("Current date: " . date('Y-m-d H:i:s'));
        
        $results = [
            'old_certificates' => $this->processOldCertificates(),
            'individual' => $this->processIndividualCertificates(),
            'institutional' => $this->processInstitutionalCertificates()
        ];
        
        $this->log("=== Job Completed ===");
        return $results;
    }
    
    private function processOldCertificates() {
        $results = ['30_days' => 0, '7_days' => 0, 'expired' => 0, 'errors' => 0, 'skipped' => 0];
        
        $certificates = $this->oldCertModel->getAll();
        $this->log("Processing " . count($certificates) . " old certificates");
        
        foreach ($certificates as $cert) {
            if (empty($cert['expiry_date']) || empty($cert['email'])) {
                $this->log("  ⏭️ Old cert ID {$cert['id']}: Skipped (missing email or expiry_date)");
                $results['skipped']++;
                continue;
            }
            
            $daysUntilExpiry = $this->getDaysUntilExpiry($cert['expiry_date']);
            $this->log("Old cert ID {$cert['id']}: expiry={$cert['expiry_date']}, days_left={$daysUntilExpiry}, email={$cert['email']}");
            
            $certData = [
                'id' => $cert['id'],
                'email' => $cert['email'],
                'name' => $cert['email'],
                'certificate_class' => $cert['certificate_class'] ?? 'N/A',
                'expiry_date' => $cert['expiry_date'],
                'certificate_type' => $cert['certificate_type'] ?? 'N/A'
            ];
            
            $result = $this->sendNotificationIfNeeded('old_certificate', $cert['id'], $cert['email'], $certData, $daysUntilExpiry);
            $results[$result['type']] += $result['count'];
            if ($result['error']) $results['errors']++;
        }
        
        return $results;
    }
    
    private function processIndividualCertificates() {
        $results = ['30_days' => 0, '7_days' => 0, 'expired' => 0, 'errors' => 0, 'skipped' => 0];
        
        $certificates = $this->individualModel->getAll();
        $this->log("Processing " . count($certificates) . " individual certificates");
        
        foreach ($certificates as $cert) {
            if (empty($cert['email'])) {
                $results['skipped']++;
                continue;
            }
            
            if (($cert['certificate_status'] ?? '') !== 'complete') {
                $results['skipped']++;
                continue;
            }
            
            $expiryDate = $this->calculateExpiryDate($cert['created_at'], $cert['certificate_validity'] ?? null);
            if (empty($expiryDate)) {
                $results['skipped']++;
                continue;
            }
            
            $daysUntilExpiry = $this->getDaysUntilExpiry($expiryDate);
            $name = trim(($cert['first_name'] ?? '') . ' ' . ($cert['middle_name'] ?? '') . ' ' . ($cert['last_name'] ?? ''));
            
            $this->log("Individual cert ID {$cert['id']}: name={$name}, expiry={$expiryDate}, days_left={$daysUntilExpiry}");
            
            $certData = [
                'id' => $cert['id'],
                'email' => $cert['email'],
                'name' => $name ?: $cert['email'],
                'certificate_class' => $cert['certificate_class'] ?? 'N/A',
                'expiry_date' => $expiryDate,
                'validity' => $cert['certificate_validity'] ?? 'N/A'
            ];
            
            $result = $this->sendNotificationIfNeeded('individual', $cert['id'], $cert['email'], $certData, $daysUntilExpiry);
            $results[$result['type']] += $result['count'];
            if ($result['error']) $results['errors']++;
        }
        
        return $results;
    }
    
    private function processInstitutionalCertificates() {
        $results = ['30_days' => 0, '7_days' => 0, 'expired' => 0, 'errors' => 0, 'skipped' => 0];
        
        $certificates = $this->institutionalModel->getAll();
        $this->log("Processing " . count($certificates) . " institutional certificates");
        
        foreach ($certificates as $cert) {
            if (empty($cert['email'])) {
                $results['skipped']++;
                continue;
            }
            
            if (($cert['certificate_status'] ?? '') !== 'complete') {
                $results['skipped']++;
                continue;
            }
            
            $expiryDate = $this->calculateExpiryDate($cert['created_at'], $cert['validity'] ?? null);
            if (empty($expiryDate)) {
                $results['skipped']++;
                continue;
            }
            
            $daysUntilExpiry = $this->getDaysUntilExpiry($expiryDate);
            $name = $cert['organization'] ?? $cert['email'];
            
            $this->log("Institutional cert ID {$cert['id']}: org={$name}, expiry={$expiryDate}, days_left={$daysUntilExpiry}");
            
            $certData = [
                'id' => $cert['id'],
                'email' => $cert['email'],
                'name' => $name,
                'certificate_class' => $cert['certificate_class'] ?? 'N/A',
                'expiry_date' => $expiryDate,
                'validity' => $cert['validity'] ?? 'N/A'
            ];
            
            $result = $this->sendNotificationIfNeeded('institutional', $cert['id'], $cert['email'], $certData, $daysUntilExpiry);
            $results[$result['type']] += $result['count'];
            if ($result['error']) $results['errors']++;
        }
        
        return $results;
    }
    
    private function sendNotificationIfNeeded($certType, $certId, $email, $certData, $daysUntilExpiry) {
        $result = ['type' => 'skipped', 'count' => 0, 'error' => false];
        

        if ($daysUntilExpiry <= 0) {
            $notifType = 'expired';
        } elseif ($daysUntilExpiry <= 7) {
            $notifType = '7_days';
        } elseif ($daysUntilExpiry <= 30) {
            $notifType = '30_days';
        } else {
return $result;
        }
        

        if ($this->hasNotificationBeenSent($certType, $certId, $notifType)) {
            $this->log("  ⏭️ Already sent: {$notifType} for {$certType} #{$certId}");
            return $result;
        }
        

        $success = ($notifType === 'expired') 
            ? $this->sendExpiredNotification($email, $certData, $certType)
            : $this->sendExpiryReminder($email, $certData, $certType, $daysUntilExpiry);
        
        if ($success) {
            $this->markNotificationSent($certType, $certId, $notifType, $email);
            $result['type'] = $notifType;
            $result['count'] = 1;
            $this->log("  ✅ Sent {$notifType} to {$email}");
        } else {
            $result['error'] = true;
            $this->log("  ❌ Failed to send {$notifType} to {$email}");
        }
        
        return $result;
    }
    
    private function sendExpiryReminder($to, $cert, $type, $daysRemaining) {
        $smtpConfig = $this->mailConfig['smtp'] ?? [];
        $from = $this->mailConfig['from'] ?? ['email' => 'noreply@ncc.gov.np', 'name' => 'NCC'];
        
        $urgencyColor = $daysRemaining <= 7 ? '#dc3545' : '#ffc107';
        $urgencyText = $daysRemaining <= 7 ? 'URGENT' : 'REMINDER';
        
        $subject = "[{$urgencyText}] Your NCC Certificate Expires in {$daysRemaining} Days";
        $body = $this->buildReminderEmailBody($cert, $type, $daysRemaining, $urgencyColor, $urgencyText);
        
        return $this->sendSMTP($to, $subject, $body, $smtpConfig, $from);
    }
    
    private function sendExpiredNotification($to, $cert, $type) {
        $smtpConfig = $this->mailConfig['smtp'] ?? [];
        $from = $this->mailConfig['from'] ?? ['email' => 'noreply@ncc.gov.np', 'name' => 'NCC'];
        
        $subject = "⛔ Your NCC Certificate Has Expired";
        $body = $this->buildExpiredEmailBody($cert, $type);
        
        return $this->sendSMTP($to, $subject, $body, $smtpConfig, $from);
    }
    
    private function buildReminderEmailBody($cert, $type, $daysRemaining, $urgencyColor, $urgencyText) {
        $name = $cert['name'] ?? 'Valued Customer';
        $expiryDate = $cert['expiry_date'] ?? 'N/A';
        $certClass = $cert['certificate_class'] ?? 'N/A';
        
        return "
<!DOCTYPE html>
<html><head><style>
body{font-family:Arial,sans-serif;line-height:1.6;color:#333}
.container{max-width:600px;margin:0 auto;padding:20px}
.header{background:linear-gradient(135deg,{$urgencyColor} 0%,#333 100%);color:white;padding:20px;text-align:center;border-radius:10px 10px 0 0}
.content{background:#f9f9f9;padding:30px;border:1px solid #ddd}
.footer{background:#333;color:white;padding:15px;text-align:center;border-radius:0 0 10px 10px;font-size:12px}
.countdown{font-size:48px;font-weight:bold;color:{$urgencyColor};text-align:center;margin:20px 0}
.highlight{background:#fff3cd;padding:15px;border-left:4px solid {$urgencyColor};margin:20px 0}
</style></head><body>
<div class='container'>
<div class='header'><h1>⚠️ Certificate Expiry {$urgencyText}</h1></div>
<div class='content'>
<p>Dear <strong>{$name}</strong>,</p>
<div class='countdown'>{$daysRemaining} Days Left</div>
<p>Your NCC Digital Certificate is expiring soon.</p>
<div class='highlight'>
<strong>Certificate Details:</strong><br>
Type: " . ucfirst($type) . "<br>
Class: Class {$certClass}<br>
Expiry Date: <strong>{$expiryDate}</strong>
</div>
<p><strong>Please renew before the expiry date.</strong></p>
</div>
<div class='footer'>National Cryptographic Center (NCC)</div>
</div>
</body></html>";
    }
    
    private function buildExpiredEmailBody($cert, $type) {
        $name = $cert['name'] ?? 'Valued Customer';
        $expiryDate = $cert['expiry_date'] ?? 'N/A';
        $certClass = $cert['certificate_class'] ?? 'N/A';
        
        return "
<!DOCTYPE html>
<html><head><style>
body{font-family:Arial,sans-serif;line-height:1.6;color:#333}
.container{max-width:600px;margin:0 auto;padding:20px}
.header{background:linear-gradient(135deg,#dc3545 0%,#333 100%);color:white;padding:20px;text-align:center;border-radius:10px 10px 0 0}
.content{background:#f9f9f9;padding:30px;border:1px solid #ddd}
.footer{background:#333;color:white;padding:15px;text-align:center;border-radius:0 0 10px 10px;font-size:12px}
.expired-badge{background:#dc3545;color:white;padding:10px 20px;border-radius:5px;font-size:24px;font-weight:bold;display:inline-block}
.highlight{background:#f8d7da;padding:15px;border-left:4px solid #dc3545;margin:20px 0}
</style></head><body>
<div class='container'>
<div class='header'><h1>⛔ Certificate Expired</h1></div>
<div class='content'>
<p>Dear <strong>{$name}</strong>,</p>
<p style='text-align:center'><span class='expired-badge'>EXPIRED</span></p>
<p>Your NCC Digital Certificate has <strong>expired</strong>.</p>
<div class='highlight'>
<strong>Certificate Details:</strong><br>
Type: " . ucfirst($type) . "<br>
Class: Class {$certClass}<br>
Expired On: <strong>{$expiryDate}</strong>
</div>
<p><strong>Please apply for a new certificate to continue using NCC services.</strong></p>
</div>
<div class='footer'>National Cryptographic Center (NCC)</div>
</div>
</body></html>";
    }
    
    private function sendSMTP($to, $subject, $body, $smtpConfig, $from) {
        $host = $smtpConfig['host'] ?? '';
        $port = $smtpConfig['port'] ?? 587;
        $username = $smtpConfig['username'] ?? '';
        $password = $smtpConfig['password'] ?? '';
        $encryption = $smtpConfig['encryption'] ?? 'tls';
        
        if (empty($host) || empty($username)) {
            $this->log("  ❌ SMTP not configured");
            return false;
        }
        
        try {
            $context = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]]);
            $prefix = ($encryption === 'ssl') ? 'ssl://' : '';
            $socket = @stream_socket_client("{$prefix}{$host}:{$port}", $errno, $errstr, 30, STREAM_CLIENT_CONNECT, $context);
            
            if (!$socket) {
                $this->log("  ❌ SMTP connection failed: {$errstr}");
                return false;
            }
            
            stream_set_timeout($socket, 30);
            fgets($socket, 515);
            
            fputs($socket, "EHLO localhost\r\n"); fgets($socket, 515);
            
            if ($encryption === 'tls') {
                fputs($socket, "STARTTLS\r\n"); fgets($socket, 515);
                stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                fputs($socket, "EHLO localhost\r\n"); fgets($socket, 515);
            }
            
            fputs($socket, "AUTH LOGIN\r\n"); fgets($socket, 515);
            fputs($socket, base64_encode($username) . "\r\n"); fgets($socket, 515);
            fputs($socket, base64_encode($password) . "\r\n"); fgets($socket, 515);
            
            fputs($socket, "MAIL FROM:<{$from['email']}>\r\n"); fgets($socket, 515);
            fputs($socket, "RCPT TO:<{$to}>\r\n"); fgets($socket, 515);
            fputs($socket, "DATA\r\n"); fgets($socket, 515);
            
            $headers = "From: {$from['name']} <{$from['email']}>\r\n";
            $headers .= "To: {$to}\r\n";
            $headers .= "Subject: {$subject}\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "Date: " . date('r') . "\r\n\r\n";
            
            fputs($socket, $headers . $body . "\r\n.\r\n");
            $response = fgets($socket, 515);
            
            fputs($socket, "QUIT\r\n");
            fclose($socket);
            
            return strpos($response, '250') !== false;
            
        } catch (Exception $e) {
            $this->log("  ❌ SMTP error: " . $e->getMessage());
            return false;
        }
    }
    
    private function log($message) {
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] {$message}";
        error_log($logMessage);
        echo (php_sapi_name() !== 'cli') ? $logMessage . "<br>\n" : $logMessage . "\n";
    }
}


echo "<pre>";
echo "=== NCC Certificate Expiry Notification System ===\n\n";

$notifier = new CertificateExpiryNotifier();

if (isset($_GET['reset'])) {
    $notifier->resetNotifications($_GET['type'] ?? null);
    echo "\n";
}

if (isset($_GET['status'])) {
    $notifier->showNotificationStatus();
    echo "\n";
}

$results = $notifier->run();

echo "\n=== Summary ===\n";
echo "Old Certificates: 30-day={$results['old_certificates']['30_days']}, 7-day={$results['old_certificates']['7_days']}, Expired={$results['old_certificates']['expired']}, Errors={$results['old_certificates']['errors']}, Skipped={$results['old_certificates']['skipped']}\n";
echo "Individual: 30-day={$results['individual']['30_days']}, 7-day={$results['individual']['7_days']}, Expired={$results['individual']['expired']}, Errors={$results['individual']['errors']}, Skipped={$results['individual']['skipped']}\n";
echo "Institutional: 30-day={$results['institutional']['30_days']}, 7-day={$results['institutional']['7_days']}, Expired={$results['institutional']['expired']}, Errors={$results['institutional']['errors']}, Skipped={$results['institutional']['skipped']}\n";

echo "\n=== Commands ===\n";
echo "View sent: ?status=1\n";
echo "Reset all: ?reset=1\n";
echo "Reset old_certificate: ?reset=1&type=old_certificate\n";
echo "</pre>";
?>