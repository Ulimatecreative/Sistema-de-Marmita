<?php
declare(strict_types=1);

final class Client
{
    public function __construct(private PDO $db) {}

    public function all(string $search = '', int $limit = 20): array
    {
        $sql = 'SELECT * FROM clients WHERE active = 1'; $params = [];
        if ($search !== '') {
            $sql .= ' AND (name LIKE :search_name OR phone LIKE :search_phone OR whatsapp LIKE :search_whatsapp OR cpf LIKE :search_cpf OR email LIKE :search_email)';
            $term = '%' . $search . '%'; $params = ['search_name' => $term, 'search_phone' => $term, 'search_whatsapp' => $term, 'search_cpf' => $term, 'search_email' => $term];
        }
        $sql .= ' ORDER BY created_at DESC, id DESC LIMIT ' . list_limit($limit);
        $stmt = $this->db->prepare($sql); $stmt->execute($params); return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM clients WHERE id = :id AND active = 1 LIMIT 1');
        $stmt->execute(['id' => $id]); return $stmt->fetch() ?: null;
    }

    public function save(array $data, ?int $id = null): int
    {
        if ($id) {
            $data['id'] = $id;
            $sql = 'UPDATE clients SET name=:name, phone=:phone, whatsapp=:whatsapp, cpf=:cpf, address=:address, number=:number, complement=:complement, neighborhood=:neighborhood, city=:city, zip_code=:zip_code, notes=:notes, updated_at=NOW() WHERE id=:id AND active=1';
        } else {
            $sql = 'INSERT INTO clients (name, phone, whatsapp, cpf, address, number, complement, neighborhood, city, zip_code, notes) VALUES (:name, :phone, :whatsapp, :cpf, :address, :number, :complement, :neighborhood, :city, :zip_code, :notes)';
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'name' => $data['name'], 'phone' => $data['phone'], 'whatsapp' => $data['whatsapp'], 'cpf' => $data['cpf'],
            'address' => $data['address'], 'number' => $data['number'], 'complement' => $data['complement'],
            'neighborhood' => $data['neighborhood'], 'city' => $data['city'], 'zip_code' => $data['zip_code'], 'notes' => $data['notes'],
            ...($id ? ['id' => $id] : []),
        ]);
        return $id ?: (int) $this->db->lastInsertId();
    }

    public function deactivate(int $id): void { $this->db->prepare('UPDATE clients SET active=0, updated_at=NOW() WHERE id=:id')->execute(['id' => $id]); }

    public function summary(int $id): array
    {
        $stmt = $this->db->prepare("SELECT COALESCE(SUM(total), 0) AS total_spent, COUNT(*) AS order_count, AVG(total) AS average_ticket, MAX(created_at) AS last_purchase, MIN(created_at) AS first_purchase, MAX(total) AS largest_purchase FROM orders WHERE client_id = :client_id AND status <> 'cancelled'");
        $stmt->execute(['client_id' => $id]); return $stmt->fetch() ?: [];
    }

    public function orderHistory(int $id, int $limit = 20): array
    {
        $stmt = $this->db->prepare('SELECT id, created_at, total, payment_method, status, notes FROM orders WHERE client_id = :client_id ORDER BY created_at DESC, id DESC LIMIT ' . list_limit($limit));
        $stmt->execute(['client_id' => $id]); return $stmt->fetchAll();
    }

    public function search(string $term): array
    {
        $stmt = $this->db->prepare('SELECT id, name, phone, whatsapp, address, number, complement, neighborhood, city, zip_code FROM clients WHERE active=1 AND name LIKE :term ORDER BY name LIMIT 10');
        $stmt->execute(['term' => '%' . $term . '%']); $clients = $stmt->fetchAll();
        foreach ($clients as &$client) { $last = $this->db->prepare("SELECT total, created_at FROM orders WHERE client_id=:client_id AND status <> 'cancelled' ORDER BY created_at DESC, id DESC LIMIT 1"); $last->execute(['client_id' => $client['id']]); $client['last_purchase'] = $last->fetch() ?: null; }
        return $clients;
    }
}
