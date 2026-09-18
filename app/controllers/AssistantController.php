<?php
class AssistantController {
    public function chat(): void {
        if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 24000) {
            AuthController::reply('La conversación es demasiado larga. Inicia una nueva consulta.', 413);
            return;
        }
        $data = AuthController::input();
        if ($data === null) return;
        $message = $data['message'] ?? null;
        $history = $data['history'] ?? [];
        if (!is_string($message) || trim($message) === '' || mb_strlen($message) > 800 || !is_array($history) || !array_is_list($history) || count($history) > 8) {
            AuthController::reply('Escribe una consulta de hasta 800 caracteres.', 422);
            return;
        }
        $safeHistory = [];
        foreach ($history as $turn) {
            if (!is_array($turn) || !in_array($turn['role'] ?? '', ['user', 'assistant'], true) || !is_string($turn['content'] ?? null) || mb_strlen($turn['content']) > 3000) {
                AuthController::reply('La conversación no tiene un formato válido.', 422);
                return;
            }
            $safeHistory[] = ['role' => $turn['role'], 'content' => $turn['content']];
        }
        $now = time();
        $requests = array_values(array_filter($_SESSION['assistant_requests'] ?? [], static fn($time) => $time > $now - 60));
        if (count($requests) >= 10) {
            header('Retry-After: 60');
            AuthController::reply('Espera un momento antes de enviar más consultas.', 429);
            return;
        }
        $requests[] = $now;
        $_SESSION['assistant_requests'] = $requests;
        session_write_close(); // La inferencia no bloquea la navegación ni las gestiones del cliente.
        try {
            $result = (new LocalAssistant())->respond(trim($message), $safeHistory);
            echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (Throwable $error) {
            error_log('Asistente local: servicio no disponible o respuesta inválida');
            AuthController::reply('Ahora mismo el asistente no está disponible. Puedes contactar con el taller en el 919 515 580.', 503);
        }
    }
}
