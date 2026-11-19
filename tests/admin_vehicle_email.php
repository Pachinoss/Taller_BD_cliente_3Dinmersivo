<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Entrada/salida HTTP simulada; se prueban el controlador y las consultas reales.
// El transporte de correo es una función local: nunca se envían mensajes reales.
final class AuthController {
    public static ?array $data = [];
    public static array $response = [];
    public static function input(): ?array { return self::$data; }
    public static function reply($message, $code = 200): void { self::$response = [$code, $message]; }
}
require_once __DIR__ . '/../app/models/Vehicle.php';
require_once __DIR__ . '/../app/controllers/AdminVehicleEmailController.php';
function verifyEmail(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "OK: $label\n";
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE usuarios (id INTEGER PRIMARY KEY, nombre TEXT, email TEXT);
CREATE TABLE vehiculos (id INTEGER PRIMARY KEY, usuario_id INTEGER, marca TEXT, modelo TEXT, matricula TEXT);
INSERT INTO usuarios VALUES (1, 'Cliente de prueba', 'cliente@example.test');
INSERT INTO vehiculos VALUES (1, 1, 'Marca', 'Modelo', 'TEST-123');
INSERT INTO vehiculos VALUES (2, 999, 'Sin', 'Cliente', 'ORPHAN');");
$sent = [];
$fail = false;
$controller = new AdminVehicleEmailController($db, static function (...$args) use (&$sent, &$fail): void {
    if ($fail) throw new RuntimeException('SMTP simulado no disponible');
    $sent[] = $args;
});
$valid = ['vehiculo_id' => 1, 'asunto' => 'Listo para recoger', 'mensaje' => "La revisión ha terminado.\nPuedes pasar por el taller."];
$request = static function (?array $data, bool $admin = true) use ($controller): array {
    $_SESSION['is_admin'] = $admin;
    AuthController::$data = $data;
    AuthController::$response = [];
    $controller->send();
    return AuthController::$response;
};
$_SESSION = [];
verifyEmail($request($valid, false)[0] === 403 && !$sent, 'Un cliente no puede enviar correos');
verifyEmail($request(null) === [] && !$sent, 'La entrada JSON inválida no genera correo');
foreach ([0, -1, 1.5, [], '1 OR 1=1'] as $id) {
    verifyEmail($request(array_replace($valid, ['vehiculo_id' => $id]))[0] === 422, 'Se rechaza el identificador de vehículo inválido');
}
foreach (['', "Aviso\r\nBcc: otro@example.test", str_repeat('á', 151), []] as $subject) {
    verifyEmail($request(array_replace($valid, ['asunto' => $subject]))[0] === 422, 'Se rechaza asunto vacío, excesivo o con cabeceras inyectadas');
}
foreach ([' ', str_repeat('á', 5001), [], "mensaje\0"] as $message) {
    verifyEmail($request(array_replace($valid, ['mensaje' => $message]))[0] === 422, 'Se rechaza mensaje inválido');
}
verifyEmail($request(array_replace($valid, ['vehiculo_id' => 999]))[0] === 404, 'No se envía sobre vehículos inexistentes');
verifyEmail($request(array_replace($valid, ['vehiculo_id' => 2]))[0] === 404, 'Un vehículo sin propietario no tiene destinatario');
verifyEmail(count((new Vehicle($db))->forAdminContact()) === 1, 'El selector solo incluye vehículos con cliente');
$db->exec("UPDATE usuarios SET email = 'no-es-un-correo' WHERE id = 1");
verifyEmail($request($valid)[0] === 422 && !$sent, 'Se rechaza el correo inválido del cliente');
$db->exec("UPDATE usuarios SET email = 'cliente@example.test' WHERE id = 1");
verifyEmail($request($valid + ['email' => 'otro@example.test'])[0] === 200 && count($sent) === 1, 'El aviso se envía una vez');
verifyEmail($sent[0][0] === 'cliente@example.test', 'El destinatario viene de la BD, nunca de la petición');
verifyEmail(str_contains($sent[0][2], $valid['asunto']) && str_contains($sent[0][3], 'Marca Modelo') && str_contains($sent[0][3], 'TEST-123') && str_contains($sent[0][3], $valid['mensaje']), 'El correo incluye asunto, vehículo, matrícula y mensaje');
verifyEmail($request($valid)[0] === 200 && count($sent) === 1, 'Repetir el mismo envío no duplica el aviso');
$last = $_SESSION['admin_vehicle_email_last'];
$fail = true;
$changed = array_replace($valid, ['mensaje' => 'Otra actualización']);
verifyEmail($request($changed)[0] === 503 && $_SESSION['admin_vehicle_email_last'] === $last, 'Un fallo SMTP se informa sin marcar el aviso como enviado');
$fail = false;
verifyEmail($request($changed)[0] === 200 && count($sent) === 2, 'Se puede reintentar después de un fallo SMTP');
