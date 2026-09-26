<?php
class PasswordReset {
    public function __construct(private PDO $conn) {}

    public function create(int $userId, string $token): void {
        $this->conn->prepare('DELETE FROM password_resets WHERE usuario_id = ?')->execute([$userId]);
        $stmt = $this->conn->prepare('INSERT INTO password_resets (usuario_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))');
        $stmt->execute([$userId, hash('sha256', $token)]);
    }

    public function revoke(int $userId): void {
        $this->conn->prepare('DELETE FROM password_resets WHERE usuario_id = ?')->execute([$userId]);
    }

    public function reset(string $token, string $password): bool {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return false;
        $hash = hash('sha256', $token);
        $this->conn->beginTransaction();
        try {
            $stmt = $this->conn->prepare('SELECT usuario_id FROM password_resets WHERE token_hash = ? AND expires_at > NOW() FOR UPDATE');
            $stmt->execute([$hash]);
            $userId = $stmt->fetchColumn();
            if (!$userId) {
                $this->conn->rollBack();
                return false;
            }
            $this->conn->prepare('UPDATE usuarios SET password = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_BCRYPT), $userId]);
            $this->conn->prepare('DELETE FROM password_resets WHERE usuario_id = ?')->execute([$userId]);
            $this->conn->commit();
            return true;
        } catch (Throwable $error) {
            $this->conn->rollBack();
            throw $error;
        }
    }
}
