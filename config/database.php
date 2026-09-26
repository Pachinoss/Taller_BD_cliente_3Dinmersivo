<?php
require_once __DIR__ . '/Environment.php';
class Database {
    public function getConnection() {
        $env = [];
        foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $key) {
            $env[$key] = Environment::get($key);
            if ($env[$key] === null) throw new RuntimeException('Configuración de base de datos incompleta');
        }
        $port = Environment::get('DB_PORT', '3306');
        $socket = trim((string) Environment::get('DB_SOCKET', ''));
        if ($socket === '' && (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535)) throw new RuntimeException('Puerto de base de datos inválido');
        foreach (['DB_HOST', 'DB_NAME'] as $key) {
            if (preg_match('/[;\x00-\x1f]/', $env[$key])) throw new RuntimeException('Configuración de base de datos inválida');
        }
        if ($socket !== '' && preg_match('/[;\x00-\x1f]/', $socket)) throw new RuntimeException('Socket de base de datos inválido');
        $dsn = $socket !== ''
            ? "mysql:unix_socket={$socket};dbname={$env['DB_NAME']};charset=utf8mb4"
            : "mysql:host={$env['DB_HOST']};port={$port};dbname={$env['DB_NAME']};charset=utf8mb4";
        return new PDO(
            $dsn,
            $env['DB_USER'], $env['DB_PASS'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
        );
    }
}
