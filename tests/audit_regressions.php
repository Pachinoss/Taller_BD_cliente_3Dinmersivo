<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/AuthRateLimiter.php';
require_once __DIR__ . '/../app/models/Appointment.php';
require_once __DIR__ . '/../app/models/AppointmentService.php';
function verifyAudit(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
    echo "OK: $message\n";
}
$directory = sys_get_temp_dir() . '/mp-audit-' . bin2hex(random_bytes(8));
try {
    $limiter = new AuthRateLimiter($directory);
    for ($i = 0; $i < 5; $i++) {
        verifyAudit($limiter->reserve('client:test@example.test', '192.0.2.1', 1000) === 0, 'Intento permitido dentro del límite');
    }
    $newSession = new AuthRateLimiter($directory);
    verifyAudit($newSession->reserve('CLIENT:TEST@EXAMPLE.TEST', '192.0.2.2', 1001) === 899, 'Nueva sesión/IP no reinicia el límite de la cuenta');
    verifyAudit($newSession->reserve('client:test@example.test', '192.0.2.1', 1900) === 0, 'El bloqueo vence a los 15 minutos');
    $newSession->success('client:test@example.test');
    verifyAudit($limiter->reserve('client:test@example.test', '192.0.2.1', 1901) === 0, 'Acceso correcto reinicia el contador de cuenta');
    for ($i = 0; $i < 30; $i++) $limiter->reserve('admin:' . $i, '192.0.2.3', 2000);
    verifyAudit($newSession->reserve('admin:new', '192.0.2.3', 2001) === 899, 'Cambiar de usuario no elude el límite de IP');
    verifyAudit(!str_contains(file_get_contents($directory . '/attempts.json'), 'example.test'), 'El contador no almacena correos en claro');
} finally {
    if (is_file($directory . '/attempts.json')) unlink($directory . '/attempts.json');
    if (is_dir($directory)) rmdir($directory);
}

// Base efímera en memoria: nunca se conecta a los datos del taller.
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->sqliteCreateFunction('JSON_LENGTH', static fn($json) => $json === null ? null : count(json_decode($json, true) ?: []), 1);
$db->sqliteCreateFunction('JSON_UNQUOTE', static fn($value) => $value, 1);
$db->exec('CREATE TABLE usuarios (id INTEGER PRIMARY KEY, nombre TEXT, telefono TEXT, email TEXT, foto_perfil_url TEXT);
CREATE TABLE vehiculos (id INTEGER PRIMARY KEY, usuario_id INTEGER, marca TEXT, modelo TEXT, matricula TEXT, km_actual INTEGER, fotos_urls TEXT, archivado_en TEXT);
CREATE TABLE taller_agenda_lock (id INTEGER PRIMARY KEY);
INSERT INTO taller_agenda_lock VALUES (1);
CREATE TABLE citas (id INTEGER PRIMARY KEY, usuario_id INTEGER, vehiculo_id INTEGER, fecha_cita TEXT, servicio TEXT, descripcion TEXT, latitud REAL, longitud REAL, aviso_reprogramacion_aceptado_en TEXT, estado TEXT, cancelada_por TEXT, recordatorio_enviado INTEGER DEFAULT 0);
INSERT INTO usuarios VALUES (1, "Prueba", "600000000", "test@example.test", NULL);
INSERT INTO vehiculos VALUES (1, 1, "Marca", "Modelo", "TEST", 100, NULL, NULL);');
$appointments = new Appointment($db);
verifyAudit(AppointmentService::isReprogramming(['stage_123', 'mantenimiento']), 'Stage 1, 2 y 3 requiere el aviso de reprogramación');
verifyAudit(!AppointmentService::isReprogramming(['mantenimiento']), 'El mantenimiento no requiere el aviso');
$appointments->create(1, 1, '2099-01-02 10:00:00', 'otro', 'Prueba');
$appointments->create(1, 1, '2099-01-02 11:00:00', 'otro', 'Pendiente');
verifyAudit($appointments->confirmByAdmin(1), 'El administrador confirma una solicitud pendiente');
verifyAudit(!$appointments->confirmByAdmin(1), 'Confirmar dos veces no altera una cita confirmada');
verifyAudit($appointments->forUser(1)[1]['estado'] === 'confirmada', 'El cliente recibe el estado confirmado');
$due = $appointments->dueForReminder('2099-01-02 00:00:00', '2099-01-03 00:00:00');
verifyAudit(count($due) === 1 && (int) $due[0]['id'] === 1, 'Solo las citas confirmadas reciben recordatorio');
$appointments->markReminderSent(1);
verifyAudit(!$appointments->dueForReminder('2099-01-02', '2099-01-03'), 'No se repiten recordatorios ya enviados');
verifyAudit($appointments->cancelByAdmin(1), 'El administrador puede cancelar una cita confirmada');
verifyAudit(!$appointments->confirmByAdmin(1), 'Una cita cancelada no se puede confirmar');
verifyAudit($appointments->deleteByAdmin(1), 'Se puede borrar la cita cancelada por el administrador');
verifyAudit($appointments->cancelOwned(2, 1), 'El cliente puede cancelar su solicitud');
verifyAudit(!$appointments->deleteByAdmin(2), 'No se borra por admin una cita cancelada por el cliente');
$appointments->create(1, 1, '2000-01-02 10:00:00', 'otro');
verifyAudit(!$appointments->confirmByAdmin((int) $db->lastInsertId()), 'No se confirman solicitudes pasadas');
$appointments->create(1, 1, '2099-01-02 12:00:00', 'stage_123', '', null, null, true);
$recorded = $appointments->forAdmin();
verifyAudit($recorded[count($recorded) - 1]['aviso_reprogramacion_aceptado_en'] !== null, 'La cita de Stage conserva la fecha de aceptación');
verifyAudit($recorded[0]['aviso_reprogramacion_aceptado_en'] === null, 'La cita normal no registra aceptación');
