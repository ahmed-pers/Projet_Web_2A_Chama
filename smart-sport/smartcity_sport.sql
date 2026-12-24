-- ============================================================================
-- MyBledi — Smart Sport (Sport Random Players upgrade)
-- Pure MySQL / InnoDB schema + demonstration data
-- Integrates the shared MyBledi user entity (fixmycity.users.id -> id_user)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `smartcity_sport`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `smartcity_sport`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `participations`;
DROP TABLE IF EXISTS `matchs`;
DROP TABLE IF EXISTS `stadiums`;
SET FOREIGN_KEY_CHECKS = 1;

-- Stadiums + Smart Stadium Locator (Tunisia) columns
CREATE TABLE `stadiums` (
  `id_stadium` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom_stadium` VARCHAR(120) NOT NULL,
  `adresse` VARCHAR(255) NOT NULL,
  `gouvernorat` VARCHAR(80) NULL DEFAULT NULL,
  `ville` VARCHAR(100) NULL DEFAULT NULL,
  `latitude` DECIMAL(9,6) NULL DEFAULT NULL,
  `longitude` DECIMAL(9,6) NULL DEFAULT NULL,
  `capacite` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_stadium`),
  INDEX `idx_stadiums_nom` (`nom_stadium`),
  INDEX `idx_stadiums_gouvernorat` (`gouvernorat`),
  INDEX `idx_stadiums_ville` (`ville`),
  CONSTRAINT `chk_stadium_capacite` CHECK (`capacite` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Matches
CREATE TABLE `matchs` (
  `id_match` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_stadium` INT UNSIGNED NULL DEFAULT NULL,
  `sport` VARCHAR(60) NOT NULL,
  `date_match` DATE NOT NULL,
  `heure_debut` TIME NOT NULL,
  `heure_fin` TIME NOT NULL,
  `nombre_joueurs` INT UNSIGNED NOT NULL,
  `statut` ENUM('a_venir', 'en_cours', 'complet', 'termine') NOT NULL DEFAULT 'a_venir',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_match`),
  INDEX `idx_matchs_sport` (`sport`),
  INDEX `idx_matchs_date` (`date_match`),
  INDEX `idx_matchs_statut` (`statut`),
  INDEX `idx_matchs_stadium` (`id_stadium`),
  CONSTRAINT `fk_matchs_stadium`
    FOREIGN KEY (`id_stadium`) REFERENCES `stadiums` (`id_stadium`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_matchs_joueurs` CHECK (`nombre_joueurs` >= 2),
  CONSTRAINT `chk_matchs_heures` CHECK (`heure_fin` > `heure_debut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Participations (linked to shared MyBledi users when the player is signed in)
CREATE TABLE `participations` (
  `id_participation` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(80) NOT NULL,
  `prenom` VARCHAR(80) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `telephone` VARCHAR(30) NOT NULL,
  `sport` VARCHAR(60) NOT NULL,
  `niveau` ENUM('debutant', 'intermediaire', 'avance', 'expert') NOT NULL DEFAULT 'intermediaire',
  `date_inscription` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `statut` ENUM('en_attente', 'acceptee', 'refusee') NOT NULL DEFAULT 'en_attente',
  `id_match` INT UNSIGNED NOT NULL,
  `id_stadium` INT UNSIGNED NOT NULL,
  `id_user` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id_participation`),
  UNIQUE KEY `uq_participation_match_email` (`id_match`, `email`),
  INDEX `idx_participations_match` (`id_match`),
  INDEX `idx_participations_stadium` (`id_stadium`),
  INDEX `idx_participations_statut` (`statut`),
  INDEX `idx_participations_email` (`email`),
  INDEX `idx_participations_user` (`id_user`),
  CONSTRAINT `fk_participations_match`
    FOREIGN KEY (`id_match`) REFERENCES `matchs` (`id_match`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_participations_stadium`
    FOREIGN KEY (`id_stadium`) REFERENCES `stadiums` (`id_stadium`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stadiums across Tunisia (ZIP demo venues + MyBledi original venues + regional venues)
INSERT INTO `stadiums` (`id_stadium`, `nom_stadium`, `adresse`, `gouvernorat`, `ville`, `latitude`, `longitude`, `capacite`) VALUES
(1, 'Stade Olympique d''El Menzah - Terrain A', 'Avenue de l''Enfance, El Menzah, Tunis', 'Tunis', 'El Menzah', 36.839100, 10.184400, 22),
(2, 'Complexe Sportif de Radès - Gymnase & Terrain', 'Route de Radès, Ben Arous', 'Ben Arous', 'Radès', 36.753100, 10.218900, 16),
(3, 'Arena Campus Smart City', 'Pôle Technologique El Ghazala, Ariana', 'Ariana', 'Raoued', 36.866500, 10.164700, 12),
(4, 'Municipal Stadium', 'Avenue de la Republique, Manouba', 'Manouba', 'Manouba', 36.808000, 10.097200, 500),
(5, 'Smart City Sports Hall', 'Rue de l''Innovation, Douar Hicher', 'Ariana', 'Douar Hicher', 36.880000, 10.160000, 300),
(6, 'Green Court Arena', 'Parc Urbain, Manouba', 'Manouba', 'Parc Urbain', 36.812700, 10.093500, 150),
(7, 'Ace Tennis Club', 'Rue des Jasmins, Tunis', 'Tunis', 'Tunis', 36.837000, 10.193000, 40),
(8, 'Stade Taïeb Mhiri', 'Route de Gremda, Sfax', 'Sfax', 'Sfax', 34.738100, 10.760600, 30),
(9, 'Stade Olympique de Sousse', 'Boulevard du 14 Janvier, Sousse', 'Sousse', 'Sousse', 35.826500, 10.635000, 25),
(10, 'Complexe Sportif de Monastir', 'Avenue de l''Indépendance, Monastir', 'Monastir', 'Monastir', 35.777000, 10.825000, 20),
(11, 'Stade de Bizerte', 'Avenue Habib Bourguiba, Bizerte', 'Bizerte', 'Bizerte', 37.274000, 9.875000, 18),
(12, 'Stade de Nabeul', 'Route de Hammamet, Nabeul', 'Nabeul', 'Nabeul', 36.456000, 10.738000, 16);

-- Upcoming & past demonstration matches
INSERT INTO `matchs` (`id_match`, `id_stadium`, `sport`, `date_match`, `heure_debut`, `heure_fin`, `nombre_joueurs`, `statut`) VALUES
(1, 1, 'Football',    DATE_ADD(CURDATE(), INTERVAL 2 DAY), '18:00:00', '19:30:00', 10, 'a_venir'),
(2, 2, 'Basketball',  DATE_ADD(CURDATE(), INTERVAL 4 DAY), '17:00:00', '18:30:00', 10, 'a_venir'),
(3, 3, 'Volleyball',  DATE_ADD(CURDATE(), INTERVAL 6 DAY), '19:00:00', '20:30:00', 12, 'a_venir'),
(4, 1, 'Football',    DATE_SUB(CURDATE(), INTERVAL 3 DAY), '16:00:00', '17:30:00', 10, 'termine'),
(5, 4, 'Football',    DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:00:00', '10:00:00', 12, 'a_venir'),
(6, 6, 'Volleyball',  DATE_ADD(CURDATE(), INTERVAL 3 DAY), '17:00:00', '18:00:00', 12, 'a_venir'),
(7, 7, 'Tennis',      DATE_ADD(CURDATE(), INTERVAL 2 DAY), '10:00:00', '11:00:00',  4, 'a_venir'),
(8, 5, 'Basketball',  DATE_ADD(CURDATE(), INTERVAL 5 DAY), '18:00:00', '19:30:00', 10, 'a_venir'),
(9, 5, 'Handball',    DATE_ADD(CURDATE(), INTERVAL 7 DAY), '19:00:00', '20:30:00', 10, 'a_venir'),
(10, 8, 'Football',   DATE_ADD(CURDATE(), INTERVAL 8 DAY), '18:00:00', '19:30:00', 12, 'a_venir');

-- Participations (varied levels so balanced teams can be generated immediately)
INSERT INTO `participations` (`nom`, `prenom`, `email`, `telephone`, `sport`, `niveau`, `statut`, `id_match`, `id_stadium`) VALUES
('Ben Ali',    'Karim',   'karim.benali@esprit.tn',    '+216 20 111 222', 'Football',   'avance',        'acceptee',   1, 1),
('Trabelsi',   'Youssef', 'youssef.trabelsi@esprit.tn','+216 21 333 444', 'Football',   'intermediaire', 'acceptee',   1, 1),
('Gharbi',     'Salma',   'salma.gharbi@esprit.tn',    '+216 22 555 666', 'Football',   'debutant',      'en_attente', 1, 1),
('Khelifi',    'Rami',    'rami.khelifi@esprit.tn',    '+216 25 444 888', 'Football',   'expert',        'acceptee',   1, 1),
('Mansouri',   'Mehdi',   'mehdi.mansouri@esprit.tn',  '+216 23 777 888', 'Basketball', 'avance',        'acceptee',   2, 2),
('Chaabane',   'Ines',    'ines.chaabane@esprit.tn',   '+216 24 999 000', 'Basketball', 'intermediaire', 'en_attente', 2, 2),
('Jlassi',     'Lina',    'lina.jlassi@esprit.tn',     '+216 22 101 202', 'Football',   'debutant',      'acceptee',   5, 4),
('Hamdi',      'Sami',    'sami.hamdi@esprit.tn',      '+216 23 303 404', 'Football',   'avance',        'acceptee',   5, 4),
('Bouazizi',   'Nour',    'nour.bouazizi@esprit.tn',   '+216 25 505 606', 'Football',   'intermediaire', 'acceptee',   5, 4),
('Slimi',      'Omar',    'omar.slimi@esprit.tn',      '+216 20 707 808', 'Football',   'expert',        'acceptee',   5, 4),
('Aguirre',    'Sofia',   'sofia.aguirre@esprit.tn',   '+216 21 909 101', 'Volleyball', 'intermediaire', 'acceptee',   6, 6),
('Rekik',      'Zain',    'zain.rekik@esprit.tn',      '+216 24 202 303', 'Volleyball', 'debutant',      'acceptee',   6, 6),
('BELHAJ',     'Amine',   'amine.belhaj@esprit.tn',    '+216 22 404 505', 'Tennis',     'avance',        'acceptee',   7, 7),
('Gharsallah', 'Yasmine', 'yasmine.ghars@esprit.tn',   '+216 25 606 707', 'Tennis',     'intermediaire', 'acceptee',   7, 7);
