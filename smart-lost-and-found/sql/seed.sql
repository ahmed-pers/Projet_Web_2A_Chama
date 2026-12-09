USE lost_and_found;

INSERT INTO USERS (user_id, full_name, email, password_hash, role) VALUES
(1, 'Admin', 'admin@mybledi.tn', '$2y$10$TFHh/4Qma/CjXY64aGu3c.6cU33UaqSWbx4EbDmm/N7XNPtm3atGG', 'admin'),
(2, 'Ahmed Ben Ali', 'ahmed@example.com', '$2y$10$yyaYCKZZtLOijtxm7QtU4un4FgSqJ/hjZWHZbtoI5COKoBLQqoAx2', 'user'),
(3, 'Sara Trabelsi', 'sara@example.com', '$2y$10$yyaYCKZZtLOijtxm7QtU4un4FgSqJ/hjZWHZbtoI5COKoBLQqoAx2', 'user');

INSERT INTO CATEGORIES (category_id, name) VALUES
(1, 'Electronics'),
(2, 'Documents'),
(3, 'Bags'),
(4, 'Keys'),
(5, 'Clothing'),
(6, 'Other');

INSERT INTO ITEMS (user_id, category_id, type, title, description, location, item_date, status, contact) VALUES
(2, 3, 'lost', 'Blue backpack', 'Blue backpack with notebooks inside.', 'Library', '2026-12-05', 'active', 'ahmed@example.com'),
(3, 1, 'found', 'Black phone', 'Black smartphone found near the entrance.', 'Main hall', '2026-12-06', 'active', '22123456'),
(2, 2, 'lost', 'Student card', 'Student card with name on it.', 'Cafeteria', '2026-12-04', 'returned', 'ahmed@example.com');
