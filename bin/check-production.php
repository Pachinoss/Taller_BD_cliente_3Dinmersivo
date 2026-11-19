<?php
// Diagnóstico de solo lectura. No exponer como endpoint HTTP.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/config/Environment.php';
$failed = 0;
$check = static function (bool $ok, string $label) use (&$failed): void {
    echo ($ok ? 'OK: ' : 'FALTA: ') . $label . PHP_EOL;
    if (!$ok) $failed++;
};
$check(PHP_VERSION_ID >= 80100, 'PHP 8.1 o superior');
foreach (['pdo_mysql', 'mbstring', 'curl', 'fileinfo', 'openssl', 'session', 'ctype', 'filter'] as $extension) {
    $check(extension_loaded($extension), 'Extensión ' . $extension);
}
$check(Environment::get('APP_ENV') === 'production', 'APP_ENV=production');
$capacity = Environment::get('WORKSHOP_CAPACITY', '1');
$check(ctype_digit($capacity) && (int) $capacity >= 1 && (int) $capacity <= 50, 'Capacidad de agenda válida (predeterminada: 1)');
$origin = (string) Environment::get('APP_PUBLIC_URL', '');
$check((bool) preg_match('~^https://[a-z0-9.-]+(?::[0-9]{1,5})?$~i', $origin), 'APP_PUBLIC_URL con origen HTTPS sin ruta');
foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'SMTP_HOST', 'SMTP_USER', 'SMTP_PASS', 'MAIL_FROM', 'WEB3FORMS_ACCESS_KEY'] as $key) {
    $check(trim((string) Environment::get($key, '')) !== '', $key . ' configurado');
}
$hash = (string) Environment::get('ADMIN_PASSWORD_HASH', '');
$check(password_get_info($hash)['algoName'] !== 'unknown', 'Hash de contraseña administrativa válido');
$check(is_file(dirname(__DIR__) . '/vendor/autoload.php'), 'Dependencias de correo instaladas');
$check(is_writable(dirname(__DIR__) . '/public/uploads/vehicles'), 'Carpeta de fotos escribible por este usuario (comprobar también con el usuario PHP web)');
$check(is_writable(session_save_path() ?: sys_get_temp_dir()), 'Almacenamiento de sesiones escribible por este usuario');
if (in_array('--database', $argv, true)) {
    require_once dirname(__DIR__) . '/config/database.php';
    try {
        $db = (new Database())->getConnection();
        // Consultas vacías: comprueban las columnas usadas sin leer datos personales.
        foreach ([
            'usuarios' => 'id, nombre, email, password, telefono, foto_perfil_url',
            'vehiculos' => 'id, usuario_id, marca, modelo, matricula, km_actual, fotos_urls, modelo_3d_url, archivado_en',
            'citas' => 'id, usuario_id, vehiculo_id, fecha_cita, servicio, descripcion, latitud, longitud, estado, cancelada_por, recordatorio_enviado, aviso_reprogramacion_aceptado_en',
            'password_resets' => 'id, usuario_id, token_hash, expires_at',
            'consultas_dtc' => 'id, usuario_id, codigo, vehiculo_id',
            'vehicle_catalog_cache' => 'cache_key, payload, updated_at, retry_after',
            'taller_agenda_lock' => 'id',
        ] as $table => $columns) {
            try { $db->query("SELECT $columns FROM $table WHERE 1=0"); $check(true, 'Esquema ' . $table); }
            catch (Throwable $error) { $check(false, 'Esquema ' . $table . ' (revisar migraciones)'); }
        }
        $check((bool) $db->query('SELECT id FROM taller_agenda_lock WHERE id = 1')->fetchColumn(), 'Bloqueo de agenda inicializado');
    } catch (Throwable $error) { $check(false, 'Conexión MySQL (revisar configuración y acceso)'); }
}
echo 'Verificar aparte HTTPS, reglas Apache, entrega real de correo y Ollama.' . PHP_EOL;
exit($failed > 0 ? 1 : 0);
