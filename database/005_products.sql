ALTER TABLE products
    ADD COLUMN category VARCHAR(100) NOT NULL DEFAULT 'Sem categoria' AFTER price,
    ADD COLUMN specifications JSON NULL AFTER description,
    ADD INDEX idx_products_category (category);
