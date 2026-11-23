<?php
/* Copyright (c) 2026 GermaX. Todos los derechos reservados.
Consulta COPYRIGHT.txt para el aviso de autoría del proyecto. */
// Simple MVC Router & Layout Engine

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
set_exception_handler(static function (Throwable $error): void {
    $message = 'Application failure: ' . get_class($error);
    if ($error instanceof PDOException) {
        $message .= ' code=' . $error->getCode() . ' message=' . preg_replace('/password=[^;\s]*/i', 'password=hidden', $error->getMessage());
    }
    error_log($message);
    http_response_code(503);
    if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'message' => 'El servicio no está disponible. Inténtalo más tarde.']);
    } else {
        echo 'El servicio no está disponible. Inténtalo más tarde.';
    }
});
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store');

require_once __DIR__ . '/config/SessionPolicy.php';
SessionPolicy::start();
date_default_timezone_set('Europe/Madrid');
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
require_once __DIR__ . '/config/database.php';

function app_base_path(): string {
    static $base = null;
    if ($base !== null) return $base;
    $configured = Environment::get('APP_BASE_PATH', '');
    if (is_string($configured) && trim($configured) !== '') {
        $base = '/' . trim($configured, '/') . '/';
        if ($base === '//') $base = '/';
        return $base;
    }
    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $dir = str_replace('\\', '/', dirname($script));
    $base = ($dir === '/' || $dir === '.') ? '/' : rtrim($dir, '/') . '/';
    return $base;
}

function app_url(string $path = ''): string {
    return app_base_path() . ltrim($path, '/');
}

ob_start(static function (string $html): string {
    return str_replace('/Taller_BD_cliente/', app_url(), $html);
});

function renderNotFound(string $missingRoute = ''): void {
    global $action, $pageTitle, $pageScript, $base_path;
    http_response_code(404);
    $action = '404';
    $pageTitle = 'Página no encontrada | JADRIAN Motor Performance';
    $pageScript = 'arkanoid404.js';
    include __DIR__ . '/app/views/header.php';
    include __DIR__ . '/app/views/error404.php';
    include __DIR__ . '/app/views/footer.php';
}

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
$base_path = app_base_path();
$prefix = rtrim($base_path, '/');
// Apache puede recuperar la capitalización de la carpeta al reescribir en Windows.
// Ajustar solo el prefijo de instalación; las rutas de la aplicación siguen siendo exactas.
if (PHP_OS_FAMILY === 'Windows' && strncasecmp($request_path, $prefix, strlen($prefix)) === 0
    && (strlen($request_path) === strlen($prefix) || ($request_path[strlen($prefix)] ?? '') === '/')) {
    $request_path = $prefix . substr($request_path, strlen($prefix));
}
if ($request_path === $prefix || $request_path === $base_path . 'index.php' || ($base_path === '/' && $request_path === '/')) {
    $uri = '';
} elseif (str_starts_with($request_path, $base_path)) {
    $uri = trim(substr($request_path, strlen($base_path)), '/');
} else {
    $uri = '404';
}
$parts = $uri !== '' ? explode('/', $uri) : [];

$action = $parts[0] ?? 'home';
if ($action !== 'api' && count($parts) > 1) {
    $action = '404';
}

