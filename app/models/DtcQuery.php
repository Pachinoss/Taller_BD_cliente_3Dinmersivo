<?php
class DtcQuery {
    public function __construct(private PDO $conn) {}

    public function record(int $userId, string $code, ?int $vehicleId = null): void {
        $stmt = $this->conn->prepare(
            'INSERT INTO consultas_dtc (usuario_id, codigo, consultado_en, vehiculo_id)
             VALUES (?, ?, CURRENT_TIMESTAMP, ?)
             ON DUPLICATE KEY UPDATE consultado_en = CURRENT_TIMESTAMP, vehiculo_id = ?'
        );
        $stmt->execute([$userId, $code, $vehicleId, $vehicleId]);
    }

    public function forAdmin(): array {
        $stmt = $this->conn->query(
            "SELECT q.id, q.usuario_id, q.codigo, q.consultado_en,
                    u.nombre, u.telefono, u.email,
                    dv.marca AS dtc_marca, dv.modelo AS dtc_modelo, dv.matricula AS dtc_matricula
             FROM consultas_dtc q
             INNER JOIN usuarios u ON u.id = q.usuario_id
             LEFT JOIN vehiculos dv ON dv.id = q.vehiculo_id AND dv.usuario_id = u.id
             ORDER BY q.consultado_en DESC, q.id DESC"
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) return [];
        $vehicles = $this->conn->query("SELECT usuario_id,
            GROUP_CONCAT(CONCAT_WS(' ', marca, modelo, CONCAT('(', matricula, ')')) SEPARATOR ' · ')
            FROM vehiculos GROUP BY usuario_id")->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach ($rows as &$row) $row['vehiculos'] = $vehicles[$row['usuario_id']] ?? null;
        unset($row);
        return $rows;
    }

    public function delete(int $id): bool {
        $stmt = $this->conn->prepare('DELETE FROM consultas_dtc WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }
}
