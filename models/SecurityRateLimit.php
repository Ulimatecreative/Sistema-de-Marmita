<?php
declare(strict_types=1);

final class SecurityRateLimit
{
    public function __construct(private PDO $db) {}

    public function allow(string $key, int $maxAttempts = 5, int $windowSeconds = 900): bool
    {
        $hash = hash('sha256', $key);
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT attempts, window_started_at FROM security_rate_limits WHERE bucket_key=:key FOR UPDATE');
            $stmt->execute(['key' => $hash]);
            $row = $stmt->fetch();
            if (!$row || time() - strtotime((string) $row['window_started_at']) >= $windowSeconds) {
                $this->db->prepare('INSERT INTO security_rate_limits(bucket_key, attempts, window_started_at) VALUES(:key, 1, NOW()) ON DUPLICATE KEY UPDATE attempts=1, window_started_at=NOW()')->execute(['key' => $hash]);
                $this->db->commit(); return true;
            }
            if ((int) $row['attempts'] >= $maxAttempts) { $this->db->commit(); return false; }
            $this->db->prepare('UPDATE security_rate_limits SET attempts=attempts+1 WHERE bucket_key=:key')->execute(['key' => $hash]);
            $this->db->commit(); return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack(); throw $e;
        }
    }
}
