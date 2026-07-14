<?php
declare(strict_types=1);

final class AccessLog
{
    public function __construct(private PDO $db) {}

    public function record(?int $adminId, string $event, ?string $email = null): void
    {
        $stmt = $this->db->prepare('INSERT INTO access_logs (admin_user_id, email, event, ip_address, user_agent) VALUES (:admin_id, :email, :event, :ip, :agent)');
        $stmt->execute([
            'admin_id' => $adminId, 'email' => $email, 'event' => $event,
            'ip' => substr($_SERVER['REMOTE_ADDR'] ?? 'unknown', 0, 45),
            'agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
        ]);
    }
}
