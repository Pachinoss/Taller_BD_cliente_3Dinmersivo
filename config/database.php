<?php
class Database {
    public function getConnection() {
        $env = @parse_ini_file(__DIR__ . '/../.env');
        if (!$env || !isset($env['DB_HOST'], $env['DB_NAME'], $env['DB_USER'], $env['DB_PASS'])) {
            throw new RuntimeException('Configuración de base de datos incompleta');
        }
        return new PDO(
            "mysql:host={$env['DB_HOST']};dbname={$env['DB_NAME']};charset=utf8mb4",
            $env['DB_USER'], $env['DB_PASS'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
        );
    }
}
