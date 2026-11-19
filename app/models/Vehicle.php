<?php
require_once __DIR__ . '/WorkshopAgenda.php';
class Vehicle {
    private $conn;
    private $table = "vehiculos";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAll($userId) {
        $query = "SELECT * FROM " . $this->table . " WHERE usuario_id = :usuario_id AND archivado_en IS NULL ORDER BY id ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute(['usuario_id' => $userId]);
        return $stmt;
    }

    public function findOwned($id, $userId) {
        $stmt = $this->conn->prepare('SELECT * FROM vehiculos WHERE id = ? AND usuario_id = ? AND archivado_en IS NULL');
        $stmt->execute([$id, $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function hasAny($userId): bool {
        $stmt = $this->conn->prepare('SELECT 1 FROM vehiculos WHERE usuario_id = ? AND archivado_en IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        return (bool) $stmt->fetchColumn();
    }

    public function photosForUser(int $userId): array {
        // Las fotos de vehículos archivados siguen perteneciendo al mismo cliente.
        $stmt = $this->conn->prepare('SELECT fotos_urls FROM vehiculos WHERE usuario_id = ? ORDER BY id ASC');
        $stmt->execute([$userId]);
        $photos = [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $stored) {
            $urls = json_decode($stored ?? '[]', true);
            if (is_array($urls)) foreach ($urls as $url) if (is_string($url) && $url !== '') $photos[] = $url;
        }
        return array_values(array_unique($photos));
    }

    public function forAdminContact(): array {
        return $this->conn->query(
            'SELECT v.id, v.marca, v.modelo, v.matricula, u.nombre, u.email
             FROM vehiculos v INNER JOIN usuarios u ON u.id = v.usuario_id
             ORDER BY u.nombre, v.marca, v.modelo, v.id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findForAdminContact(int $id): ?array {
        $stmt = $this->conn->prepare(
            'SELECT v.id, v.marca, v.modelo, v.matricula, u.nombre, u.email
             FROM vehiculos v INNER JOIN usuarios u ON u.id = v.usuario_id
             WHERE v.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function create($userId, $data) {
        $stmt = $this->conn->prepare('INSERT INTO vehiculos (usuario_id, marca, modelo, matricula, km_actual, fotos_urls) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$userId, $data['marca'], $data['modelo'], $data['matricula'], $data['km_actual'], json_encode($data['fotos_urls'] ?? [])]);
    }

    public function update($id, $userId, $data) {
        $stmt = $this->conn->prepare('UPDATE vehiculos SET marca = ?, modelo = ?, matricula = ?, km_actual = ?, fotos_urls = ? WHERE id = ? AND usuario_id = ? AND archivado_en IS NULL');
        $stmt->execute([$data['marca'], $data['modelo'], $data['matricula'], $data['km_actual'], json_encode($data['fotos_urls'] ?? []), $id, $userId]);
    }

    public function delete($id, $userId) {
        $this->conn->beginTransaction();
        try {
            WorkshopAgenda::lock($this->conn);
            $lock = $this->conn->prepare('SELECT id FROM vehiculos WHERE id = ? AND usuario_id = ? AND archivado_en IS NULL' . WorkshopAgenda::lockSuffix($this->conn));
            $lock->execute([$id, $userId]);
            if (!$lock->fetchColumn()) {
                $this->conn->rollBack();
                return false;
            }
            $pending = $this->conn->prepare("SELECT fecha_cita, servicio, estado FROM citas WHERE vehiculo_id = ? AND usuario_id = ? AND estado IN ('pendiente','confirmada')" . WorkshopAgenda::lockSuffix($this->conn));
            $pending->execute([$id, $userId]);
            $now = new DateTimeImmutable();
            foreach ($pending->fetchAll(PDO::FETCH_ASSOC) as $appointment) {
                $start = new DateTimeImmutable($appointment['fecha_cita']);
                $end = $start->modify('+' . WorkshopAgenda::duration((string) $appointment['servicio']) . ' minutes');
                if ($start >= $now || ($appointment['estado'] === 'confirmada' && $end > $now)) {
                    throw new DomainException('No puedes archivar este vehículo mientras tenga una cita futura pendiente o confirmada, o un trabajo confirmado todavía en curso. Contacta con el taller o cancela la cita antes.');
                }
            }
            $stmt = $this->conn->prepare('UPDATE vehiculos SET archivado_en = CURRENT_TIMESTAMP WHERE id = ? AND usuario_id = ? AND archivado_en IS NULL');
            $stmt->execute([$id, $userId]);
            $this->conn->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->conn->inTransaction()) $this->conn->rollBack();
            throw $error;
        }
    }
}
