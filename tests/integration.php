<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/database.php';
$base = 'http://localhost/Taller_BD_cliente/';
$cookies = tempnam(sys_get_temp_dir(), 'taller-test-');
$db = (new Database())->getConnection();
$emails = [];
$userIds = [];
$checks = 0;
function check($condition, $label) {
    global $checks;
    if (!$condition) throw new RuntimeException('Fallo: ' . $label);
    $checks++;
    echo "OK: $label\n";
}
function request($path, $method = 'GET', $data = null, $token = '') {
    global $base, $cookies;
    $curl = curl_init($base . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies, CURLOPT_COOKIEFILE => $cookies, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 10]);
    if ($data !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, is_string($data) ? $data : json_encode($data));
        curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'X-CSRF-Token: ' . $token]);
    }
    $body = curl_exec($curl);
    if ($body === false) throw new RuntimeException(curl_error($curl));
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    return [$status, json_decode($body, true), $body];
}
try {
    [$status, , $html] = request('');
    check($status === 200 && preg_match('/name="csrf-token" content="([a-f0-9]+)"/', $html, $match), 'Inicio y token CSRF');
    $token = $match[1];
    check(request('api/vehicles')[0] === 401, 'Vehículos requieren sesión');
    check(request('admin')[0] === 302, 'Panel administrativo requiere sesión');
    check(request('api/missing')[0] === 404, 'API desconocida devuelve 404');
    check(request('api/register')[0] === 405, 'Método incorrecto devuelve 405');
    check(request('api/register', 'POST', [])[0] === 403, 'CSRF obligatorio');
    check(request('api/register', 'POST', '{', $token)[0] === 400, 'JSON inválido devuelve 400');
    check(request('api/register', 'POST', [], $token)[0] === 422, 'Campos vacíos rechazados');
    check(request('api/login', 'POST', ['email' => 'admin', 'password' => '1234'], $token)[0] === 422, 'El acceso del header no admite al administrador');
    check(request('api/adminLogin', 'POST', ['username' => 'admin', 'password' => 'incorrecta'], $token)[0] === 401, 'Clave administrativa incorrecta rechazada');
    check(request('api/adminLogin', 'POST', ['username' => 'admin', 'password' => '1234'], $token)[0] === 200, 'Acceso administrativo desde su endpoint privado');
    check(str_contains(request('admin')[2], 'Panel de citas'), 'Panel administrativo protegido disponible');
    check(request('api/vehicles')[0] === 401, 'La sesión administrativa no obtiene datos de cliente');
    check(request('api/logout', 'POST', [], $token)[0] === 200, 'Cerrar sesión administrativa');
    $password = 'Prueba-Temporal-739!';
    $email = 'codex-test-' . bin2hex(random_bytes(6)) . '@example.test';
    $emails[] = $email;
    $account = ['nombre' => 'Prueba temporal', 'telefono' => '600000000', 'email' => $email, 'password' => $password, 'pass_conf' => $password];
    check(request('api/register', 'POST', array_merge($account, ['email' => 'incorrecto']), $token)[0] === 422, 'Email inválido rechazado');
    check(request('api/register', 'POST', array_merge($account, ['pass_conf' => 'diferente']), $token)[0] === 422, 'Contraseñas distintas rechazadas');
    check(request('api/register', 'POST', $account, $token)[0] === 201, 'Registro');
    $stmt = $db->prepare('SELECT id, password FROM usuarios WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $userIds[] = (int) $user['id'];
    check(password_verify($password, $user['password']), 'Contraseña guardada con hash');
    check(request('api/register', 'POST', $account, $token)[0] === 409, 'Registro duplicado rechazado');
    check(request('api/login', 'POST', ['email' => $email, 'password' => 'incorrecta'], $token)[0] === 401, 'Contraseña incorrecta rechazada');
    check(request('api/login', 'POST', ['email' => $email, 'password' => $password], $token)[0] === 200, 'Inicio de sesión');
    [$vehiclesPageStatus, , $vehiclesPage] = request('vehicles');
    check($vehiclesPageStatus === 200, 'Página de vehículos');
    check(str_contains($vehiclesPage, 'id="vehicle-suggestion"'), 'Se propone añadir vehículo cuando el garaje está vacío');
    check(request('api/dismissVehiclePrompt', 'POST', [], $token)[0] === 200 && !str_contains(request('vehicles')[2], 'id="vehicle-suggestion"'), 'Más tarde oculta el recordatorio durante la sesión');
    check(request('api/logout', 'POST', [], $token)[0] === 200, 'Cerrar sesión para comprobar recordatorio');
    check(request('api/login', 'POST', ['email' => $email, 'password' => $password], $token)[0] === 200 && str_contains(request('vehicles')[2], 'id="vehicle-suggestion"'), 'El recordatorio vuelve en el siguiente inicio de sesión');
    $vehicle = ['marca' => 'Prueba', 'modelo' => 'Temporal', 'matricula' => 'TEST-' . bin2hex(random_bytes(3)), 'km_actual' => 10];
    check(request('api/vehicles', 'POST', array_merge($vehicle, ['km_actual' => -1]), $token)[0] === 422, 'Kilometraje negativo rechazado');
    check(request('api/vehicles', 'POST', $vehicle, $token)[0] === 201, 'Crear vehículo');
    check(!str_contains(request('vehicles')[2], 'id="vehicle-suggestion"'), 'El recordatorio desaparece al existir un vehículo');
    [$status, $vehicles] = request('api/vehicles');
    check($status === 200 && count($vehicles) === 1, 'Leer vehículos propios');
    $id = $vehicles[0]['id'];
    check(request('api/vehicles', 'PUT', array_merge($vehicle, ['id' => $id, 'km_actual' => 20]), $token)[0] === 200, 'Actualizar vehículo');
    check((int) request('api/vehicles')[1][0]['km_actual'] === 20, 'Actualización persistida');
    date_default_timezone_set('Europe/Madrid');
    $appointment = ['vehiculo_id' => $id, 'fecha' => (new DateTimeImmutable('+1 day'))->format('Y-m-d'), 'hora' => '10:00', 'servicio' => 'mantenimiento'];
    check(request('api/appointments', 'POST', array_merge($appointment, ['fecha' => '2020-01-01']), $token)[0] === 422, 'Cita pasada rechazada');
    check(request('api/appointments', 'POST', $appointment, $token)[0] === 201, 'Crear solicitud de cita');
    $stmt = $db->prepare('SELECT servicio, fecha_cita FROM citas WHERE usuario_id = ?');
    $stmt->execute([$user['id']]);
    $saved = $stmt->fetch(PDO::FETCH_ASSOC);
    check($saved['servicio'] === 'mantenimiento' && $saved['fecha_cita'] === $appointment['fecha'] . ' 10:00:00', 'Servicio, fecha y hora persistidos');
    [$appointmentListStatus, $appointmentList] = request('api/appointments');
    check($appointmentListStatus === 200 && count($appointmentList) === 1 && $appointmentList[0]['matricula'] === $vehicle['matricula'], 'El cliente consulta sus citas y vehículo');
    $reminderCommand = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../bin/send_appointment_reminders.php') . ' --dry-run';
    $reminderOutput = shell_exec($reminderCommand);
    check(is_string($reminderOutput) && str_contains($reminderOutput, $email), 'Recordatorio del día anterior preparado en simulación');
    check(request('cita')[0] === 200, 'Página de cita disponible');
    check(request('api/appointments', 'POST', array_merge($appointment, ['servicio' => 'otro', 'descripcion' => '   ']), $token)[0] === 422, 'Otro problema exige descripción');
    check(request('api/appointments', 'POST', array_merge($appointment, ['latitud' => 999, 'longitud' => 0]), $token)[0] === 422, 'Coordenadas inválidas rechazadas');
    check(request('api/appointments', 'POST', array_merge($appointment, ['servicio' => 'otro', 'descripcion' => 'Ruido al girar', 'latitud' => 0, 'longitud' => 0]), $token)[0] === 201, 'Otro problema y ubicación opcional');
    $stmt = $db->prepare('SELECT id, descripcion, latitud, longitud FROM citas WHERE usuario_id = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$user['id']]);
    $details = $stmt->fetch(PDO::FETCH_ASSOC);
    check($details['descripcion'] === 'Ruido al girar' && $details['latitud'] !== null && (float)$details['longitud'] === 0.0, 'Descripción y coordenadas persistidas');
    check(request('api/logout', 'POST', [], $token)[0] === 200, 'Salir del área de cliente para comprobar administración');
    check(request('api/adminLogin', 'POST', ['username' => 'admin', 'password' => '1234'], $token)[0] === 200, 'Entrar en administración con citas');
    $adminPanel = request('admin')[2];
    check(str_contains($adminPanel, $email) && str_contains($adminPanel, $vehicle['matricula']) && str_contains($adminPanel, 'Ruido al girar'), 'Administración muestra cliente, vehículo y problema de la cita');
    check(request('api/adminAppointments', 'PUT', ['id' => $details['id']], $token)[0] === 200, 'Administración cancela una cita pendiente');
    check(request('api/adminAppointments', 'PUT', ['id' => $details['id']], $token)[0] === 409, 'Una cita cancelada no se cancela dos veces');
    check(request('api/logout', 'POST', [], $token)[0] === 200 && request('api/login', 'POST', ['email' => $email, 'password' => $password], $token)[0] === 200, 'Volver a la sesión de cliente');
    $clientAppointments = request('api/appointments')[1];
    check(count(array_filter($clientAppointments, fn($item) => $item['estado'] === 'cancelada')) === 1, 'El cliente ve la cita cancelada en su panel');
    check(request('api/adminAppointments', 'PUT', ['id' => $details['id']], $token)[0] === 403, 'Un cliente no puede cancelar desde administración');
    check(request('api/vehicles', 'DELETE', ['id' => $id], $token)[0] === 409, 'Se conserva vehículo con citas');
    check(request('api/vehicles', 'POST', array_merge($vehicle, ['matricula' => 'DEL-' . bin2hex(random_bytes(3))]), $token)[0] === 201, 'Segundo vehículo temporal');
    $vehicles = request('api/vehicles')[1];
    $deleteId = array_values(array_filter($vehicles, fn($v) => $v['id'] != $id))[0]['id'];
    check(request('api/vehicles', 'DELETE', ['id' => $deleteId], $token)[0] === 200, 'Eliminar vehículo sin citas');
    check(request('api/logout', 'POST', [], $token)[0] === 200, 'Cerrar sesión');
    $second = 'codex-test-' . bin2hex(random_bytes(6)) . '@example.test';
    $emails[] = $second;
    check(request('api/register', 'POST', array_merge($account, ['email' => $second]), $token)[0] === 201, 'Segunda cuenta temporal');
    $stmt = $db->prepare('SELECT id FROM usuarios WHERE email = ?');
    $stmt->execute([$second]);
    $userIds[] = (int) $stmt->fetchColumn();
    check(request('api/login', 'POST', ['email' => $second, 'password' => $password], $token)[0] === 200, 'Acceso segunda cuenta');
    check(request('api/vehicles')[1] === [], 'No se exponen vehículos ajenos');
    check(request('api/vehicles', 'PUT', array_merge($vehicle, ['id' => $id]), $token)[0] === 404, 'No se editan vehículos ajenos');
    check(request('api/vehicles', 'DELETE', ['id' => $id], $token)[0] === 404, 'No se eliminan vehículos ajenos');
    check(request('api/appointments', 'POST', $appointment, $token)[0] === 403, 'No se solicitan citas con vehículos ajenos');
    check(request('.env')[0] === 403, 'Configuración protegida por Apache');
    check(request('config/database.php')[0] === 403, 'Código interno protegido por Apache');
    echo "$checks comprobaciones superadas.\n";
} finally {
    foreach ($emails as $email) {
        $stmt = $db->prepare('SELECT id FROM usuarios WHERE email = ?');
        $stmt->execute([$email]);
        $id = $stmt->fetchColumn();
        if (!$id) continue;
        foreach (['citas', 'vehiculos'] as $table) {
            $stmt = $db->prepare('DELETE FROM ' . $table . ' WHERE usuario_id = ?');
            $stmt->execute([$id]);
        }
        $stmt = $db->prepare('DELETE FROM usuarios WHERE id = ? AND email = ?');
        $stmt->execute([$id, $email]);
    }
    unlink($cookies);
    echo "Datos temporales eliminados.\n";
}
