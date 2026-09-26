<?php
// Ejecutar en una terminal macOS/Linux. Nunca acepta contraseñas como argumentos.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (!function_exists('shell_exec') || !function_exists('stream_isatty') || !stream_isatty(STDIN)) {
    fwrite(STDERR, "Ejecuta este comando desde una terminal interactiva.\n"); exit(1);
}
$state = trim((string) shell_exec('stty -g'));
if ($state === '') { fwrite(STDERR, "No se puede ocultar la entrada de la terminal.\n"); exit(1); }
$restore = static function () use ($state): void { shell_exec('stty ' . escapeshellarg($state)); };
register_shutdown_function($restore);
shell_exec('stty -echo');
try {
    fwrite(STDOUT, 'Nueva contraseña del administrador (12–72 bytes): ');
    $password = rtrim((string) fgets(STDIN), "\r\n");
    fwrite(STDOUT, "\nRepítela: ");
    $confirmation = rtrim((string) fgets(STDIN), "\r\n");
} finally { $restore(); fwrite(STDOUT, "\n"); }
if (strlen($password) < 12 || strlen($password) > 72 || $password !== $confirmation) {
    fwrite(STDERR, "Las contraseñas deben coincidir y tener entre 12 y 72 bytes.\n"); exit(1);
}
$file = dirname(__DIR__) . '/.env';
$contents = @file_get_contents($file);
if ($contents === false) { fwrite(STDERR, "Crea primero el archivo .env.\n"); exit(1); }
$line = 'ADMIN_PASSWORD_HASH=' . password_hash($password, PASSWORD_DEFAULT);
$contents = preg_replace('/^\s*ADMIN_PASSWORD_HASH\s*=.*$/m', '', $contents);
if ($contents === null || file_put_contents($file, rtrim($contents) . "\n" . $line . "\n", LOCK_EX) === false) {
    fwrite(STDERR, "No se pudo guardar la configuración.\n"); exit(1);
}
chmod($file, 0600);
fwrite(STDOUT, "Contraseña actualizada. Solo se ha guardado su hash en .env.\n");
