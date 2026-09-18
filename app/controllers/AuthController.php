<?php
class AuthController {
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
        if (!empty($_SESSION['login_blocked_until']) && $_SESSION['login_blocked_until'] > time()) {
            self::reply('Demasiados intentos. Espera 15 minutos antes de volver a intentarlo.', 429);
            return;
        }
        if (!is_string($data['email'] ?? null) || !is_string($data['password'] ?? null) || !filter_var(trim($data['email']), FILTER_VALIDATE_EMAIL) || $data['password'] === '') {
            self::reply('Introduce un correo válido y tu contraseña', 422);
            return;
        }
        $user = (new User((new Database())->getConnection()))->findByEmail(trim($data['email']));
        if (!$user || !password_verify($data['password'], $user['password'])) {
            $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
            if ($_SESSION['login_attempts'] >= 5) $_SESSION['login_blocked_until'] = time() + 900;
            self::reply('Correo o contraseña incorrectos', 401);
            return;
        }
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
        if (!empty($_SESSION['login_blocked_until']) && $_SESSION['login_blocked_until'] > time()) {
            self::reply('Demasiados intentos. Espera 15 minutos antes de volver a intentarlo.', 429);
            return;
        }
        $username = is_string($data['username'] ?? null) ? trim($data['username']) : '';
        $password = is_string($data['password'] ?? null) ? $data['password'] : '';
        $passwordHash = Environment::get('ADMIN_PASSWORD_HASH', '');
        $adminUsername = Environment::get('ADMIN_USERNAME', 'admin');
        if ($passwordHash === '' || !hash_equals($adminUsername, $username) || !password_verify($password, $passwordHash)) {
            $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
            if ($_SESSION['login_attempts'] >= 5) $_SESSION['login_blocked_until'] = time() + 900;
            self::reply('Usuario o contraseña incorrectos', 401);
            return;
        }
        session_regenerate_id(true);
        SessionPolicy::authenticated();
        unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['just_logged_in'], $_SESSION['login_attempts'], $_SESSION['login_blocked_until'], $_SESSION['vehicle_prompt_dismissed']);
        $_SESSION['is_admin'] = true;
        self::reply('Sesión de administración iniciada');
    }

    public function dismissVehiclePrompt() {
        $_SESSION['vehicle_prompt_dismissed'] = true;
        self::reply('Recordatorio ocultado hasta tu próximo inicio de sesión');
    }

    public function profile() {
        $user = new User((new Database())->getConnection());
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            echo json_encode($user->findById($_SESSION['user_id']));
            return;
        }
        $data = self::input();
        if ($data === null) return;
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
