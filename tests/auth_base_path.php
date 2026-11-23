<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/models/User.php';

$base = rtrim($argv[1] ?? 'http://localhost/Proyectos/Taller_BD_cliente_3Dinmersivo', '/');
$db = (new Database())->getConnection();
$email = 'base-path-' . bin2hex(random_bytes(8)) . '@example.test';
$password = bin2hex(random_bytes(16));
$cookies = tempnam(sys_get_temp_dir(), 'mp-base-path-');

function authPathRequest(string $url, ?array $data = null, string $token = '', bool $expectJson = true): array {
    global $cookies;
    $curl = curl_init($url);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies,
        CURLOPT_COOKIEFILE => $cookies, CURLOPT_TIMEOUT => 15]);
    if ($data !== null) {
        curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-CSRF-Token: ' . $token]]);
    }
    $body = curl_exec($curl);
    if ($body === false) throw new RuntimeException(curl_error($curl));
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $contentType = curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
    curl_close($curl);
    if (!$expectJson) return [$status, $body];
    if (!str_starts_with($contentType ?? '', 'application/json')) throw new RuntimeException("Respuesta no JSON: $url ($status)");
    return [$status, json_decode($body, true, 512, JSON_THROW_ON_ERROR)];
}

try {
    (new User($db))->register('Prueba de rutas', '600000000', $email, $password);
    $origin = parse_url($base, PHP_URL_SCHEME) . '://' . parse_url($base, PHP_URL_HOST);
    if (parse_url($base, PHP_URL_PORT)) $origin .= ':' . parse_url($base, PHP_URL_PORT);
    $path = parse_url($base, PHP_URL_PATH) ?? '';
    $paths = PHP_OS_FAMILY === 'Windows' ? array_unique([$path, strtolower($path), strtoupper($path)]) : [$path];
    foreach ($paths as $prefix) {
        $url = $origin . $prefix . '/api/';
        [$status, $session] = authPathRequest($url . 'session');
        if ($status !== 200 || empty($session['csrf'])) throw new RuntimeException('No se pudo obtener la sesión');
        $token = $session['csrf'];
        if (authPathRequest($url . 'login', ['email' => $email, 'password' => $password])[0] !== 403) throw new RuntimeException('CSRF no protegido');
        if (authPathRequest($url . 'login', ['email' => $email, 'password' => 'incorrecta'], $token)[0] !== 401) throw new RuntimeException('Contraseña incorrecta no rechazada');
        if (authPathRequest($url . 'login', ['email' => $email, 'password' => $password], $token)[0] !== 200) throw new RuntimeException('No se pudo iniciar sesión');
        if (authPathRequest($url . 'session')[1]['role'] !== 'client') throw new RuntimeException('Sesión de cliente no conservada');
        [$panelStatus, $panel] = authPathRequest($origin . $prefix . '/vehicles', expectJson: false);
        if ($panelStatus !== 200 || !str_contains($panel, '<h1>Tu panel</h1>')) throw new RuntimeException('El panel no se abre tras iniciar sesión');
        if (authPathRequest($url . 'Login', [], $token)[0] !== 404) throw new RuntimeException('Se alteró la distinción de mayúsculas de las rutas');
        if (authPathRequest($url . 'logout', [], $token)[0] !== 200) throw new RuntimeException('No se pudo cerrar sesión');
        echo "OK: sesión, CSRF, contraseña incorrecta, panel y cierre en $prefix\n";
    }
} finally {
    $db->prepare('DELETE FROM usuarios WHERE email = ?')->execute([$email]);
    @unlink($cookies);
}
