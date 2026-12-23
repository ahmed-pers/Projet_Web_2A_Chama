-- ============================================================
-- Smart Queue — base de données MySQL (XAMPP / phpMyAdmin)
-- Importer ce fichier dans phpMyAdmin (onglet Importer)
-- ============================================================

CREATE DATABASE IF NOT EXISTS smart_queue
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE smart_queue;

DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS users;

-- Table 0 : les comptes utilisateurs (clients et administrateurs)
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_users_email (email),
    UNIQUE KEY uniq_users_phone (phone)
) ENGINE=InnoDB;

-- Table 1 : les services de la file d'attente
CREATE TABLE services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    prefix VARCHAR(4) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    avg_minutes TINYINT UNSIGNED NOT NULL DEFAULT 10,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_services_name (name),
    UNIQUE KEY uniq_services_prefix (prefix)
) ENGINE=InnoDB;

-- Table 2 : les tickets, liés aux services par une clé étrangère
CREATE TABLE tickets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    service_id INT UNSIGNED NOT NULL,
    number INT UNSIGNED NOT NULL,
    code VARCHAR(20) NOT NULL,
    client_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    status ENUM('waiting', 'called', 'served', 'absent') NOT NULL DEFAULT 'waiting',
    ticket_date DATE NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    called_at DATETIME DEFAULT NULL,
    finished_at DATETIME DEFAULT NULL,
    UNIQUE KEY uniq_ticket_number (service_id, ticket_date, number),
    KEY idx_tickets_status (status),
    KEY idx_tickets_date (ticket_date),
    KEY idx_tickets_user (user_id),
    CONSTRAINT fk_tickets_service
        FOREIGN KEY (service_id) REFERENCES services (id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_tickets_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Données de démonstration
INSERT INTO users (name, email, password, phone, role) VALUES
('Admin Smart Queue', 'admin@smartqueue.local', '$2y$10$lAMfcerjcyqvkMZsa1/yAOsqd63hdm3lHHO5YvOWf0O7GMZ0vbvpC', NULL, 'admin'),
('Utilisateur Démo', 'demo@smartqueue.local', '$2y$10$PL6s66H0R1b5Qc8nE67cse94W3befFXkSeaDoLiHQDZM70V4R3tR.', '25123456', 'user');

INSERT INTO services (name, prefix, description, avg_minutes, is_active) VALUES
('Service Clientèle', 'CL', 'Informations générales et réclamations.', 8, 1),
('Caisse', 'CA', 'Paiement et facturation.', 5, 1),
('Assistance Technique', 'AT', 'Aide technique et configuration.', 15, 1),
('Orientation', 'OR', 'Accueil et orientation des nouveaux clients.', 6, 0);
