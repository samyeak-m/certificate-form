<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
$action = $_POST['action'] ?? null;

if ($action === 'uploadMedia') {
    $targetSubDir = $_POST['targetSubDir'] ?? 'misc';
    $isPremium = (strtolower($_POST['isPremium'] ?? 'no') === 'yes');

    if (empty($_FILES['file'])) {
        echo json_encode(['status' => 'error', 'message' => 'No file uploaded.']);
        exit;
    }

    $fileInput = $_FILES['file'];
    if (!is_array($fileInput['name'])) {
        $fileInput = [
            'name' => [$fileInput['name']],
            'type' => [$fileInput['type']],
            'tmp_name' => [$fileInput['tmp_name']],
            'error' => [$fileInput['error']],
            'size' => [$fileInput['size']],
        ];
    }

    $result = Util::uploadMediaFromUpload($fileInput, $targetSubDir, $isPremium);

    if ($result['status'] === 'success') {
        echo json_encode([
            'status' => 'success',
            'message' => 'Upload successful.',
            'path' => $result['path']
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => $result['message']]);
    }
    exit;
}

class UtilController
{
    public function notfound()
    {
        http_response_code(404);
        echo '<!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>404 - Page Not Found</title>
            <style>
                body { 
                    font-family: Arial, sans-serif; 
                    text-align: center; 
                    padding: 50px;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: white;
                    min-height: 100vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    margin: 0;
                }
                .container {
                    background: rgba(255, 255, 255, 0.1);
                    backdrop-filter: blur(10px);
                    padding: 40px;
                    border-radius: 15px;
                    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
                }
                h1 { font-size: 72px; margin: 0; }
                p { font-size: 24px; margin: 20px 0; }
                a { 
                    color: white; 
                    text-decoration: none; 
                    padding: 12px 24px; 
                    background: rgba(255, 255, 255, 0.2);
                    border-radius: 8px;
                    display: inline-block;
                    margin-top: 20px;
                    transition: all 0.3s;
                }
                a:hover {
                    background: rgba(255, 255, 255, 0.3);
                    transform: translateY(-2px);
                }
            </style>
        </head>
        <body>
            <div class="container">
                <h1>404</h1>
                <p>Page Not Found</p>
                <a href="/">← Return Home</a>
            </div>
        </body>
        </html>';
    }

    public function internalServerError($error)
    {
        http_response_code(500);
        echo '<!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>500 - Internal Server Error</title>
            <style>
                body { 
                    font-family: Arial, sans-serif; 
                    text-align: center; 
                    padding: 50px;
                    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
                    color: white;
                    min-height: 100vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    margin: 0;
                }
                .container {
                    background: rgba(255, 255, 255, 0.1);
                    backdrop-filter: blur(10px);
                    padding: 40px;
                    border-radius: 15px;
                    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
                    max-width: 600px;
                }
                h1 { font-size: 72px; margin: 0; }
                p { font-size: 20px; margin: 20px 0; }
                .error-details {
                    background: rgba(0, 0, 0, 0.3);
                    padding: 15px;
                    border-radius: 8px;
                    margin: 20px 0;
                    text-align: left;
                    font-family: monospace;
                    font-size: 14px;
                    word-wrap: break-word;
                }
                a { 
                    color: white; 
                    text-decoration: none; 
                    padding: 12px 24px; 
                    background: rgba(255, 255, 255, 0.2);
                    border-radius: 8px;
                    display: inline-block;
                    margin-top: 20px;
                    transition: all 0.3s;
                }
                a:hover {
                    background: rgba(255, 255, 255, 0.3);
                    transform: translateY(-2px);
                }
            </style>
        </head>
        <body>
            <div class="container">
                <h1>500</h1>
                <p>Internal Server Error</p>
                <div class="error-details">' . htmlspecialchars($error) . '</div>
                <a href="/">← Return Home</a>
            </div>
        </body>
        </html>';
    }
}

class Util{
    private static $encryptionKey = 'Z4o8v94h+qMZ7ct2iX3Rc+ENvTg1wPDb+qNUZde8j7c=';

    public static function encrypt($data)
    {
        $iv = substr(self::$encryptionKey, 0, 16);
        $encrypted = openssl_encrypt(
            $data,
            'aes-256-cbc',
            self::$encryptionKey,
            0,
            $iv
        );

        if ($encrypted === false) {
            throw new Exception("Failed to encrypt data.");
        }

        return base64_encode($encrypted);
    }

    public static function decrypt($encryptedData)
    {
        $iv = substr(self::$encryptionKey, 0, 16);
        $decrypted = openssl_decrypt(
            base64_decode($encryptedData),
            'aes-256-cbc',
            self::$encryptionKey,
            0,
            $iv
        );

        if ($decrypted === false) {
            throw new Exception("Failed to decrypt data.");
        }

        return $decrypted;
    }
    
    private static function ensureWritableDir(string $dir): bool {
        if (is_dir($dir)) { 
            if (!is_writable($dir)) @chmod($dir, 0775); 
            return true; 
        }
        $old = umask(0);
        $ok = @mkdir($dir, 0775, true);
        umask($old);
        return $ok || is_dir($dir);
    }
    
    public static function uploadMediaFromUpload(array $files, string $targetSubDir, bool $isPremium = false)
    {
        $baseDir = rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/static/img/';
        $targetDir = $baseDir . trim($targetSubDir, '/') . '/';
        
        if (!self::ensureWritableDir($targetDir)) {
            return ['status' => 'error', 'message' => "Failed to create directory: $targetDir"];
        }
        
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'mp4', 'avi', 'mov'];
        $paths = [];
        $MAX_SIZE = 10 * 1024 * 1024;

        foreach ($files['name'] as $i => $name) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                return ['status' => 'error', 'message' => 'Upload error code: ' . $files['error'][$i]];
            }

            if ($files['size'][$i] > $MAX_SIZE) {
                return ['status' => 'error', 'message' => "File \"{$name}\" exceeds 10MB size limit."];
            }

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $baseName = pathinfo($name, PATHINFO_FILENAME);
            $timeStamp = date('Ymd_His');
            $cleanName = preg_replace('/[^a-zA-Z0-9_-]/', '', $baseName);
            $newName = "{$cleanName}_{$timeStamp}" . ($isPremium ? "_0" : "") . ".{$ext}";

            if (!in_array($ext, $allowed)) {
                return ['status' => 'error', 'message' => "Invalid type: $ext. Allowed: " . implode(', ', $allowed)];
            }

            $dest = $targetDir . $newName;
            if (!move_uploaded_file($files['tmp_name'][$i], $dest)) {
                return ['status' => 'error', 'message' => "Failed moving file: $name"];
            }

            $paths[] = "/static/img/" . trim($targetSubDir, '/') . "/{$newName}";
        }

        if ($isPremium) {
            return ['status' => 'success', 'path' => $paths];
        } else {
            return ['status' => 'success', 'path' => $paths[0]];
        }
    }
}
?>