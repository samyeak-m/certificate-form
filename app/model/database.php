<?php
class Database {
    private $host = "localhost";
    private $username = "root";
    private $password = "";
    private $database = "ncc_form_db";
    private $connection;
    private static $instance = null;

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        $this->connect();
    }

    private function connect() {
        try {

            $dsn = $this->buildDSN();
            
            $this->connection = new PDO($dsn, $this->username, $this->password);
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $this->createDatabaseIfNotExists();


            $dsn = $this->buildDSN();
            $this->connection = new PDO($dsn, $this->username, $this->password);
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->connection->exec("SET NAMES utf8");


            require_once __DIR__ . '/userModel.php';
            if (class_exists('UserModel')) {
                new UserModel($this->connection);
            }

            require_once __DIR__ . '/individualModel.php';
            if (class_exists('IndividualModel')) {
                new IndividualModel($this->connection);
            }

            require_once __DIR__ . '/institutionalModel.php';
            if (class_exists('InstitutionalModel')) {
                new InstitutionalModel($this->connection);
            }

            require_once __DIR__ . '/otpModel.php';
            if (class_exists('OtpModel')) {
                new OtpModel($this->connection);
            }

            require_once __DIR__ . '/oldCertificateModel.php';
            if (class_exists('OldCertificateModel')) {
                new OldCertificateModel($this->connection);
            }

            require_once __DIR__ . '/adminModel.php';
            if (class_exists('AdminModel')) {
                new AdminModel($this->connection);
            }

            require_once __DIR__ . '/priceModel.php';
            if (class_exists('PriceModel')) {
                new PriceModel($this->connection);
            }

            require_once __DIR__ . '/settingsModel.php';
            if (class_exists('SettingsModel')) {
                new SettingsModel($this->connection);
            }


        } catch(PDOException $exception) {
            die("Connection error: " . $exception->getMessage());
        } catch(Throwable $e) {
            error_log('Bootstrap error: ' . $e->getMessage());
        }
    }

    private function buildDSN(): string {
        $os = strtoupper(substr(PHP_OS, 0, 3));
        

        if ($os !== 'WIN') {
            $socketPath = $this->detectUnixSocket();
            if ($socketPath) {
                return "mysql:unix_socket={$socketPath};dbname={$this->database}";
            }
        }
        

        return "mysql:host={$this->host};dbname={$this->database}";
    }

    private function detectUnixSocket(): ?string {
        $os = strtoupper(substr(PHP_OS, 0, 3));
        
        if ($os === 'WIN') {
return null;
        }


        $possiblePaths = [

            '/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock',
            '/opt/homebrew/var/mysql/mysql.sock',
            '/usr/local/var/mysql/mysql.sock',
            '/tmp/mysql.sock',
            

            '/opt/lampp/var/mysql/mysql.sock',
            '/var/run/mysqld/mysqld.sock',
            '/tmp/mysqld.sock',
            

            '/var/run/mysqld/mysqld.sock',
        ];

        foreach ($possiblePaths as $path) {
            if (file_exists($path)) {
                error_log("✓ MySQL socket found at: $path");
                return $path;
            }
        }

        error_log("⚠ No MySQL socket found, falling back to TCP connection");
        return null;
    }

    private function createDatabaseIfNotExists() {
        try {

            $dsn = "mysql:host={$this->host}";
            $tempConnection = new PDO($dsn, $this->username, $this->password);
            $tempConnection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            $sql = "CREATE DATABASE IF NOT EXISTS `{$this->database}` 
                    CHARACTER SET utf8 COLLATE utf8_general_ci";
            $tempConnection->exec($sql);
            
            error_log("✓ Database '{$this->database}' ensured");
        } catch(PDOException $exception) {
            die("Database creation error: " . $exception->getMessage());
        }
    }

    public function getConnection() {
        return $this->connection;
    }

    public function closeConnection() {
        $this->connection = null;
    }

    public function getConnectionInfo(): array {
        return [
            'host' => $this->host,
            'database' => $this->database,
            'os' => strtoupper(substr(PHP_OS, 0, 3)),
            'socket' => $this->detectUnixSocket(),
        ];
    }
}
?>
