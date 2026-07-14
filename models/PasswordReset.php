<?php
declare(strict_types=1);

final class PasswordReset
{
    public function __construct(private PDO $db) {}

    public function create(int $adminId, string $token): void
    {
        $this->db->prepare('UPDATE password_resets SET used_at = NOW() WHERE admin_user_id = :id AND used_at IS NULL')->execute(['id' => $adminId]);
        $stmt = $this->db->prepare('INSERT INTO password_resets (admin_user_id, token_hash, expires_at) VALUES (:id, :token, DATE_ADD(NOW(), INTERVAL 60 MINUTE))');
        $stmt->execute(['id' => $adminId, 'token' => hash('sha256', $token)]);
    }

    public function findValid(string $token): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM password_resets WHERE token_hash = :token AND used_at IS NULL AND expires_at > NOW() LIMIT 1');
        $stmt->execute(['token' => hash('sha256', $token)]);
        return $stmt->fetch() ?: null;
    }

    public function consume(int $id): void { $this->db->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = :id')->execute(['id' => $id]); }
}