if ($action === 'sitemap.xml') {
    if (Seo::publicOrigin() === null) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach (Seo::sitemapPaths() as $path) {
        echo '  <url><loc>' . htmlspecialchars(Seo::url($path), ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc></url>' . "\n";
    }
    echo '</urlset>';
    exit;
}

if ($action === 'robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    if (Seo::publicOrigin() === null) {
        echo "User-agent: *\nDisallow: /\n";
    } else {
        echo "User-agent: *\nAllow: /\nSitemap: " . Seo::url('sitemap.xml') . "\n";
    }
    exit;
}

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

    case 'servicios':
        $pageTitle = 'Servicios | JADRIAN Motor Performance';
        $pageScript = 'scene.js';
        include __DIR__ . '/app/views/header.php';
        include __DIR__ . '/app/views/services.php';
        include __DIR__ . '/app/views/footer.php';
        break;

    case 'faq':
        $pageTitle = 'Preguntas frecuentes | JADRIAN Motor Performance';
        $pageScript = 'scene.js';
        include __DIR__ . '/app/views/header.php';
        include __DIR__ . '/app/views/faq.php';
        include __DIR__ . '/app/views/footer.php';
        break;

    case 'recuperar':
    case 'restablecer':
        $pageTitle = ($action === 'recuperar' ? 'Recuperar acceso' : 'Crear nueva contraseña') . ' | Motor Performance';
        $pageScript = 'scene.js';
        include __DIR__ . '/app/views/header.php';
        include __DIR__ . '/app/views/password-reset.php';
        include __DIR__ . '/app/views/footer.php';
        break;

    case 'privacidad':
    case 'cookies':
    case 'proteccion-datos':
    case 'terminos':
    case 'reembolsos':
    case 'aviso-legal':
        $legalTitles = [
            'privacidad' => 'Política de privacidad',
            'cookies' => 'Política de cookies',
            'proteccion-datos' => 'Protección de datos',
            'terminos' => 'Términos y condiciones',
            'reembolsos' => 'Cancelaciones y reembolsos',
            'aviso-legal' => 'Aviso legal'
        ];
        $legalPage = $action;
        $pageTitle = $legalTitles[$action] . ' | JADRIAN Motor Performance';
        $pageScript = 'scene.js';
        include __DIR__ . '/app/views/header.php';
        include __DIR__ . '/app/views/legal.php';
        include __DIR__ . '/app/views/footer.php';
        break;

    case 'admin':
        if (empty($_SESSION['is_admin'])) {
            header('Location: ' . $base_path . '?login=footer-login');
            break;
        }
        header('Cache-Control: no-store');
        $pageTitle = 'Panel de administración | Motor Performance';
        $pageScript = 'admin-main.js';
        $adminDb = (new Database())->getConnection();
        $adminAppointments = (new Appointment($adminDb))->forAdmin();
        $adminMailVehicles = (new Vehicle($adminDb))->forAdminContact();
        $adminDtcQueries = (new DtcQuery($adminDb))->forAdmin();
        $dtcCatalog = new DtcCatalog();
        $adminDtcQueries = array_values(array_filter($adminDtcQueries, static fn($query) => $dtcCatalog->lookup($query['codigo'], !empty($query['dtc_marca']) ? ['marca' => $query['dtc_marca'], 'modelo' => $query['dtc_modelo']] : null)['known']));
        include __DIR__ . '/app/views/header.php';
        include __DIR__ . '/app/views/admin.php';
        include __DIR__ . '/app/views/footer.php';
        break;

    case 'vehicles':
        if (empty($_SESSION['user_id'])) {
            header('Location: ' . $base_path . '?login=login');
            break;
        }
        $pageTitle = 'Mis vehículos | Motor Performance';
        $pageScript = 'dashboard.js';
        $dashboardDb = (new Database())->getConnection();
        $dashboardUser = (new User($dashboardDb))->findById($_SESSION['user_id']);
        $dashboardPhotos = (new Vehicle($dashboardDb))->photosForUser((int) $_SESSION['user_id']);
        if (!in_array($dashboardUser['foto_perfil_url'] ?? '', $dashboardPhotos, true)) $dashboardUser['foto_perfil_url'] = $dashboardPhotos[0] ?? '';
        $showWelcome = !empty($_SESSION['just_logged_in']);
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
            $routes = ['session' => 'GET', 'adminDashboard' => 'GET', 'assistant' => 'POST', 'dtc' => 'GET', 'vehicleCatalog' => 'GET', 'vehicles' => 'GET, POST, PUT, DELETE', 'profile' => 'GET, PUT', 'register' => 'POST', 'login' => 'POST', 'adminLogin' => 'POST', 'forgotPassword' => 'POST', 'resetPassword' => 'POST', 'dismissVehiclePrompt' => 'POST', 'logout' => 'POST', 'appointments' => 'GET, POST, PUT, DELETE', 'adminAppointments' => 'PUT, DELETE', 'adminDtc' => 'DELETE', 'adminVehicleEmail' => 'POST'];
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
            if (in_array($subaction, ['dtc', 'vehicleCatalog', 'vehicles', 'appointments', 'profile', 'dismissVehiclePrompt'], true) && empty($_SESSION['user_id'])) {
                http_response_code(401);
                echo json_encode(['status' => 'error', 'message' => 'Inicia sesión para continuar']);
                break;
            }
            if (in_array($subaction, ['adminAppointments', 'adminDtc', 'adminVehicleEmail', 'adminDashboard'], true) && empty($_SESSION['is_admin'])) {
                http_response_code(403);
                echo json_encode(['status' => 'error', 'message' => 'Acceso reservado a la administración']);
                break;
            }
            if ($subaction === 'assistant') {
                (new AssistantController())->chat();
            } elseif ($subaction === 'dtc') {
                (new DtcController())->lookup();
            } elseif ($subaction === 'vehicleCatalog') {
                (new VehicleCatalogController())->index();
            } elseif ($subaction === 'vehicles') {
                $method = ['GET' => 'index', 'POST' => 'create', 'PUT' => 'update', 'DELETE' => 'delete'][$_SERVER['REQUEST_METHOD']];
                (new VehicleController())->$method();
            } elseif ($subaction === 'appointments') {
                $method = ['GET' => 'index', 'POST' => 'create', 'PUT' => 'cancelOwned', 'DELETE' => 'deleteOwned'][$_SERVER['REQUEST_METHOD']];
                (new AppointmentController())->$method();
            } elseif ($subaction === 'adminAppointments') {
                $method = $_SERVER['REQUEST_METHOD'] === 'DELETE' ? 'deleteByAdmin' : 'updateStatus';
                (new AppointmentController())->$method();
            } elseif ($subaction === 'adminVehicleEmail') {
                (new AdminVehicleEmailController())->send();
            } elseif ($subaction === 'adminDtc') {
                (new AdminDtcController())->delete();
            } elseif ($subaction === 'adminDashboard') {
                (new AdminDashboardController())->index();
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
        renderNotFound($action);
        break;
}
