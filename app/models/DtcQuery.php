<?php
class DtcQuery {
    public function __construct(private PDO $conn) {}

    public function record(int $userId, string $code): void {
        $stmt = $this->conn->prepare(
            'INSERT INTO consultas_dtc (usuario_id, codigo, consultado_en)
             VALUES (?, ?, CURRENT_TIMESTAMP)
             ON DUPLICATE KEY UPDATE consultado_en = CURRENT_TIMESTAMP'
        );
        $stmt->execute([$userId, $code]);
    }

    public function forAdmin(): array {
        $stmt = $this->conn->query(
            "SELECT q.id, q.codigo, q.consultado_en,
                    u.nombre, u.telefono, u.email,
                    (SELECT GROUP_CONCAT(CONCAT_WS(' ', v.marca, v.modelo, CONCAT('(', v.matricula, ')')) SEPARATOR ' · ')
                     FROM vehiculos v WHERE v.usuario_id = u.id) AS vehiculos
             FROM consultas_dtc q
             INNER JOIN usuarios u ON u.id = q.usuario_id
             ORDER BY q.consultado_en DESC, q.id DESC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete(int $id): bool {
        $stmt = $this->conn->prepare('DELETE FROM consultas_dtc WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }
}
