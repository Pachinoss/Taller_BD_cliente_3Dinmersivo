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
        if (!is_string($data['email'] ?? null) || !is_string($data['password'] ?? null) || !filter_var(trim($data['email']), FILTER_VALIDATE_EMAIL) || $data['password'] === '') {
            self::reply('Introduce un correo válido y tu contraseña', 422);
            return;
        }
        $user = (new User((new Database())->getConnection()))->findByEmail(trim($data['email']));
        if (!$user || !password_verify($data['password'], $user['password'])) {
            self::reply('Correo o contraseña incorrectos', 401);
            return;
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_name'] = $user['nombre'];
        $_SESSION['just_logged_in'] = true;
        self::reply('Sesión iniciada');
    }

    public function logout() {
        unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['just_logged_in']);
        session_regenerate_id(true);
        self::reply('Sesión cerrada');
    }
}
