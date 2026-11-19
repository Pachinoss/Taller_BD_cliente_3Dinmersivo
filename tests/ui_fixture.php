<?php
// Renderizado CLI de las vistas reales con datos inventados para pruebas de navegador.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/SessionPolicy.php';
require_once __DIR__ . '/../config/Environment.php';
require_once __DIR__ . '/../config/Seo.php';
require_once __DIR__ . '/../app/models/AppointmentService.php';
require_once __DIR__ . '/../app/models/WorkshopAgenda.php';
require_once __DIR__ . '/../app/models/DtcCatalog.php';
putenv('WEB3FORMS_ACCESS_KEY=test-only');
function app_base_path(): string { return '/Taller_BD_cliente/'; }
function app_url(string $path = ''): string { return app_base_path() . ltrim($path, '/'); }
$action = $argv[1] ?? 'home';
$role = $argv[2] ?? 'guest';
$_SESSION = ['csrf' => str_repeat('a', 64)];
if ($role !== 'guest') $_SESSION['authenticated_at'] = time();
if ($role === 'admin') $_SESSION['is_admin'] = true;
if ($role === 'client') { $_SESSION['user_id'] = 1; $_SESSION['user_name'] = 'Cliente de prueba'; }
$scripts = ['home' => 'main.js', 'contacto' => 'contact.js', 'vehicles' => 'dashboard.js', 'admin' => 'admin-main.js', 'cita' => 'appointment.js'];
$views = ['home' => 'home', 'contacto' => 'contact', 'vehicles' => 'vehicles', 'admin' => 'admin', 'cita' => 'appointment'];
if (!isset($views[$action])) exit(1);
$pageScript = $scripts[$action];
$pageTitle = 'Prueba de ' . $action;
$dashboardUser = ['nombre' => 'Cliente de prueba', 'email' => 'test@example.test', 'telefono' => '600000000'];
$showWelcome = true;
$adminAppointments = [[
    'id' => 1, 'vehiculo_id' => 1, 'fecha_cita' => '2099-01-02 10:00:00', 'servicio' => 'otro', 'descripcion' => 'Prueba',
    'latitud' => null, 'longitud' => null, 'aviso_reprogramacion_aceptado_en' => null, 'estado' => 'pendiente', 'cancelada_por' => null,
    'nombre' => 'Cliente de prueba', 'telefono' => '600000000', 'email' => 'test@example.test',
    'marca' => 'Marca', 'modelo' => 'Modelo', 'matricula' => 'TEST', 'km_actual' => 100
]];
$adminDtcQueries = [];
$adminMailVehicles = [['id' => 1, 'nombre' => 'Cliente de prueba', 'email' => 'test@example.test', 'marca' => 'Marca', 'modelo' => 'Modelo', 'matricula' => 'TEST']];
include __DIR__ . '/../app/views/header.php';
include __DIR__ . '/../app/views/' . $views[$action] . '.php';
include __DIR__ . '/../app/views/footer.php';
