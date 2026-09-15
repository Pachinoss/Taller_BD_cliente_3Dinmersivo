<?php
// Simple MVC Router & Layout Engine

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
date_default_timezone_set('Europe/Madrid');
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
require_once __DIR__ . '/config/database.php';

// 1. Basic Autoloader
spl_autoload_register(function ($class) {
    $paths = [
        __DIR__ . '/app/controllers/',
        __DIR__ . '/app/models/',
        __DIR__ . '/config/'
    ];
    foreach ($paths as $path) {
        if (file_exists($path . $class . '.php')) {
            require_once $path . $class . '.php';
            break;
        }
    }
});

// 2. Parse URI Robustly
$request_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base_path = '/Taller_BD_cliente/'; 
$prefix = rtrim($base_path, '/');
if ($request_path === $prefix || $request_path === $base_path . 'index.php') {
    $uri = '';
} elseif (str_starts_with($request_path, $base_path)) {
    $uri = trim(substr($request_path, strlen($base_path)), '/');
} else {
    http_response_code(404);
    exit('404 Not Found');
}
$parts = $uri !== '' ? explode('/', $uri) : [];

$action = $parts[0] ?? 'home';

// 3. Routing & Layout Logic
switch ($action) {
    case '':
    case 'home':
        $pageTitle = 'Motor Performance | Experiencia 3D';
        $pageScript = 'main.js';
        include __DIR__ . '/app/views/header.php';
        include __DIR__ . '/app/views/home.php';
        include __DIR__ . '/app/views/footer.php';
        break;

    case 'register':
        $pageTitle = 'Registro | Taller Mecánico';
        $pageScript = 'register-main.js';
        include __DIR__ . '/app/views/header.php';
        include __DIR__ . '/app/views/register.php';
        include __DIR__ . '/app/views/footer.php';
        break;

    case 'cita':
        $pageTitle = 'Solicitar cita | Motor Performance';
        $pageScript = 'appointment.js';
        include __DIR__ . '/app/views/header.php';
        include __DIR__ . '/app/views/appointment.php';
        include __DIR__ . '/app/views/footer.php';
        break;

    case 'contacto':
        $pageTitle = 'Contacto | Motor Performance';
        $pageScript = 'contact.js';
        include __DIR__ . '/app/views/header.php';
        include __DIR__ . '/app/views/contact.php';
        include __DIR__ . '/app/views/footer.php';
        break;

    case 'privacidad':
    case 'cookies':
    case 'proteccion-datos':
    case 'terminos':
        $legalTitles = [
            'privacidad' => 'Política de privacidad',
            'cookies' => 'Política de cookies',
            'proteccion-datos' => 'Protección de datos',
            'terminos' => 'Términos y condiciones'
        ];
        $legalPage = $action;
        $pageTitle = $legalTitles[$action] . ' | JADRIAN Motor Performance';
        $pageScript = 'legal.js';
        include __DIR__ . '/app/views/header.php';
        include __DIR__ . '/app/views/legal.php';
        include __DIR__ . '/app/views/footer.php';
        break;

    case 'admin':
        if (empty($_SESSION['is_admin'])) {
            header('Location: ' . $base_path);
            break;
        }
        header('Cache-Control: no-store');
        $pageTitle = 'Panel de administración | Motor Performance';
        $pageScript = 'admin.js';
        $adminAppointments = (new Appointment((new Database())->getConnection()))->forAdmin();
        include __DIR__ . '/app/views/header.php';
        include __DIR__ . '/app/views/admin.php';
        include __DIR__ . '/app/views/footer.php';
        break;

    case 'vehicles':
        if (empty($_SESSION['user_id'])) {
            header('Location: ' . $base_path);
            break;
        }
        $pageTitle = 'Mis vehículos | Motor Performance';
        $pageScript = 'dashboard.js';
        $dashboardDb = (new Database())->getConnection();
        $dashboardUser = (new User($dashboardDb))->findById($_SESSION['user_id']);
        $showWelcome = !empty($_SESSION['just_logged_in']);
        $suggestVehicle = !(new Vehicle($dashboardDb))->hasAny($_SESSION['user_id']) && empty($_SESSION['vehicle_prompt_dismissed']);
        unset($_SESSION['just_logged_in']);
        include __DIR__ . '/app/views/header.php';
        include __DIR__ . '/app/views/vehicles.php';
        include __DIR__ . '/app/views/footer.php';
        break;

    case 'api':
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        try {
            $subaction = $parts[1] ?? '';
            $routes = ['vehicles' => 'GET, POST, PUT, DELETE', 'profile' => 'GET, PUT', 'register' => 'POST', 'login' => 'POST', 'adminLogin' => 'POST', 'dismissVehiclePrompt' => 'POST', 'logout' => 'POST', 'appointments' => 'GET, POST', 'adminAppointments' => 'PUT'];
            if (!isset($routes[$subaction]) || count($parts) !== 2) {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'message' => 'Ruta no encontrada']);
                break;
            }
            if (!in_array($_SERVER['REQUEST_METHOD'], explode(', ', $routes[$subaction]), true)) {
                header('Allow: ' . $routes[$subaction]);
                http_response_code(405);
                echo json_encode(['status' => 'error', 'message' => 'Método no permitido']);
                break;
            }
            if ($_SERVER['REQUEST_METHOD'] !== 'GET' && !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
                http_response_code(403);
                echo json_encode(['status' => 'error', 'message' => 'Recarga la página e inténtalo de nuevo']);
                break;
            }
            if (in_array($subaction, ['vehicles', 'appointments', 'profile', 'dismissVehiclePrompt'], true) && empty($_SESSION['user_id'])) {
                http_response_code(401);
                echo json_encode(['status' => 'error', 'message' => 'Inicia sesión para continuar']);
                break;
            }
            if ($subaction === 'adminAppointments' && empty($_SESSION['is_admin'])) {
                http_response_code(403);
                echo json_encode(['status' => 'error', 'message' => 'Acceso reservado a la administración']);
                break;
            }
            if ($subaction === 'vehicles') {
                $method = ['GET' => 'index', 'POST' => 'create', 'PUT' => 'update', 'DELETE' => 'delete'][$_SERVER['REQUEST_METHOD']];
                (new VehicleController())->$method();
            } elseif ($subaction === 'appointments') {
                $method = $_SERVER['REQUEST_METHOD'] === 'GET' ? 'index' : 'create';
                (new AppointmentController())->$method();
            } elseif ($subaction === 'adminAppointments') {
                (new AppointmentController())->cancel();
            } elseif ($subaction === 'profile') {
                (new AuthController())->profile();
            } else {
                (new AuthController())->$subaction();
            }
        } catch (Throwable $error) {
            error_log((string) $error);
            http_response_code(503);
            echo json_encode(['status' => 'error', 'message' => 'El servicio no está disponible. Inténtalo más tarde.']);
        }
        break;

    default:
        header("HTTP/1.0 404 Not Found");
        echo "404 Not Found (Ruta: " . htmlspecialchars($action) . ")";
        break;
}
