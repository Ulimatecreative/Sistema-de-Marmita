ALTER TABLE orders
    ADD COLUMN payment_method VARCHAR(50) NULL AFTER total,
    ADD COLUMN notes TEXT NULL AFTER payment_method,
    ADD INDEX idx_orders_payment_method (payment_method);
