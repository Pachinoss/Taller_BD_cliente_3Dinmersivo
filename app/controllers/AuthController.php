<?php
class AuthController {
    public function session(): void {
        $role = !empty($_SESSION['is_admin']) ? 'admin' : (!empty($_SESSION['user_id']) ? 'client' : 'guest');
        echo json_encode(['csrf' => $_SESSION['csrf'], 'role' => $role]);
    }

    public static function input() {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            self::reply('Solicitud JSON inválida', 400);
            return null;
        }
        return $data;
    }

    public static function reply($message, $code = 200) {
        http_response_code($code);
        echo json_encode(['status' => $code < 400 ? 'success' : 'error', 'message' => $message]);
    }

    public function register() {
        $data = self::input();
        if ($data === null) return;
        foreach (['nombre', 'telefono', 'email', 'password', 'pass_conf'] as $field) {
            if (!isset($data[$field]) || !is_string($data[$field]) || trim($data[$field]) === '') {
                self::reply('Rellena todos los campos', 422);
                return;
            }
        }
        $data['email'] = trim($data['email']);
        if (mb_strlen(trim($data['nombre'])) > 100 || mb_strlen($data['email']) > 100 || mb_strlen(trim($data['telefono'])) > 20) {
            self::reply('Nombre y correo: máximo 100 caracteres. Teléfono: máximo 20.', 422);
            return;
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            self::reply('Introduce un correo válido', 422);
            return;
        }
        if ($data['password'] !== $data['pass_conf']) {
            self::reply('Las contraseñas no coinciden', 422);
            return;
        }
        if (strlen($data['password']) < 8 || strlen($data['password']) > 72) {
            self::reply('La contraseña debe tener entre 8 y 72 bytes', 422);
            return;
        }
        $user = new User((new Database())->getConnection());
        if ($user->findByEmail($data['email'])) {
            self::reply('Este correo ya está registrado', 409);
            return;
        }
        try {
            $user->register(trim($data['nombre']), trim($data['telefono']), $data['email'], $data['password']);
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1062) {
                self::reply('Este correo ya está registrado', 409);
                return;
            }
            throw $error;
        }
        self::reply('Registro exitoso. Ya puedes iniciar sesión.', 201);
    }

    public function login() {
        $data = self::input();
        if ($data === null) return;
        if (!is_string($data['email'] ?? null) || !is_string($data['password'] ?? null) || !filter_var(trim($data['email']), FILTER_VALIDATE_EMAIL) || $data['password'] === '') {
            self::reply('Introduce un correo válido y tu contraseña', 422);
            return;
        }
        $account = 'client:' . trim($data['email']);
        $limiter = $this->allowLogin($account);
        if ($limiter === null) return;
        $user = (new User((new Database())->getConnection()))->findByEmail(trim($data['email']));
        if (!$user || !password_verify($data['password'], $user['password'])) {
            self::reply('Correo o contraseña incorrectos', 401);
            return;
        }
        $limiter->success($account);
        session_regenerate_id(true);
        SessionPolicy::authenticated();
        unset($_SESSION['is_admin']);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_name'] = $user['nombre'];
        $_SESSION['just_logged_in'] = true;
        unset($_SESSION['login_attempts'], $_SESSION['login_blocked_until'], $_SESSION['vehicle_prompt_dismissed']);
        self::reply('Sesión iniciada');
    }

    public function adminLogin() {
        $data = self::input();
        if ($data === null) return;
        $username = is_string($data['username'] ?? null) ? trim($data['username']) : '';
        $password = is_string($data['password'] ?? null) ? $data['password'] : '';
        $account = 'admin:' . $username;
        $limiter = $this->allowLogin($account);
        if ($limiter === null) return;
        $passwordHash = Environment::get('ADMIN_PASSWORD_HASH', '');
        $adminUsername = Environment::get('ADMIN_USERNAME', 'admin');
        if ($passwordHash === '' || !hash_equals($adminUsername, $username) || !password_verify($password, $passwordHash)) {
            self::reply('Usuario o contraseña incorrectos', 401);
            return;
        }
        $limiter->success($account);
        session_regenerate_id(true);
        SessionPolicy::authenticated();
        unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['just_logged_in'], $_SESSION['login_attempts'], $_SESSION['login_blocked_until'], $_SESSION['vehicle_prompt_dismissed']);
        $_SESSION['is_admin'] = true;
        self::reply('Sesión de administración iniciada');
    }

    public function forgotPassword(): void {
        $data = self::input();
        if ($data === null) return;
        $email = is_string($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            self::reply('Introduce un correo válido', 422);
            return;
        }
        $limiter = $this->allowLogin('reset:' . $email);
        if ($limiter === null) return;
        $db = (new Database())->getConnection();
        $user = (new User($db))->findByEmail($email);
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $reset = new PasswordReset($db);
            $reset->create((int) $user['id'], $token);
            try {
                $origin = rtrim((string) Environment::get('APP_PUBLIC_URL', 'http://localhost'), '/');
                if (!preg_match('~^https?://[a-z0-9.:-]+$~i', $origin)) throw new RuntimeException('APP_PUBLIC_URL inválida');
                $url = $origin . app_url('restablecer') . '?token=' . $token;
                $body = "Hola {$user['nombre']},\n\nHas solicitado recuperar el acceso a JADRIAN MOTOR PERFORMANCE.\n\nTu usuario es: {$user['email']}\n\nCrea una contraseña nueva desde este enlace (válido durante 30 minutos):\n{$url}\n\nSi no lo solicitaste, ignora este correo.\n";
                (new MailService())->send($user['email'], $user['nombre'], 'Recupera tu acceso - JADRIAN MOTOR PERFORMANCE', $body);
            } catch (Throwable $error) {
                $reset->revoke((int) $user['id']);
                error_log('No se pudo enviar correo de recuperación mediante SMTP: ' . get_class($error));
            }
        }
        self::reply('Si el correo está registrado, recibirás un enlace para crear una contraseña nueva.');
    }

    public function resetPassword(): void {
        $data = self::input();
        if ($data === null) return;
        $token = is_string($data['token'] ?? null) ? $data['token'] : '';
        $password = is_string($data['password'] ?? null) ? $data['password'] : '';
        if (strlen($password) < 8 || strlen($password) > 72) {
            self::reply('La contraseña debe tener entre 8 y 72 caracteres', 422);
            return;
        }
        if (!(new PasswordReset((new Database())->getConnection()))->reset($token, $password)) {
            self::reply('El enlace ha caducado o ya se ha utilizado. Solicita uno nuevo.', 422);
            return;
        }
        self::reply('Contraseña actualizada. Ya puedes iniciar sesión.');
    }

    public function dismissVehiclePrompt() {
        $_SESSION['vehicle_prompt_dismissed'] = true;
        self::reply('Recordatorio ocultado hasta tu próximo inicio de sesión');
    }

    private function allowLogin(string $account): ?AuthRateLimiter {
        $limiter = new AuthRateLimiter();
        // No confiar en cabeceras IP que puede inventar el visitante.
        $retry = $limiter->reserve($account, $_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if ($retry > 0) {
            header('Retry-After: ' . $retry);
            self::reply('Demasiados intentos. Espera ' . (int) ceil($retry / 60) . ' minutos antes de volver a intentarlo.', 429);
            return null;
        }
        return $limiter;
    }

    public function profile() {
        $user = new User((new Database())->getConnection());
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            echo json_encode($user->findById($_SESSION['user_id']));
            return;
        }
        $data = self::input();
        if ($data === null) return;
        if (array_key_exists('foto_perfil_url', $data)) {
            $url = $data['foto_perfil_url'];
            if (!is_string($url) || strlen($url) > 2048) { self::reply('Foto inválida', 422); return; }
            $allowed = (new Vehicle((new Database())->getConnection()))->photosForUser((int) $_SESSION['user_id']);
            if (!in_array($url, $allowed, true)) { self::reply('Selecciona una foto de tus vehículos', 422); return; }
            $user->setProfilePhoto($_SESSION['user_id'], $url);
            self::reply('Foto de perfil actualizada');
            return;
        }
        $name = trim($data['nombre'] ?? '');
        $phone = trim($data['telefono'] ?? '');
        $email = trim($data['email'] ?? '');
        if ($name === '' || $phone === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($name) > 100 || mb_strlen($phone) > 20 || mb_strlen($email) > 100) {
            self::reply('Introduce nombre, teléfono y correo válidos', 422);
            return;
        }
        $existing = $user->findByEmail($email);
        if ($existing && (int) $existing['id'] !== (int) $_SESSION['user_id']) {
            self::reply('Este correo ya está registrado', 409);
            return;
        }
        $user->updateProfile($_SESSION['user_id'], $name, $phone, $email);
        $_SESSION['user_name'] = $name;
        self::reply('Tus datos se han actualizado');
    }

    public function logout() {
        unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['just_logged_in'], $_SESSION['is_admin'], $_SESSION['vehicle_prompt_dismissed'], $_SESSION['authenticated_at']);
        session_regenerate_id(true);
        self::reply('Sesión cerrada');
    }
}
