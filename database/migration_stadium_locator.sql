-- ============================================================================
-- Migration Smart Stadium Locator (Tunisie)
-- À exécuter dans phpMyAdmin si la base smartcity_sport est déjà importée
-- ============================================================================
USE `smartcity_sport`;

ALTER TABLE `stadiums`
    ADD COLUMN `gouvernorat` VARCHAR(80) NULL DEFAULT NULL AFTER `adresse`,
    ADD COLUMN `ville` VARCHAR(100) NULL DEFAULT NULL AFTER `gouvernorat`,
    ADD COLUMN `latitude` DECIMAL(9,6) NULL DEFAULT NULL AFTER `ville`,
    ADD COLUMN `longitude` DECIMAL(9,6) NULL DEFAULT NULL AFTER `latitude`,
    ADD INDEX `idx_stadiums_gouvernorat` (`gouvernorat`),
    ADD INDEX `idx_stadiums_ville` (`ville`);

UPDATE `stadiums` SET `gouvernorat` = 'Tunis', `ville` = 'El Menzah' WHERE `id_stadium` = 1 AND `gouvernorat` IS NULL;
UPDATE `stadiums` SET `gouvernorat` = 'Ben Arous', `ville` = 'Radès' WHERE `id_stadium` = 2 AND `gouvernorat` IS NULL;
UPDATE `stadiums` SET `gouvernorat` = 'Ariana', `ville` = 'Raoued' WHERE `id_stadium` = 3 AND `gouvernorat` IS NULL;
