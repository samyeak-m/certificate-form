<?php

class Controller {

    private $clientBasePath;
    private $cronBasePath;
    
    public function __construct() {
        $this->clientBasePath = __DIR__ . '/../../view/client/';
        $this->cronBasePath = __DIR__ . '/../cron/';
    }

    public function landing() {
        include $this->clientBasePath . "landing.php";
    }

    public function renew() {
        $this->header("Renew Certificates");
        include $this->clientBasePath . "renew.php";
    }

    public function test() {
        include $this->clientBasePath . "test-user.php";
    }

    public function expirycheck() {
        $_GET['secret'] = 'expiry_check_2024';
        include $this->cronBasePath . "certificate_expiry_notifications.php";
    }

    public function index() {
        include $this->clientBasePath . "home.php";
    }
    
    public function header($title) {
        echo "<title>" . htmlspecialchars($title) . "</title>";
        include $this->clientBasePath . "layout/header.php";
    }
    
    public function individual() {
        $this->header("Individual");
        include $this->clientBasePath . "form/individual.php";
    }
    
    public function institutional() {
        $this->header("Institutional");
        include $this->clientBasePath . "form/institutional.php";
    }
    
    public function account() {
        $this->header("Account");
        include $this->clientBasePath . "security/account.php";
    }
    
    public function login() {

        include $this->clientBasePath . "security/login.php";
    }
    
    public function logout() {
        include $this->clientBasePath . "security/logout.php";
    }
    
    public function form() {
        include $this->clientBasePath . "layout/form.php";
    }

    public function table() {
        include $this->clientBasePath . "layout/table.php";
    }

    public function viewoldcertificate() {
        if (!isset($_SESSION['user_logged_in'])) {
            header('Location: /login');
            exit();
        }
        include $this->clientBasePath . 'viewoldcertificate.php';
    }
}