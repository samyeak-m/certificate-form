<?php


if (php_sapi_name() !== 'cli') {

    if (!isset($_GET['secret']) || $_GET['secret'] !== 'cleanup_now_2024') {
        die('This script must be run from command line or with correct secret parameter.');
    }
}


error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/cleanup-error.log');


require_once __DIR__ . '/../model/database.php';
require_once __DIR__ . '/../model/otpModel.php';


function logMessage($message) {
    $timestamp = date('Y-m-d H:i:s');
    $logFile = __DIR__ . '/cleanup.log';
    $logMessage = "[$timestamp] $message" . PHP_EOL;
    file_put_contents($logFile, $logMessage, FILE_APPEND);
    echo $logMessage;
}

try {
    logMessage("=== OTP Cleanup Job Started ===");
    

    $database = new Database();
    $otpModel = new OtpModel($database->getConnection());
    

    $statsBefore = $otpModel->getStats();
    logMessage("Before cleanup - Total: {$statsBefore['total']}, Active: {$statsBefore['active']}, Expired: {$statsBefore['expired']}");
    

    $deletedCount = $otpModel->cleanupOldOtps();
    

    $statsAfter = $otpModel->getStats();
    logMessage("After cleanup - Total: {$statsAfter['total']}, Active: {$statsAfter['active']}, Expired: {$statsAfter['expired']}");
    logMessage("Deleted $deletedCount OTP record(s)");
    
    logMessage("=== OTP Cleanup Job Completed Successfully ===");
    
exit(0);
    
} catch (Exception $e) {
    logMessage("ERROR: " . $e->getMessage());
    logMessage("Stack trace: " . $e->getTraceAsString());
    logMessage("=== OTP Cleanup Job Failed ===");
exit(1);
}
?>