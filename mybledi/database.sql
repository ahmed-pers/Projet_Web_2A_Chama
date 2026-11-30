-- mybledi : base de données
CREATE DATABASE IF NOT EXISTS mybledi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mybledi;

CREATE TABLE IF NOT EXISTS users (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nom        VARCHAR(80)  NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,          -- hash bcrypt (password_hash)
    role       ENUM('admin','user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Comptes de démonstration
--   admin@mybledi.tn  /  Admin@123   (admin)
--   user@mybledi.tn   /  User@1234   (utilisateur normal)
INSERT INTO users (nom, email, password, role) VALUES
('Administrateur', 'admin@mybledi.tn', '$2y$10$pb7n2KGfibjRD9y8RoVUWOL8qKaAeeXwQPwKDPPNcLBHj.Jo.vTyq', 'admin'),
('Utilisateur Test', 'user@mybledi.tn', '$2y$10$d9titFpeOYz51Y71Pt3a9eyVuK4g4Zf0L4Glvh4dq4ejYTkOk6puG', 'user');
