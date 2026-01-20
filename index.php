<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/php_errors.log');

session_start();

require_once "app/controller/controller.php";
require_once "app/controller/adminController.php";
require_once "app/controller/utilController.php";
require_once 'app/model/individualModel.php';
require_once 'app/model/database.php';

(new Database());

$uploadsRoot = __DIR__ . '/static/uploads';
if (!is_dir($uploadsRoot)) {
    $old = umask(0);
    @mkdir($uploadsRoot, 0775, true);
    umask($old);
}

$requestUrl = $_SERVER['REQUEST_URI'];
$parsedUrl = parse_url($requestUrl);
$requestPath = $parsedUrl['path'];

$routes = [
    '/' => 'Controller@index',
    '/landing' => 'Controller@landing',
    '/test' => 'Controller@test',
    '/dashboard' => 'AdminController@dashboard',
    '/individual' => 'Controller@individual',
    '/institutional' => 'Controller@institutional',
    '/renew' => 'Controller@renew',
    '/oldcertificates' => 'AdminController@oldcertificates',
    '/addoldcertificate' => 'AdminController@addoldcertificate',
    '/viewoldcertificate' => 'AdminController@viewoldcertificate',
    '/editoldcertificate' => 'AdminController@editoldcertificate',
    '/admins' => 'AdminController@admins',
    '/addadmin' => 'AdminController@addadmin',
    '/prices' => 'AdminController@prices',
    '/addprice' => 'AdminController@addprice',
    '/editprice' => 'AdminController@editprice',
    '/settings' => 'AdminController@settings',
    '/adminlogin' => 'AdminController@adminlogin',
    '/adminlogout' => 'AdminController@adminlogout',
    '/login' => 'Controller@login',
    '/logout' => 'Controller@logout',
    '/api' => 'ApiController@handle',
];

function isLoggedIn()
{
    return isset($_SESSION['username']) && isset($_SESSION['type']);
}

function isAdmin()
{
    return isLoggedIn() && Util::decrypt($_SESSION['type']) === 'admin';
}

function isMember()
{
    return isLoggedIn() && Util::decrypt($_SESSION['type']) === 'member';
}

function isAuthorized($requiredRole = null)
{
    if (!isLoggedIn()) {
        return false;
    }

    if ($requiredRole === null) {
        return true;
    } elseif ($requiredRole === 'admin') {
        return isAdmin();
    } elseif ($requiredRole === 'member') {
        return isMember();
    } elseif ($requiredRole === 'any') {
        return isAdmin() || isMember();
    }

    return false;
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_role']);
}

function isSuperAdmin() {
    return isAdminLoggedIn() && $_SESSION['admin_role'] === 'super_admin';
}

function isUserLoggedIn() {
    return isset($_SESSION['user_logged_in']) && 
           $_SESSION['user_logged_in'] === true && 
           isset($_SESSION['user_email']);
}

function getUserType() {
    return $_SESSION['user_type'] ?? 'individual';
}

if ($requestPath === '/' && isAdminLoggedIn()) {
    header("Location: /dashboard");
    exit();
}

$accessRules = [
    'admin' => [
        'requiresAuth' => true,
        'role' => 'admin',
        'redirect' => '/adminlogin',
    ],
    'adminlogin' => [
        'redirectIfAuth' => true,
        'redirect' => '/dashboard',
    ],
];

$adminRoutes = ['/dashboard', '/oldcertificates', '/addoldcertificate', '/prices', '/addprice', '/editprice', '/settings', '/admins', '/addadmin', '/adminlogout'];
if (in_array($requestPath, $adminRoutes)) {
    if (!isAdminLoggedIn()) {
        header("Location: /adminlogin");
        exit();
    }
    
    if (in_array($requestPath, ['/admins', '/addadmin']) && !isSuperAdmin()) {
        header("Location: /dashboard");
        exit();
    }
}

if ($requestPath === '/adminlogin' && isAdminLoggedIn()) {
    header("Location: /dashboard");
    exit();
}

$controllerMethod = $routes[$requestPath] ?? null;

$isMobile = ($_COOKIE['isMobile'] ?? '0') == '1';

if ($controllerMethod !== null) {
    list($controllerName, $methodName) = explode('@', $controllerMethod);

    if ($controllerName === 'AdminMobileController') {
        if (!$isMobile) {
            $controllerName = 'AdminDesktopController';
        }
        $controllerMethod = $controllerName . '@' . $methodName;
    }
}

$protectedRoutes = ['/individual', '/institutional', '/renew'];
if (in_array($requestPath, $protectedRoutes) && !isAdminLoggedIn()) {
    if (!isUserLoggedIn()) {
        header("Location: /login");
        exit();
    }
}

if ($requestPath === '/' && !isUserLoggedIn() && !isAdminLoggedIn()) {
    header("Location: /landing");
    exit();
}

try {
    $util = new UtilController();

    if ($controllerMethod !== null) {
        list($controllerName, $methodName) = explode('@', $controllerMethod);

        spl_autoload_register(function ($class) {
            $filePath = __DIR__ . "/app/controller/{$class}.php";
            if (file_exists($filePath)) {
                include $filePath;
            }
        });

        if (class_exists($controllerName) && method_exists($controllerName, $methodName)) {
            $controller = new $controllerName();
            $queryParams = $_GET;
            if (
                ($methodName === 'singleproduct' && isset($queryParams['id'])) ||
                ($methodName === 'categoryproduct' && isset($queryParams['id']))
            ) {
                $controller->$methodName($queryParams['id']);
            } else {
                $controller->$methodName();
            }
        } elseif ($requestPath === '/viewoldcertificate') {
            $controller = new Controller();
            $controller->viewoldcertificate();
        } else {
            $util->notFound();
        }
    } else {
        $util->notFound();
    }
} catch (Exception $e) {
    $util->internalServerError($e->getMessage());
}
?>
<?php if (($routes[$requestPath] ?? '') !== 'ApiController@handle'): ?>
<script>
  window.__APP_BASE__ = "<?php echo htmlspecialchars($basePath ?: '', ENT_QUOTES); ?>";
</script>
<script src="/static/js/service/apiService.js"></script>
<link rel="stylesheet" href="/static/css/index.css">
<link rel="stylesheet" href="/static/css/notification.css">
<script src="/static/js/index.js"></script>
<script src="/static/js/notification.js"></script>
<?php endif; ?>