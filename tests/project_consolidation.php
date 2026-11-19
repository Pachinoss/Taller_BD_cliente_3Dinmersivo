<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);

// Peticiones al router real en procesos y sesiones efímeros, sin consultar la BD.
if (($argv[1] ?? '') === '--request') {
    putenv('APP_ENV=local');
    putenv('APP_BASE_PATH=/Taller_BD_cliente');
    $directory = sys_get_temp_dir() . '/mp-consolidation-' . bin2hex(random_bytes(8));
    mkdir($directory, 0700);
    ini_set('session.save_path', $directory);
    require_once $root . '/config/SessionPolicy.php';
    SessionPolicy::start();
    $_SESSION = ['csrf' => str_repeat('a', 64)];
    $role = $argv[4] ?? 'guest';
    if ($role === 'client') $_SESSION['user_id'] = 123;
    if ($role === 'admin') $_SESSION['is_admin'] = true;
    if ($role !== 'guest') $_SESSION['authenticated_at'] = time();
    $sessionPath = session_save_path();
    session_write_close();
    // SessionPolicy deriva su carpeta del padre configurado en cada inicio.
    ini_set('session.save_path', $directory);
    $_SERVER['REQUEST_URI'] = '/Taller_BD_cliente/api/' . $argv[2];
    $_SERVER['SCRIPT_NAME'] = '/Taller_BD_cliente/index.php';
    $_SERVER['REQUEST_METHOD'] = $argv[3];
    ob_start();
    require $root . '/index.php';
    $body = '';
    while (ob_get_level()) $body = ob_get_clean() . $body;
    $status = http_response_code() ?: 200;
    session_destroy();
    rmdir($sessionPath);
    rmdir($directory);
    echo json_encode(['status' => $status, 'body' => json_decode($body, true, 512, JSON_THROW_ON_ERROR)]);
    exit;
}

// Modelos simulados: se comprueba la respuesta del controlador sin datos reales.
if (($argv[1] ?? '') === '--dashboard') {
    class Database {
        public function getConnection(): PDO { return new PDO('sqlite::memory:'); }
    }
    class Appointment {
        public static array $rows = [['id' => 1, 'servicio' => 'mantenimiento', 'vehiculo_archivado_en' => '2026-11-01', 'foto_perfil_url' => '/foto.jpg']];
        public function __construct(PDO $db) {}
        public function forAdmin(): array { return self::$rows; }
    }
    class DtcQuery {
        public static array $rows = [
            ['id' => 1, 'codigo' => 'P1450', 'dtc_marca' => 'Ford', 'dtc_modelo' => 'Focus'],
            ['id' => 2, 'codigo' => 'P1450', 'dtc_marca' => 'Toyota', 'dtc_modelo' => 'Prius'],
            ['id' => 3, 'codigo' => 'P0300', 'dtc_marca' => null, 'dtc_modelo' => null],
            ['id' => 4, 'codigo' => 'P1450', 'dtc_marca' => null, 'dtc_modelo' => null],
        ];
        public function __construct(PDO $db) {}
        public function forAdmin(): array { return self::$rows; }
    }
    require_once $root . '/app/models/AppointmentService.php';
    require_once $root . '/app/models/DtcCatalog.php';
    require_once $root . '/app/controllers/AdminDashboardController.php';
    ob_start();
    (new AdminDashboardController())->index();
    $populated = json_decode(ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);
    Appointment::$rows = DtcQuery::$rows = [];
    ob_start();
    (new AdminDashboardController())->index();
    $empty = json_decode(ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);
    echo json_encode(['populated' => $populated, 'empty' => $empty]);
    exit;
}

function consolidationChild(array $arguments): array {
    $process = proc_open([PHP_BINARY, __FILE__, ...$arguments], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('No se pudo iniciar la prueba');
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]);
    $exit = proc_close($process);
    if ($exit !== 0 || $errors !== '') throw new RuntimeException('Fallo del subproceso: ' . $errors . $output);
    return json_decode($output, true, 512, JSON_THROW_ON_ERROR);
}
function consolidationAssert(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo 'OK: ' . $label . PHP_EOL;
}
foreach (['guest', 'client', 'admin'] as $role) {
    $result = consolidationChild(['--request', 'session', 'GET', $role]);
    consolidationAssert($result['status'] === 200 && $result['body'] === ['csrf' => str_repeat('a', 64), 'role' => $role], 'Sesión y CSRF para ' . $role);
}
foreach (['guest', 'client'] as $role) {
    consolidationAssert(consolidationChild(['--request', 'adminDashboard', 'GET', $role])['status'] === 403, 'Panel administrativo denegado a ' . $role);
}
foreach (['session', 'adminDashboard'] as $route) {
    consolidationAssert(consolidationChild(['--request', $route, 'POST', 'admin'])['status'] === 405, 'Solo GET en ' . $route);
}
$result = consolidationChild(['--dashboard']);
consolidationAssert(array_column($result['populated']['dtc_queries'], 'id') === [1, 3], 'OBD2 mantiene el contexto del vehículo y las consultas generales');
$appointment = $result['populated']['appointments'][0];
consolidationAssert(!empty($appointment['servicio_nombre']) && $appointment['vehiculo_archivado_en'] === '2026-11-01' && $appointment['foto_perfil_url'] === '/foto.jpg', 'El panel conserva servicios, archivo y fotos');
consolidationAssert($result['empty'] === ['appointments' => [], 'dtc_queries' => []], 'Panel sin datos devuelve listas vacías');

// Servidor local efímero: rutas reales y recursos estáticos en Windows/Linux.
$socket = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage);
if (!$socket) throw new RuntimeException($errorMessage);
$address = stream_socket_get_name($socket, false);
fclose($socket);
$log = tempnam(sys_get_temp_dir(), 'mp-preview-');
$environment = getenv();
$environment['APP_ENV'] = 'local';
$environment['APP_BASE_PATH'] = '/Taller_BD_cliente';
$environment['DB_SOCKET'] = '';
$server = proc_open([PHP_BINARY, '-S', $address, '-t', $root, $root . '/bin/preview-router.php'],
    [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']], $pipes, $root, $environment);
if (!is_resource($server)) throw new RuntimeException('No se pudo iniciar el servidor de pruebas');
fclose($pipes[0]);
try {
    $ready = false;
    for ($attempt = 0; $attempt < 30; $attempt++) {
        $connection = @stream_socket_client('tcp://' . $address, $errorCode, $errorMessage, 0.1);
        if ($connection) { fclose($connection); $ready = true; break; }
        usleep(100000);
    }
    if (!$ready) throw new RuntimeException('El servidor no arrancó: ' . file_get_contents($log));
    foreach (['pruebas.html' => 200, 'public/js/ui.js' => 200, 'api/session' => 200, 'api/adminDashboard' => 403, '.env' => 404] as $path => $expected) {
        $curl = curl_init('http://' . $address . '/Taller_BD_cliente/' . $path);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 3, CURLOPT_PROXY => '']);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        consolidationAssert($status === $expected, 'HTTP ' . $expected . ' en ' . $path);
        if ($path === 'public/js/ui.js') consolidationAssert(str_contains($body, 'window.apiRequest'), 'Se sirve el JavaScript real');
    }
} finally {
    proc_terminate($server);
    proc_close($server);
    unlink($log);
}
