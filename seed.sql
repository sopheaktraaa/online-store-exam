-- Online Store sample data
-- Import schema.sql first, then this file, into a NEW empty database.
-- Import this file only once.
--
-- Demo accounts:
-- Admin:    username admin      password 12345678
-- Customer: username customer1  password 12345678
--
-- Passwords are hashed using PHP password_hash() and can be checked
-- by the project's password_verify() login code.
--
-- Product stock values below are the CURRENT stock values from the
-- source database. They already reflect the two historical orders.
-- Do not subtract order quantities from stock again.

USE online_store_exam;

-- Demo users. IDs 2 and 3 are retained because the existing orders
-- refer to customer1 as user_id = 3.
INSERT INTO users (id, name, password, role, created_at) VALUES
(2, 'admin', '$2y$12$JAFXcHLiBYgSsPVEeh6GIO/X9KwULO27K12M0K1aNa4UScHSIWEee', 'admin', '2026-11-30 18:37:09'),
(3, 'customer1', '$2y$12$JAFXcHLiBYgSsPVEeh6GIO/X9KwULO27K12M0K1aNa4UScHSIWEee', 'user', '2026-12-07 19:29:25');

-- Existing categories (IDs intentionally retained).
INSERT INTO categories (id, name, created_at) VALUES
(1, 'Electronics', '2026-11-30 18:37:45'),
(2, 'Household',   '2026-11-30 18:41:24'),
(4, 'Bathroom',    '2026-12-08 18:21:43'),
(5, 'Living Room', '2026-12-08 18:22:24'),
(6, 'Kitchen',     '2026-12-08 18:23:07'),
(7, 'Fun',         '2026-12-08 18:24:12');

-- Existing products and exact image paths from the database.
INSERT INTO products
(id, category_id, pricein, name, description, pricesale, stock, image, created_at)
VALUES
(1, 1, 900.00, 'Macbook Pro M5',
 'The best laptop, buy it now. Use it now.',
 1600.00, 4, 'images/product_6b0d7940d21988.92596302.png',
 '2026-11-30 18:38:22'),

(2, 2, 20.00, 'Living Room Carpet',
 'World''s softest carpet. Beige variant.',
 55.00, 8, 'images/1796038914_carpet.avif',
 '2026-11-30 18:41:54'),

(6, 4, 10.00, 'Very black shower head',
 'A very very black shower head for your bathroom',
 100.00, 10, 'images/1796728935_Black showerhead.png.webp',
 '2026-12-08 18:22:15'),

(7, 5, 500.00, 'The best mattress',
 'Sleep on it, fix your back! Guarantee 1%.',
 1000.00, 5, 'images/1796728978_mattress.webp',
 '2026-12-08 18:22:59'),

(8, 6, 5.00, 'Spice Rack',
 'Its a normal spice rack. Buy it or not.',
 200.00, 9, 'images/1796729020_Spicerack.webp',
 '2026-12-08 18:23:40'),

(9, 7, 2000.00, 'Tank',
 'Buy this tank for your kid, use around neighborhood. Super friendly.',
 100000.00, 8, 'images/1796729116_Leopard-1A5-3.png.webp',
 '2026-12-08 18:25:16');

-- product_images was empty in the source database, so no rows are inserted.

-- Existing customer orders.
INSERT INTO orders (id, user_id, total, status, created_at) VALUES
(1, 3, 1710.00, 'pending', '2026-12-07 19:30:17'),
(2, 3, 100200.00, 'pending', '2026-12-08 18:25:52');

-- Existing order line items.
INSERT INTO order_items (id, order_id, product_id, quantity, price) VALUES
(1, 1, 1, 1, 1600.00),
(2, 1, 2, 2, 55.00),
(3, 2, 8, 1, 200.00),
(4, 2, 9, 1, 100000.00);
