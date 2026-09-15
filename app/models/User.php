<?php
class User {
    private $conn;
    private $table = "usuarios";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function findByEmail($email) {
        $stmt = $this->conn->prepare('SELECT id, nombre, telefono, email, password FROM usuarios WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findById($id) {
        $stmt = $this->conn->prepare('SELECT id, nombre, telefono, email FROM usuarios WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function register($nombre, $telefono, $email, $password) {
        $query = "INSERT INTO " . $this->table . " (nombre, telefono, email, password) VALUES (:nombre, :telefono, :email, :password)";
        $stmt = $this->conn->prepare($query);
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        return $stmt->execute([
            'nombre' => $nombre, 
            'telefono' => $telefono, 
            'email' => $email, 
            'password' => $passwordHash
        ]);
    }

    public function updateProfile($id, $nombre, $telefono, $email) {
        $stmt = $this->conn->prepare('UPDATE usuarios SET nombre = :nombre, telefono = :telefono, email = :email WHERE id = :id');
        return $stmt->execute(['id' => $id, 'nombre' => $nombre, 'telefono' => $telefono, 'email' => $email]);
    }
}
