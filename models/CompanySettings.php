<?php
declare(strict_types=1);
final class CompanySettings
{
    public function __construct(private PDO $db) {}
    public function get(): array { $stmt=$this->db->query('SELECT * FROM company_settings WHERE id=1 LIMIT 1'); return $stmt->fetch()?:['id'=>1,'company_name'=>APP_NAME,'logo_path'=>null,'phone'=>null,'email'=>null,'address'=>null]; }
    public function save(array $data): void { $stmt=$this->db->prepare('UPDATE company_settings SET company_name=:company_name,logo_path=:logo_path,phone=:phone,email=:email,address=:address WHERE id=1');$stmt->execute($data); }
}
