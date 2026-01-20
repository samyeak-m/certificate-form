<?php
require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/../model/database.php';

class CertificateNotificationService {

    private $db;
    private $mailConfig;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->mailConfig = require __DIR__ . '/../config/mail.php';
    }

    public function sendPaymentCompleteNotification(array $certificate, string $type = 'individual'): bool {
        $toEmail = $this->getRecipientEmail($certificate, $type);
        if (!$toEmail) return false;

        $label = ($type === 'institutional') ? 'Institutional' : 'Individual';
        $subject = "Payment Confirmed - {$label} Digital Signature Application";

        $name = $this->getApplicantName($certificate, $type);
        $certificateClass = $certificate['certificate_class'] ?? 'N/A';

        $html = "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='background: linear-gradient(135deg, #28a745 0%, #20c997 100%); padding: 30px; border-radius: 10px; color: white; text-align: center;'>
                <h2 style='margin: 0;'>💰 Payment Confirmed</h2>
                <p style='margin: 10px 0 0 0; opacity: 0.9;'>{$label} Certificate Application</p>
            </div>
            <div style='padding: 30px; background: #f8f9fa; margin-top: 20px; border-radius: 10px;'>
                <p style='font-size: 16px; color: #333;'>Dear {$name},</p>
                <p style='font-size: 15px; color: #333;'>Your payment has been <strong>successfully processed</strong>.</p>
                <ul style='font-size: 14px; color: #555; line-height: 1.6;'>
                    <li><strong>Certificate Class:</strong> {$certificateClass}</li>
                    <li><strong>Application Type:</strong> {$label}</li>
                    <li><strong>Payment Status:</strong> PAID</li>
                </ul>
                <p style='font-size: 14px; color: #555; margin-top: 15px;'>Your application is now being processed. You will receive updates on your certificate status.</p>
                <p style='color: #999; font-size: 12px; margin-top: 20px;'>This is an automated message. Please do not reply directly to this email.</p>
            </div>
        </body>
        </html>";

        return $this->sendEmail($toEmail, $subject, $html);
    }

    public function sendCertificateStatusChangeNotification(array $certificate, string $oldStatus, string $newStatus, string $type = 'individual'): bool {
        $toEmail = $this->getRecipientEmail($certificate, $type);
        if (!$toEmail) return false;

        $label = ($type === 'institutional') ? 'Institutional' : 'Individual';
        $subject = "Certificate Status Updated - {$label} NCC Application";

        $name = $this->getApplicantName($certificate, $type);
        $certificateClass = $certificate['certificate_class'] ?? 'N/A';

        $html = "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='background: linear-gradient(135deg, #007bff 0%, #6610f2 100%); padding: 30px; border-radius: 10px; color: white; text-align: center;'>
                <h2 style='margin: 0;'>📋 Status Update</h2>
                <p style='margin: 10px 0 0 0; opacity: 0.9;'>{$label} Certificate Application</p>
            </div>
            <div style='padding: 30px; background: #f8f9fa; margin-top: 20px; border-radius: 10px;'>
                <p style='font-size: 16px; color: #333;'>Dear {$name},</p>
                <p style='font-size: 15px; color: #333;'>Your certificate application status has been updated.</p>
                <ul style='font-size: 14px; color: #555; line-height: 1.6;'>
                    <li><strong>Certificate Class:</strong> {$certificateClass}</li>
                    <li><strong>Previous Status:</strong> " . strtoupper($oldStatus) . "</li>
                    <li><strong>New Status:</strong> " . strtoupper($newStatus) . "</li>
                </ul>
                <p style='font-size: 14px; color: #555; margin-top: 15px;'>If you have any questions about this status change, please contact NCC support.</p>
                <p style='color: #999; font-size: 12px; margin-top: 20px;'>This is an automated message. Please do not reply directly to this email.</p>
            </div>
        </body>
        </html>";

        return $this->sendEmail($toEmail, $subject, $html);
    }

    public function processExpiryNotifications(): void {
        $this->processTableExpiryNotifications('individual_applications');
        $this->processTableExpiryNotifications('institutional_applications');
        $this->processTableExpiryNotifications('old_certificates');
    }

    public function processExpiredNotifications(): void {
        $this->processTableExpiredNotifications('individual_applications');
        $this->processTableExpiredNotifications('institutional_applications');
        $this->processTableExpiredNotifications('old_certificates');
    }

    private function processTableExpiryNotifications(string $table): void {
        $type = $this->getTypeFromTable($table);


        $sql30 = "SELECT * FROM `{$table}` WHERE expiry_date IS NOT NULL AND expiry_date > CURDATE() AND DATEDIFF(expiry_date, CURDATE()) = 30";
        $stmt30 = $this->db->prepare($sql30);
        $stmt30->execute();
        $certificates30 = $stmt30->fetchAll(PDO::FETCH_ASSOC);

        foreach ($certificates30 as $cert) {
            $this->sendExpiryReminderNotification($cert, 30, $type);
        }


        $sql7 = "SELECT * FROM `{$table}` WHERE expiry_date IS NOT NULL AND expiry_date > CURDATE() AND DATEDIFF(expiry_date, CURDATE()) = 7";
        $stmt7 = $this->db->prepare($sql7);
        $stmt7->execute();
        $certificates7 = $stmt7->fetchAll(PDO::FETCH_ASSOC);

        foreach ($certificates7 as $cert) {
            $this->sendExpiryReminderNotification($cert, 7, $type);
        }
    }

    private function processTableExpiredNotifications(string $table): void {
        $type = $this->getTypeFromTable($table);


        $sql = "SELECT * FROM `{$table}` WHERE expiry_date IS NOT NULL AND expiry_date < CURDATE() AND DATEDIFF(CURDATE(), expiry_date) <= 30 AND MOD(DATEDIFF(CURDATE(), expiry_date), 7) = 0";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($certificates as $cert) {
            $this->sendExpiredNotification($cert, $type);
        }
    }

    private function sendExpiryReminderNotification(array $certificate, int $daysLeft, string $type): bool {
        $toEmail = $this->getRecipientEmail($certificate, $type);
        if (!$toEmail) return false;

        $label = ($type === 'institutional') ? 'Institutional' : 'Individual';
        $subject = "Certificate Expiring Soon - {$daysLeft} Days Left";

        $name = $this->getApplicantName($certificate, $type);
        $certificateClass = $certificate['certificate_class'] ?? 'N/A';
        $expiryDate = date('F j, Y', strtotime($certificate['expiry_date']));

        $urgencyColor = $daysLeft <= 7 ? '#dc3545' : '#ffc107';
        $urgencyLabel = $daysLeft <= 7 ? 'URGENT' : 'REMINDER';

        $html = "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='background: linear-gradient(135deg, {$urgencyColor} 0%, #fd7e14 100%); padding: 30px; border-radius: 10px; color: white; text-align: center;'>
                <h2 style='margin: 0;'>⏰ {$urgencyLabel}</h2>
                <p style='margin: 10px 0 0 0; opacity: 0.9;'>Certificate Expires in {$daysLeft} Days</p>
            </div>
            <div style='padding: 30px; background: #f8f9fa; margin-top: 20px; border-radius: 10px;'>
                <p style='font-size: 16px; color: #333;'>Dear {$name},</p>
                <p style='font-size: 15px; color: #333;'>Your {$label} Digital Signature is expiring soon.</p>
                <ul style='font-size: 14px; color: #555; line-height: 1.6;'>
                    <li><strong>Certificate Class:</strong> {$certificateClass}</li>
                    <li><strong>Expiry Date:</strong> {$expiryDate}</li>
                    <li><strong>Days Remaining:</strong> {$daysLeft}</li>
                </ul>
                <p style='font-size: 14px; color: #555; margin-top: 15px;'>Please renew your certificate before it expires to avoid any service interruptions.</p>
                <div style='text-align: center; margin: 20px 0;'>
                    <a href='#' style='background: {$urgencyColor}; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Renew Certificate</a>
                </div>
                <p style='color: #999; font-size: 12px; margin-top: 20px;'>This is an automated message. Please do not reply directly to this email.</p>
            </div>
        </body>
        </html>";

        return $this->sendEmail($toEmail, $subject, $html);
    }

    private function sendExpiredNotification(array $certificate, string $type): bool {
        $toEmail = $this->getRecipientEmail($certificate, $type);
        if (!$toEmail) return false;

        $label = ($type === 'institutional') ? 'Institutional' : 'Individual';
        $subject = "Certificate Expired - Immediate Action Required";

        $name = $this->getApplicantName($certificate, $type);
        $certificateClass = $certificate['certificate_class'] ?? 'N/A';
        $expiryDate = date('F j, Y', strtotime($certificate['expiry_date']));

        $html = "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); padding: 30px; border-radius: 10px; color: white; text-align: center;'>
                <h2 style='margin: 0;'>⚠️ EXPIRED</h2>
                <p style='margin: 10px 0 0 0; opacity: 0.9;'>Certificate Has Expired</p>
            </div>
            <div style='padding: 30px; background: #f8f9fa; margin-top: 20px; border-radius: 10px;'>
                <p style='font-size: 16px; color: #333;'>Dear {$name},</p>
                <p style='font-size: 15px; color: #333;'>Your {$label} Digital Signature has <strong>expired</strong>.</p>
                <ul style='font-size: 14px; color: #555; line-height: 1.6;'>
                    <li><strong>Certificate Class:</strong> {$certificateClass}</li>
                    <li><strong>Expiry Date:</strong> {$expiryDate}</li>
                    <li><strong>Status:</strong> EXPIRED</li>
                </ul>
                <p style='font-size: 14px; color: #555; margin-top: 15px;'>Your certificate is no longer valid. Please renew immediately to restore services.</p>
                <div style='text-align: center; margin: 20px 0;'>
                    <a href='#' style='background: #dc3545; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Renew Now</a>
                </div>
                <p style='color: #999; font-size: 12px; margin-top: 20px;'>This is an automated message. Please do not reply directly to this email.</p>
            </div>
        </body>
        </html>";

        return $this->sendEmail($toEmail, $subject, $html);
    }

    private function getRecipientEmail(array $certificate, string $type): ?string {
        if ($type === 'institutional') {
            return $certificate['applicant_email'] ?? $certificate['email'] ?? null;
        }
        return $certificate['email'] ?? null;
    }

    private function getApplicantName(array $certificate, string $type): string {
        if ($type === 'institutional') {
            return $certificate['applicant_name'] ?? $certificate['organization'] ?? 'Applicant';
        }
        return trim(($certificate['first_name'] ?? '') . ' ' . ($certificate['middle_name'] ?? '') . ' ' . ($certificate['last_name'] ?? '')) ?: 'Applicant';
    }

    private function getTypeFromTable(string $table): string {
        switch ($table) {
            case 'individual_applications':
                return 'individual';
            case 'institutional_applications':
                return 'institutional';
            case 'old_certificates':
                return 'old_certificate';
            default:
                return 'individual';
        }
    }

    private function sendEmail(string $to, string $subject, string $html): bool {
        $driver = $this->mailConfig['driver'] ?? 'log';


        if ($driver === 'log') {
            $logFile = __DIR__ . '/../../logs/mail.log';
            $logMsg = sprintf(
                "[%s] CERT-NOTIFICATION To: %s | Subject: %s\n",
                date('Y-m-d H:i:s'),
                $to,
                $subject
            );
            file_put_contents($logFile, $logMsg, FILE_APPEND);
            error_log("📧 [DEV MODE] Certificate notification email logged to {$logFile}");
            return true;
        }

        if ($driver === 'smtp') {
            return $this->sendSMTP($to, $subject, $html, $this->mailConfig['smtp'], $this->mailConfig['from']);
        }

        return false;
    }

    private function sendSMTP(string $to, string $subject, string $body, array $smtpConfig, array $from): bool {
        $host = $smtpConfig['host'];
        $port = $smtpConfig['port'];
        $user = $smtpConfig['username'];
        $pass = $smtpConfig['password'];
        $encryption = $smtpConfig['encryption'] ?? 'ssl';

        $errno = 0;
        $errstr = '';
        $timeout = 30;

        if ($encryption === 'ssl') {
            $socket = @fsockopen("ssl://{$host}", $port, $errno, $errstr, $timeout);
        } elseif ($encryption === 'tls') {
            $socket = @fsockopen($host, $port, $errno, $errstr, $timeout);
        } else {
            $socket = @fsockopen($host, $port, $errno, $errstr, $timeout);
        }

        if (!$socket) {
            error_log("❌ SMTP Connection failed: {$errstr} ({$errno})");
            return false;
        }

        stream_set_timeout($socket, $timeout);

        $response = fgets($socket, 515);
        if (substr($response, 0, 3) != '220') {
            fclose($socket);
            return false;
        }

        $this->smtpCommand($socket, "EHLO {$host}\r\n", '250');

        if ($encryption === 'tls') {
            $this->smtpCommand($socket, "STARTTLS\r\n", '220');
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($socket);
                return false;
            }
            $this->smtpCommand($socket, "EHLO {$host}\r\n", '250');
        }

        $this->smtpCommand($socket, "AUTH LOGIN\r\n", '334');
        $this->smtpCommand($socket, base64_encode($user) . "\r\n", '334');
        $this->smtpCommand($socket, base64_encode($pass) . "\r\n", '235');

        $this->smtpCommand($socket, "MAIL FROM: <{$from['email']}>\r\n", '250');
        $this->smtpCommand($socket, "RCPT TO: <{$to}>\r\n", '250');
        $this->smtpCommand($socket, "DATA\r\n", '354');

        $emailData = "From: {$from['name']} <{$from['email']}>\r\n";
        $emailData .= "To: <{$to}>\r\n";
        $emailData .= "Subject: {$subject}\r\n";
        $emailData .= "MIME-Version: 1.0\r\n";
        $emailData .= "Content-Type: text/html; charset=UTF-8\r\n";
        $emailData .= "\r\n";
        $emailData .= $body;
        $emailData .= "\r\n.\r\n";

        $this->smtpCommand($socket, $emailData, '250');

        fputs($socket, "QUIT\r\n");
        fclose($socket);

        error_log("✅ SMTP Email sent successfully to {$to}");
        return true;
    }

    private function smtpCommand($socket, string $command, string $expectedCode): bool {
        fputs($socket, $command);
        $response = '';
        while ($str = fgets($socket, 515)) {
            $response .= $str;
            if (substr($str, 3, 1) === ' ') break;
        }

        if (substr($response, 0, 3) != $expectedCode) {
            error_log("❌ SMTP Error: Expected {$expectedCode}, got: " . trim($response));
            return false;
        }

        return true;
    }
}
?>
