<?php
// Router exclusivo del servidor PHP de pruebas; no se utiliza en producción.
if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__);
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$prefix = '/Taller_BD_cliente/';
if ($path === '/') {
    header('Location: ' . $prefix . 'pruebas.html');
    exit;
}
if (!str_starts_with($path, $prefix)) {
    $_SERVER['REQUEST_URI'] = $prefix . '404';
    require $root . '/index.php';
    exit;
}
$relative = substr($path, strlen($prefix));
if (preg_match('~(?:^|/)[.]|\\\\|\x00~', $relative)) {
    http_response_code(404);
    exit('No encontrado');
}
$file = realpath($root . '/' . $relative);
$extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
$types = ['html' => 'text/html; charset=utf-8', 'css' => 'text/css', 'js' => 'text/javascript', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'svg' => 'image/svg+xml', 'webp' => 'image/webp', 'glb' => 'model/gltf-binary', 'ico' => 'image/x-icon', 'woff2' => 'font/woff2'];
$publicAsset = preg_match('~^(?:public/(?:css|js|img|models)/|img/)~', $relative);
if (($relative === 'pruebas.html' || $publicAsset) && isset($types[$extension]) && $file && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && is_file($file)) {
    header('Content-Type: ' . $types[$extension]);
    header('X-Content-Type-Options: nosniff');
    readfile($file);
    exit;
}
if (preg_match('~^(?:app|config|bin|tests|SQL|docs|public|img)(?:/|$)~i', $relative) || ($extension !== '' && $relative !== 'index.php')) {
    $_SERVER['REQUEST_URI'] = $prefix . '404';
    require $root . '/index.php';
    exit;
}
require $root . '/index.php';
