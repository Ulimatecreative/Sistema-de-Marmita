ALTER TABLE order_items
    ADD COLUMN specifications JSON NULL AFTER subtotal;
