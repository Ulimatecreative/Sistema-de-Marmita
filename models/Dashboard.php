<?php
declare(strict_types=1);

final class Dashboard
{
    public function __construct(private PDO $db) {}

    private function scalar(string $sql, array $params = []): int|float
    {
        $stmt = $this->db->prepare($sql); $stmt->execute($params);
        $value = $stmt->fetchColumn();
        if ($value === false || $value === null || $value === '') return 0;
        return str_contains((string) $value, '.') ? (float) $value : (int) $value;
    }

    public function metrics(): array
    {
        return [
            'orders_today' => (int) $this->scalar("SELECT COUNT(*) FROM orders WHERE created_at >= CURDATE() AND created_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)"),
            'orders_month' => (int) $this->scalar("SELECT COUNT(*) FROM orders WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND created_at < DATE_ADD(LAST_DAY(CURDATE()), INTERVAL 1 DAY)"),
            'clients' => (int) $this->scalar('SELECT COUNT(*) FROM clients'),
            'sales_today' => (float) $this->scalar("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status <> 'cancelled' AND created_at >= CURDATE() AND created_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)"),
            'sales_month' => (float) $this->scalar("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status <> 'cancelled' AND created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND created_at < DATE_ADD(LAST_DAY(CURDATE()), INTERVAL 1 DAY)"),
            'delivered' => (int) $this->scalar("SELECT COUNT(*) FROM orders WHERE status = 'delivered'"),
            'open' => (int) $this->scalar("SELECT COUNT(*) FROM orders WHERE status IN ('open', 'preparing', 'ready', 'out_for_delivery')"),
            'cancelled' => (int) $this->scalar("SELECT COUNT(*) FROM orders WHERE status = 'cancelled'"),
        ];
    }

    public function salesByDay(): array
    {
        $stmt = $this->db->prepare("SELECT DAY(created_at) AS day, COALESCE(SUM(total), 0) AS total FROM orders WHERE status <> 'cancelled' AND created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND created_at < DATE_ADD(LAST_DAY(CURDATE()), INTERVAL 1 DAY) GROUP BY DAY(created_at) ORDER BY day");
        $stmt->execute(); return $stmt->fetchAll();
    }

    public function newClientsByDay(): array
    {
        $stmt = $this->db->prepare("SELECT DAY(created_at) AS day, COUNT(*) AS total FROM clients WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND created_at < DATE_ADD(LAST_DAY(CURDATE()), INTERVAL 1 DAY) GROUP BY DAY(created_at) ORDER BY day");
        $stmt->execute(); return $stmt->fetchAll();
    }

    public function productsSold(): array
    {
        $stmt = $this->db->prepare("SELECT p.name, COALESCE(SUM(oi.quantity), 0) AS quantity FROM order_items oi INNER JOIN orders o ON o.id = oi.order_id INNER JOIN products p ON p.id = oi.product_id WHERE o.status <> 'cancelled' AND o.created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND o.created_at < DATE_ADD(LAST_DAY(CURDATE()), INTERVAL 1 DAY) GROUP BY p.id, p.name ORDER BY quantity DESC LIMIT 10");
        $stmt->execute(); return $stmt->fetchAll();
    }
}
