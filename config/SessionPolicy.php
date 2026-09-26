<?php
require_once __DIR__ . '/Environment.php';
class SessionPolicy {
    public const LIFETIME = 16 * 60 * 60;

    public static function start(): void {
        // Aislar las sesiones para que otros proyectos PHP no las limpien antes de 16 horas.
        $parent = session_save_path() ?: sys_get_temp_dir();
        // Apache y el servidor de pruebas pueden ejecutarse con usuarios distintos.
        $path = $parent . '/motor-performance-sessions-' . substr(hash('sha256', __DIR__ . PHP_SAPI), 0, 16);
        if (!is_dir($path) && !@mkdir($path, 0700, true) && !is_dir($path)) {
            throw new RuntimeException('No se pudo preparar el almacenamiento de sesiones');
        }
        session_save_path($path);
        session_name('MOTORPERFORMANCESESSID_SECURITY_20260918');
        $started = session_start([
            'gc_maxlifetime' => self::LIFETIME,
            'cookie_lifetime' => self::LIFETIME,
            'use_strict_mode' => true,
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => Environment::get('APP_ENV') === 'production' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        ]);
        if (!$started) throw new RuntimeException('No se pudo iniciar la sesión');
        if (self::expired($_SESSION, time())) {
            $admin = !empty($_SESSION['is_admin']);
            $_SESSION = ['session_expired' => $admin ? 'admin' : 'client'];
            session_regenerate_id(true);
        }
    }

    public static function expired(array $session, int $now): bool {
        if (empty($session['user_id']) && empty($session['is_admin'])) return false;
        return !isset($session['authenticated_at']) || $now >= (int) $session['authenticated_at'] + self::LIFETIME;
    }

    public static function authenticated(): void {
        $_SESSION['authenticated_at'] = time();
        unset($_SESSION['session_expired']);
        $params = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires' => time() + self::LIFETIME,
            'path' => $params['path'], 'domain' => $params['domain'],
            'secure' => $params['secure'], 'httponly' => true, 'samesite' => 'Lax'
        ]);
    }
}
