<?php
final class AdminVehicleEmailController {
    public function __construct(private ?PDO $db = null, private ?Closure $sender = null) {}

    public function send(): void {
        if (empty($_SESSION['is_admin'])) {
            AuthController::reply('Acceso reservado a la administración', 403);
            return;
        }
        $data = AuthController::input();
        if ($data === null) return;
        $id = filter_var($data['vehiculo_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            AuthController::reply('Selecciona el vehículo del cliente', 422);
            return;
        }
        $subject = $data['asunto'] ?? null;
        $message = $data['mensaje'] ?? null;
        if (!is_string($subject) || trim($subject) === '' || mb_strlen($subject) > 150 || preg_match('/[\x00-\x1f\x7f]/', $subject)) {
            AuthController::reply('Escribe un asunto de hasta 150 caracteres, sin saltos de línea', 422);
            return;
        }
        if (!is_string($message) || trim($message) === '' || mb_strlen($message) > 5000 || str_contains($message, "\0")) {
            AuthController::reply('Escribe un mensaje de hasta 5000 caracteres', 422);
            return;
        }
        $vehicle = (new Vehicle($this->db ?? (new Database())->getConnection()))->findForAdminContact($id);
        if ($vehicle === null) {
            AuthController::reply('El vehículo o su cliente ya no están disponibles. Recarga el panel.', 404);
            return;
        }
        if (!filter_var($vehicle['email'], FILTER_VALIDATE_EMAIL)) {
            AuthController::reply('El cliente debe tener un correo válido en su perfil', 422);
            return;
        }
        $subject = trim($subject);
        $message = trim($message);
        $fingerprint = hash('sha256', json_encode([$id, $vehicle['email'], $subject, $message], JSON_THROW_ON_ERROR));
        $last = $_SESSION['admin_vehicle_email_last'] ?? [];
        if (($last['fingerprint'] ?? '') === $fingerprint && time() - ($last['sent_at'] ?? 0) < 300) {
            AuthController::reply('Este mismo aviso ya se envió al cliente.');
            return;
        }
        $body = "Hola {$vehicle['nombre']},\n\n"
            . "Te informamos sobre tu vehículo {$vehicle['marca']} {$vehicle['modelo']} (matrícula {$vehicle['matricula']}):\n\n"
            . $message . "\n\nUn saludo,\nEl equipo de JADRIAN MOTOR PERFORMANCE\n"
            . "Teléfono: 919 515 580\nCorreo: motorperformancemp@icloud.com\n";
        try {
            $sender = $this->sender ?? static function (string $to, string $name, string $title, string $text): void {
                (new MailService())->send($to, $name, $title, $text);
            };
            $sender($vehicle['email'], $vehicle['nombre'], 'JADRIAN Motor Performance · ' . $subject, $body);
        } catch (Throwable $error) {
            error_log('Correo de actualización de vehículo no enviado: ' . get_class($error));
            AuthController::reply('No se pudo enviar el correo. Comprueba la configuración SMTP del taller e inténtalo de nuevo.', 503);
            return;
        }
        $_SESSION['admin_vehicle_email_last'] = ['fingerprint' => $fingerprint, 'sent_at' => time()];
        AuthController::reply('Correo enviado al cliente.');
    }
}
