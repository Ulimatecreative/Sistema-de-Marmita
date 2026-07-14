ALTER TABLE clients
    ADD COLUMN whatsapp VARCHAR(30) NULL AFTER phone,
    ADD COLUMN cpf VARCHAR(14) NULL AFTER whatsapp,
    ADD COLUMN address VARCHAR(190) NULL AFTER cpf,
    ADD COLUMN number VARCHAR(20) NULL AFTER address,
    ADD COLUMN complement VARCHAR(100) NULL AFTER number,
    ADD COLUMN neighborhood VARCHAR(100) NULL AFTER complement,
    ADD COLUMN city VARCHAR(100) NULL AFTER neighborhood,
    ADD COLUMN zip_code VARCHAR(9) NULL AFTER city,
    ADD COLUMN notes TEXT NULL AFTER zip_code,
    ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1 AFTER notes,
    ADD INDEX idx_clients_cpf (cpf),
    ADD INDEX idx_clients_active (active);
