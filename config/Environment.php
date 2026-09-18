<?php
final class Environment {
    private static ?array $values = null;

    public static function get(string $key, ?string $default = null): ?string {
        $system = getenv($key);
        if ($system !== false) return $system;
        if (self::$values === null) {
            $file = __DIR__ . '/../.env';
            $parsed = is_file($file) ? @parse_ini_file($file, false, INI_SCANNER_RAW) : [];
            if ($parsed === false) {
                throw new RuntimeException('Configuración de entorno inválida');
            }
            self::$values = $parsed;
        }
        return self::$values[$key] ?? $default;
    }
}
