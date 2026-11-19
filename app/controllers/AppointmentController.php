<?php
class AppointmentController {
    public function index() {
        $appointments = (new Appointment((new Database())->getConnection()))->forUser((int) $_SESSION['user_id']);
        $services = AppointmentService::options();
        foreach ($appointments as &$appointment) {
            $appointment['servicio_nombre'] = AppointmentService::label($appointment['servicio']);
        }
        unset($appointment);
        echo json_encode($appointments);
    }

    public function create() {
        $data = AuthController::input();
        if ($data === null) return;
        $services = AppointmentService::selection($data['servicios'] ?? $data['servicio'] ?? null);
        $date = is_string($data['fecha'] ?? null) ? DateTimeImmutable::createFromFormat('!Y-m-d', $data['fecha']) : false;
        $time = $data['hora'] ?? null;
        $vehicle = filter_var($data['vehiculo_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$date || $date->format('Y-m-d') !== $data['fecha'] || !is_string($time) || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $time) || !$vehicle || $services === null) {
            AuthController::reply('Selecciona vehículo, fecha, hora y servicio válidos', 422);
            return;
        }
        if (!AppointmentSchedule::accepts($date, $time, AppointmentService::totalDuration($services))) {
            AuthController::reply('Elige un turno laborable en el que quepan todos los servicios antes del cierre.', 422);
            return;
        }
        $reprogramming = AppointmentService::isReprogramming($services);
        if ($reprogramming && ($data['aviso_reprogramacion_aceptado'] ?? null) !== true) {
            AuthController::reply('Debes aceptar el aviso de reprogramación antes de enviar la solicitud.', 422);
            return;
        }
        if (new DateTimeImmutable($data['fecha'] . ' ' . $time) <= new DateTimeImmutable()) {
            AuthController::reply('Selecciona una fecha y hora futuras', 422);
            return;
        }
        $description = $data['descripcion'] ?? '';
        if (!is_string($description) || mb_strlen($description) > 2000 || (in_array('otro', $services, true) && trim($description) === '')) {
            AuthController::reply('Describe el problema (máximo 2000 caracteres)', 422);
            return;
        }
        $latitude = $data['latitud'] ?? null;
        $longitude = $data['longitud'] ?? null;
        if ($latitude !== null || $longitude !== null) {
            if (!is_numeric($latitude) || !is_numeric($longitude) || !is_finite((float) $latitude) || !is_finite((float) $longitude) || abs((float) $latitude) > 90 || abs((float) $longitude) > 180) {
                AuthController::reply('Ubicación inválida. Quita la ubicación o vuelve a solicitarla.', 422);
                return;
            }
            $latitude = (float) $latitude;
            $longitude = (float) $longitude;
        }
        $db = (new Database())->getConnection();
        if (!(new Vehicle($db))->findOwned($vehicle, $_SESSION['user_id'])) {
            AuthController::reply('Selecciona uno de tus vehículos', 403);
            return;
        }
        try {
            (new Appointment($db))->create($_SESSION['user_id'], $vehicle, $data['fecha'] . ' ' . $time . ':00', implode(',', $services), trim($description), $latitude, $longitude, $reprogramming);
        } catch (DomainException $error) { AuthController::reply($error->getMessage(), 409); return; }
        AuthController::reply('Solicitud enviada. El taller debe confirmar la cita.', 201);
    }

    public function cancelOwned() { $this->changeOwned(false); }
    public function deleteOwned() { $this->changeOwned(true); }

    private function changeOwned(bool $delete): void {
        $data = AuthController::input();
        if ($data === null) return;
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            AuthController::reply('Selecciona una cita válida', 422);
            return;
        }
        $model = new Appointment((new Database())->getConnection());
        $changed = $delete ? $model->deleteOwned($id, (int) $_SESSION['user_id']) : $model->cancelOwned($id, (int) $_SESSION['user_id']);
        AuthController::reply($changed ? ($delete ? 'Cita eliminada' : 'Cita cancelada') : 'La cita no está disponible para esta acción. Actualiza tus citas.', $changed ? 200 : 409);
    }

    public function deleteByAdmin(): void {
        $data = AuthController::input();
        if ($data === null) return;
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            AuthController::reply('Selecciona una cita válida', 422);
            return;
        }
        $deleted = (new Appointment((new Database())->getConnection()))->deleteByAdmin((int) $id);
        AuthController::reply($deleted ? 'Cita borrada definitivamente' : 'Solo puedes borrar citas canceladas por la administración', $deleted ? 200 : 409);
    }

    public function updateStatus() {
        $data = AuthController::input();
        if ($data === null) return;
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            AuthController::reply('Selecciona una cita válida', 422);
            return;
        }
        $action = $data['action'] ?? 'cancel';
        if (!in_array($action, ['confirm', 'cancel'], true)) {
            AuthController::reply('Acción de cita no válida', 422);
            return;
        }
        $model = new Appointment((new Database())->getConnection());
        try {
            $changed = $action === 'confirm' ? $model->confirmByAdmin((int) $id) : $model->cancelByAdmin((int) $id);
        } catch (DomainException $error) { AuthController::reply($error->getMessage(), 409); return; }
        AuthController::reply(
            $changed ? ($action === 'confirm' ? 'Cita confirmada correctamente' : 'Cita cancelada correctamente') : 'La cita ya no admite esta acción. Actualiza el panel.',
            $changed ? 200 : 409
        );
    }
}
