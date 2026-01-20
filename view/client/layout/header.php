<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NCC - Digital Signature Services</title>
    <link rel="icon" type="image/jpeg" href="/static/uploads/logo/ncc.png">
    <link rel="shortcut icon" type="image/jpeg" href="/static/uploads/logo/ncc.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/static/css/desktop/client/layout/header.css">
</head>
<body>

<?php
$isAdminLoggedIn = isset($_SESSION['admin_id']);
$isUserLoggedIn = isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true;
$adminName = $_SESSION['admin_name'] ?? 'Admin';
$userEmail = $_SESSION['user_email'] ?? '';
?>

<div class="header" id="header">
    <div class="logo-container">
        <a href="<?php echo $isAdminLoggedIn ? '/dashboard' : '/'; ?>">
            <img src="/static/uploads/logo/ncc.png" alt="NCC - Digital Signature Services" class="logo-img">
        </a>
    </div>

    <nav class="main-menu">
        <ul>
            <?php if ($isAdminLoggedIn): ?>
                <li><a href="/dashboard">Dashboard</a></li>
                <li><a href="/oldcertificates">Old Certificates</a></li>
                <li><a href="/prices">Prices</a></li>
                <li><a href="/settings">Settings</a></li>
                
                <?php if ($_SESSION['admin_role'] === 'super_admin'): ?>
                    <li><a href="/admins">Admins</a></li>
                <?php endif; ?>
                <li><a href="/adminlogout">Logout</a></li>
                
            <?php elseif ($isUserLoggedIn): ?>
                <li><a href="/">My Certificates</a></li>
                <li><a href="/renew">Renew</a></li>
                <li><a href="/individual">New Individual</a></li>
                <li><a href="/institutional">New Institutional</a></li>
                <li style="position: relative;">
                    <a href="#" style="display: flex; align-items: center; gap: 5px;">
                        👤 <?php echo htmlspecialchars(explode('@', $userEmail)[0]); ?>
                    </a>
                    <div style="position: absolute; top: 100%; right: 0; background: white; box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-radius: 8px; min-width: 200px; display: none; z-index: 1000;" class="user-dropdown">
                        <div style="padding: 12px 16px; border-bottom: 1px solid #e2e8f0;">
                            <div style="font-size: 0.85rem; color: var(--text-medium);"><?php echo htmlspecialchars($userEmail); ?></div>
                        </div>
                        <a href="/logout" style="display: block; padding: 12px 16px; color: var(--error-color); text-decoration: none; transition: background 0.2s;" onmouseover="this.style.background='#f8f9fa'" onmouseout="this.style.background='transparent'">
                            🚪 Logout
                        </a>
                    </div>
                </li>
                
            <?php else: ?>
                <li><a href="/">Home</a></li>
                <li><a href="/login">Login</a></li>
                <li class="cta-button"><a href="/adminlogin">Admin Login</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="menu-toggle" id="menu-toggle">
        <span class="bar"></span>
        <span class="bar"></span>
        <span class="bar"></span>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const menuToggle = document.getElementById('menu-toggle');
    const mainMenu = document.querySelector('.main-menu');

    if (menuToggle && mainMenu) {
        menuToggle.addEventListener('click', function() {
            mainMenu.classList.toggle('nav-open');
            menuToggle.classList.toggle('nav-open');
            document.body.classList.toggle('no-scroll');
        });
    }

    const userDropdownTrigger = document.querySelector('.main-menu .user-dropdown')?.previousElementSibling;
    const userDropdown = document.querySelector('.user-dropdown');
    
    if (userDropdownTrigger && userDropdown) {
        userDropdownTrigger.addEventListener('click', function(e) {
            e.preventDefault();
            userDropdown.style.display = userDropdown.style.display === 'block' ? 'none' : 'block';
        });
        
        document.addEventListener('click', function(e) {
            if (!userDropdownTrigger.contains(e.target) && !userDropdown.contains(e.target)) {
                userDropdown.style.display = 'none';
            }
        });
    }


    const header = document.getElementById('header');
    if (header) {
        let lastScroll = 0;
        window.addEventListener('scroll', () => {
            const currentScroll = window.pageYOffset;
            if (currentScroll > 50) {
                header.classList.add('header-scrolled');
            } else {
                header.classList.remove('header-scrolled');
            }
            lastScroll = currentScroll;
        });
    }

    const currentPath = window.location.pathname;
    document.querySelectorAll('.main-menu a').forEach(link => {
        if (link.getAttribute('href') === currentPath) {
            link.parentElement.classList.add('active');
        }
    });
});
</script>