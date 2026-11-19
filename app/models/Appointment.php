<?php
require_once __DIR__ . '/WorkshopAgenda.php';
class Appointment {
    private PDO $conn;

    public function __construct(PDO $db) {
        $this->conn = $db;
    }

    public function create(int $userId, int $vehicleId, string $dateTime, string $service, string $description = '', ?float $latitude = null, ?float $longitude = null, bool $reprogrammingAccepted = false): void {
        $this->conn->beginTransaction();
        try {
            $vehicle = $this->conn->prepare('SELECT id FROM vehiculos WHERE id = ? AND usuario_id = ? AND archivado_en IS NULL' . WorkshopAgenda::lockSuffix($this->conn));
            $vehicle->execute([$vehicleId, $userId]);
            if (!$vehicle->fetchColumn()) throw new DomainException('El vehículo ya no está disponible. Actualiza tu garaje.');
            $stmt = $this->conn->prepare("INSERT INTO citas (usuario_id, vehiculo_id, fecha_cita, servicio, descripcion, latitud, longitud, aviso_reprogramacion_aceptado_en, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pendiente')");
            $stmt->execute([$userId, $vehicleId, $dateTime, $service, $description, $latitude, $longitude, $reprogrammingAccepted ? date('Y-m-d H:i:s') : null]);
            $this->conn->commit();
        } catch (Throwable $error) {
            if ($this->conn->inTransaction()) $this->conn->rollBack();
            throw $error;
        }
    }

    public function forAdmin(): array {
        $stmt = $this->conn->query(
            'SELECT c.id, c.fecha_cita, c.servicio, c.descripcion, c.latitud, c.longitud, c.aviso_reprogramacion_aceptado_en, c.estado, c.cancelada_por,
                    u.nombre, u.telefono, u.email,
                    COALESCE(NULLIF(u.foto_perfil_url, \'\'),
                        (SELECT JSON_UNQUOTE(JSON_EXTRACT(vp.fotos_urls, \'$[0]\')) FROM vehiculos vp
                         WHERE vp.usuario_id = u.id AND JSON_LENGTH(vp.fotos_urls) > 0 ORDER BY vp.id ASC LIMIT 1)) AS foto_perfil_url,
                    v.id AS vehiculo_id, v.archivado_en AS vehiculo_archivado_en, v.marca, v.modelo, v.matricula, v.km_actual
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
                    v.archivado_en AS vehiculo_archivado_en, v.marca, v.modelo, v.matricula, v.km_actual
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
        $this->conn->beginTransaction();
        try {
            WorkshopAgenda::lock($this->conn);
            $stmt = $this->conn->prepare("SELECT c.* FROM citas c INNER JOIN vehiculos v ON v.id = c.vehiculo_id AND v.usuario_id = c.usuario_id
                WHERE c.id = ? AND c.estado = 'pendiente' AND c.fecha_cita > ? AND v.archivado_en IS NULL" . WorkshopAgenda::lockSuffix($this->conn));
            $stmt->execute([$id, (new DateTimeImmutable())->format('Y-m-d H:i:s')]);
            $candidate = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$candidate) { $this->conn->rollBack(); return false; }
            $end = (new DateTimeImmutable($candidate['fecha_cita']))->modify('+' . WorkshopAgenda::duration((string) $candidate['servicio']) . ' minutes');
            $stmt = $this->conn->prepare("SELECT fecha_cita, servicio FROM citas WHERE estado = 'confirmada' AND fecha_cita < ?" . WorkshopAgenda::lockSuffix($this->conn));
            $stmt->execute([$end->format('Y-m-d H:i:s')]);
            if (!WorkshopAgenda::fits($candidate['fecha_cita'], (string) $candidate['servicio'], $stmt->fetchAll(PDO::FETCH_ASSOC))) {
                $this->conn->rollBack();
                throw new DomainException('No se puede confirmar: el taller ya tiene ocupada esa franja. Selecciona otra hora o cancela la cita que la ocupa.');
            }
            $stmt = $this->conn->prepare("UPDATE citas SET estado = 'confirmada', recordatorio_enviado = 0 WHERE id = ? AND estado = 'pendiente'");
            $stmt->execute([$id]);
            $changed = $stmt->rowCount() === 1;
            $this->conn->commit();
            return $changed;
        } catch (Throwable $error) {
            if ($this->conn->inTransaction()) $this->conn->rollBack();
            throw $error;
        }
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
