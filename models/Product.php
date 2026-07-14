<?php
declare(strict_types=1);

final class Product
{
    public function __construct(private PDO $db) {}
    public function all(string $search = '', int $limit = 20): array { $sql = 'SELECT * FROM products'; $params = []; if ($search !== '') { $sql .= ' WHERE name LIKE :name OR category LIKE :category'; $term = '%' . $search . '%'; $params = ['name' => $term, 'category' => $term]; } $sql .= ' ORDER BY active DESC, name ASC LIMIT ' . list_limit($limit); $stmt = $this->db->prepare($sql); $stmt->execute($params); return $stmt->fetchAll(); }
    public function find(int $id): ?array { $stmt = $this->db->prepare('SELECT * FROM products WHERE id=:id LIMIT 1'); $stmt->execute(['id'=>$id]); $product=$stmt->fetch(); if (!$product) return null; $product['specifications']=json_decode((string)($product['specifications']??'[]'),true)?:[]; return $product; }
    public function save(array $data, ?int $id = null): int { if ($id) { $sql='UPDATE products SET name=:name, price=:price, category=:category, active=:active, description=:description, specifications=:specifications, updated_at=NOW() WHERE id=:id'; $data['id']=$id; } else $sql='INSERT INTO products (name,price,category,active,description,specifications) VALUES (:name,:price,:category,:active,:description,:specifications)'; $stmt=$this->db->prepare($sql); $stmt->execute($data); return $id ?: (int)$this->db->lastInsertId(); }
    public function toggleActive(int $id): void { $this->db->prepare('UPDATE products SET active=IF(active=1,0,1), updated_at=NOW() WHERE id=:id')->execute(['id'=>$id]); }
    public function active(): array { $stmt=$this->db->query("SELECT id,name,price,category,specifications FROM products WHERE active=1 ORDER BY name"); $items=$stmt->fetchAll(); foreach($items as &$item)$item['specifications']=json_decode((string)($item['specifications']??'[]'),true)?:[]; return $items; }
}
