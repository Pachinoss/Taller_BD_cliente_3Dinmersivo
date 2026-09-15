<?php
class Vehicle {
    private $conn;
    private $table = "vehiculos";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAll($userId) {
        $query = "SELECT * FROM " . $this->table . " WHERE usuario_id = :usuario_id";
        $stmt = $this->conn->prepare($query);
        $stmt->execute(['usuario_id' => $userId]);
        return $stmt;
    }

    public function findOwned($id, $userId) {
        $stmt = $this->conn->prepare('SELECT * FROM vehiculos WHERE id = ? AND usuario_id = ?');
        $stmt->execute([$id, $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function hasAny($userId): bool {
        $stmt = $this->conn->prepare('SELECT 1 FROM vehiculos WHERE usuario_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        return (bool) $stmt->fetchColumn();
    }

    public function create($userId, $data) {
        $stmt = $this->conn->prepare('INSERT INTO vehiculos (usuario_id, marca, modelo, matricula, km_actual) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$userId, $data['marca'], $data['modelo'], $data['matricula'], $data['km_actual']]);
    }

    public function update($id, $userId, $data) {
        $stmt = $this->conn->prepare('UPDATE vehiculos SET marca = ?, modelo = ?, matricula = ?, km_actual = ? WHERE id = ? AND usuario_id = ?');
        $stmt->execute([$data['marca'], $data['modelo'], $data['matricula'], $data['km_actual'], $id, $userId]);
    }

    public function delete($id, $userId) {
        // Conservar vehículos que tengan citas asociadas.
        $stmt = $this->conn->prepare('DELETE FROM vehiculos WHERE id = ? AND usuario_id = ? AND NOT EXISTS (SELECT 1 FROM citas WHERE vehiculo_id = ?)');
        $stmt->execute([$id, $userId, $id]);
        return $stmt->rowCount() === 1;
    }
}
