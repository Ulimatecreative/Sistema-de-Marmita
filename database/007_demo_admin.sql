INSERT INTO admin_users (name, email, password_hash, role, active)
VALUES ('Administrador Demo', 'admin@demo.local', '$2y$10$9FCjEh.5oFVfjjrJJi3S3u4D17HRuObrfKWST2fSeKOqnSPtByWyi', 'admin', 1)
ON DUPLICATE KEY UPDATE name=VALUES(name), password_hash=VALUES(password_hash), role='admin', active=1;
