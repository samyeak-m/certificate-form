<?php

class AdminController
{
    private $adminBasePath;

    public function __construct()
    {
        $this->adminBasePath = __DIR__ . '/../../view/admin/';
    }

    public function dashboard()
    {
        include $this->adminBasePath . "dashboard.php";
    }

    public function oldcertificates()
    {
        include $this->adminBasePath . "oldcertificates.php";
    }

    public function addoldcertificate()
    {
        include $this->adminBasePath . "addoldcertificate.php";
    }

    public function admins()
    {
        include $this->adminBasePath . "admins.php";
    }

    public function addadmin()
    {
        include $this->adminBasePath . "addadmin.php";
    }

    public function adminlogin()
    {
        include $this->adminBasePath . "adminlogin.php";
    }

    public function adminlogout()
    {
        session_destroy();
        header('Location: /adminlogin');
        exit();
    }

    public function viewoldcertificate()
    {
        include $this->adminBasePath . "viewoldcertificate.php";
    }

    public function editoldcertificate()
    {
        include $this->adminBasePath . "editoldcertificate.php";
    }

    public function prices()
    {
        include $this->adminBasePath . "prices.php";
    }

    public function addprice()
    {
        include $this->adminBasePath . "addprice.php";
    }

    public function editprice()
    {
        include $this->adminBasePath . "editprice.php";
    }

    public function settings()
    {
        include $this->adminBasePath . "settings.php";
    }
}
