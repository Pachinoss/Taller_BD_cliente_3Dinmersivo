<?php
class Appointment {
    private PDO $conn;

    public function __construct(PDO $db) {
        $this->conn = $db;
    }

    public function create(int $userId, int $vehicleId, string $dateTime, string $service, string $description = '', ?float $latitude = null, ?float $longitude = null, bool $reprogrammingAccepted = false): void {
        $stmt = $this->conn->prepare("INSERT INTO citas (usuario_id, vehiculo_id, fecha_cita, servicio, descripcion, latitud, longitud, aviso_reprogramacion_aceptado_en, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pendiente')");
        $stmt->execute([$userId, $vehicleId, $dateTime, $service, $description, $latitude, $longitude, $reprogrammingAccepted ? date('Y-m-d H:i:s') : null]);
    }

    public function forAdmin(): array {
        $stmt = $this->conn->query(
            'SELECT c.id, c.fecha_cita, c.servicio, c.descripcion, c.latitud, c.longitud, c.aviso_reprogramacion_aceptado_en, c.estado, c.cancelada_por,
                    u.nombre, u.telefono, u.email,
                    v.marca, v.modelo, v.matricula, v.km_actual
             FROM citas c
             INNER JOIN usuarios u ON u.id = c.usuario_id
             INNER JOIN vehiculos v ON v.id = c.vehiculo_id AND v.usuario_id = u.id
             ORDER BY c.fecha_cita ASC, c.id DESC'
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function forUser(int $userId): array {
        $stmt = $this->conn->prepare(
            'SELECT c.id, c.fecha_cita, c.servicio, c.descripcion, c.estado,
                    v.marca, v.modelo, v.matricula, v.km_actual
             FROM citas c
             INNER JOIN vehiculos v ON v.id = c.vehiculo_id AND v.usuario_id = c.usuario_id
             WHERE c.usuario_id = ?
             ORDER BY c.fecha_cita DESC, c.id DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function cancelByAdmin(int $id): bool {
        $stmt = $this->conn->prepare("UPDATE citas SET estado = 'cancelada', cancelada_por = 'admin' WHERE id = ? AND estado IN ('pendiente', 'confirmada')");
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }

    public function confirmByAdmin(int $id): bool {
        $stmt = $this->conn->prepare("UPDATE citas SET estado = 'confirmada', recordatorio_enviado = 0 WHERE id = ? AND estado = 'pendiente' AND fecha_cita > CURRENT_TIMESTAMP");
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }

    public function deleteByAdmin(int $id): bool {
        $stmt = $this->conn->prepare("DELETE FROM citas WHERE id = ? AND estado = 'cancelada' AND cancelada_por = 'admin'");
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }

    public function cancelOwned(int $id, int $userId): bool {
        $stmt = $this->conn->prepare("UPDATE citas SET estado = 'cancelada', cancelada_por = 'cliente' WHERE id = ? AND usuario_id = ? AND estado IN ('pendiente', 'confirmada')");
        $stmt->execute([$id, $userId]);
        return $stmt->rowCount() === 1;
    }

    public function deleteOwned(int $id, int $userId): bool {
        $stmt = $this->conn->prepare("DELETE FROM citas WHERE id = ? AND usuario_id = ? AND estado = 'cancelada'");
        $stmt->execute([$id, $userId]);
        return $stmt->rowCount() === 1;
    }

    public function dueForReminder(string $start, string $end): array {
        $stmt = $this->conn->prepare(
            "SELECT c.id, c.fecha_cita, c.servicio, u.nombre, u.email, v.marca, v.modelo, v.matricula
             FROM citas c
             INNER JOIN usuarios u ON u.id = c.usuario_id
             INNER JOIN vehiculos v ON v.id = c.vehiculo_id AND v.usuario_id = u.id
             WHERE c.estado = 'confirmada' AND c.recordatorio_enviado = 0
               AND c.fecha_cita >= ? AND c.fecha_cita < ?
             ORDER BY c.fecha_cita"
        );
        $stmt->execute([$start, $end]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markReminderSent(int $id): void {
        $stmt = $this->conn->prepare('UPDATE citas SET recordatorio_enviado = 1 WHERE id = ?');
        $stmt->execute([$id]);
    }
}
