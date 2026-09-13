<?php
class Appointment {
    private PDO $conn;

    public function __construct(PDO $db) {
        $this->conn = $db;
    }

    public function create(int $userId, int $vehicleId, string $dateTime, string $service, string $description = '', ?float $latitude = null, ?float $longitude = null): void {
        $stmt = $this->conn->prepare("INSERT INTO citas (usuario_id, vehiculo_id, fecha_cita, servicio, descripcion, latitud, longitud, estado) VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente')");
        $stmt->execute([$userId, $vehicleId, $dateTime, $service, $description, $latitude, $longitude]);
    }
}
