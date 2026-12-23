CREATE DATABASE IF NOT EXISTS smart_vet
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE smart_vet;

DROP TABLE IF EXISTS ticket_support;
DROP TABLE IF EXISTS rendez_vous;
DROP TABLE IF EXISTS adoption;
DROP TABLE IF EXISTS magasin;
DROP TABLE IF EXISTS animal;
DROP TABLE IF EXISTS veterinaire;
DROP TABLE IF EXISTS ville;

CREATE TABLE ville (
  id_ville  INT AUTO_INCREMENT PRIMARY KEY,
  nom_ville VARCHAR(50) NOT NULL UNIQUE
);

INSERT INTO ville (nom_ville) VALUES
  ('Tunis'), ('Ariana'), ('Sfax'), ('Sousse'),
  ('Nabeul'), ('Bizerte'), ('Monastir'), ('Gabes');

CREATE TABLE veterinaire (
  id_veterinaire INT AUTO_INCREMENT PRIMARY KEY,
  nom            VARCHAR(100) NOT NULL,
  specialite     VARCHAR(50),
  telephone      VARCHAR(20),
  email          VARCHAR(100),
  photo          VARCHAR(255) NULL,
  id_ville       INT NOT NULL,

  CONSTRAINT fk_veterinaire_ville
    FOREIGN KEY (id_ville) REFERENCES ville (id_ville)
    ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE animal (
  id_animal              INT AUTO_INCREMENT PRIMARY KEY,
  nom                    VARCHAR(100) NOT NULL,
  type                   ENUM('Dog','Cat','Bird','Rabbit','Reptile','Other') NOT NULL,
  race                   VARCHAR(100),
  age                    INT,
  notes                  TEXT,
  photo                  VARCHAR(255) NULL,
  nom_proprietaire       VARCHAR(100) NOT NULL,
  email_proprietaire     VARCHAR(100),
  telephone_proprietaire VARCHAR(20)
);

CREATE TABLE rendez_vous (
  id_rdv         INT AUTO_INCREMENT PRIMARY KEY,
  date_rdv       DATE NOT NULL,
  heure          TIME NOT NULL,
  motif          VARCHAR(200),
  statut         ENUM('pending','confirmed','done','cancelled') NOT NULL DEFAULT 'pending',
  id_animal      INT NOT NULL,
  id_veterinaire INT NOT NULL,

  UNIQUE (id_veterinaire, date_rdv, heure),

  CONSTRAINT fk_rdv_animal
    FOREIGN KEY (id_animal) REFERENCES animal (id_animal)
    ON DELETE CASCADE ON UPDATE CASCADE,

  CONSTRAINT fk_rdv_veterinaire
    FOREIGN KEY (id_veterinaire) REFERENCES veterinaire (id_veterinaire)
    ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE adoption (
  id_adoption     INT AUTO_INCREMENT PRIMARY KEY,
  nom             VARCHAR(100) NOT NULL,
  type            ENUM('Dog','Cat','Bird','Rabbit','Reptile','Other') NOT NULL,
  race            VARCHAR(100),
  age             INT,
  description     TEXT,
  statut          ENUM('available','requested','adopted') NOT NULL DEFAULT 'available',
  nom_demandeur   VARCHAR(100),
  email_demandeur VARCHAR(100),
  id_ville        INT NOT NULL,

  CONSTRAINT fk_adoption_ville
    FOREIGN KEY (id_ville) REFERENCES ville (id_ville)
    ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE magasin (
  id_magasin INT AUTO_INCREMENT PRIMARY KEY,
  nom        VARCHAR(100) NOT NULL,
  categorie  VARCHAR(50),
  adresse    VARCHAR(200),
  telephone  VARCHAR(20),
  id_ville   INT NOT NULL,

  CONSTRAINT fk_magasin_ville
    FOREIGN KEY (id_ville) REFERENCES ville (id_ville)
    ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE ticket_support (
  id_ticket      INT AUTO_INCREMENT PRIMARY KEY,
  nom            VARCHAR(100),
  contact_method VARCHAR(10) NOT NULL DEFAULT 'email',
  email          VARCHAR(100),
  telephone      VARCHAR(30),
  sujet          VARCHAR(150),
  message        TEXT NOT NULL,
  reponse        TEXT,
  statut         ENUM('open','closed') NOT NULL DEFAULT 'open',
  date_ticket    DATE,
  date_reponse   DATETIME NULL,
  id_rdv         INT NULL,

  CONSTRAINT fk_ticket_rdv
    FOREIGN KEY (id_rdv) REFERENCES rendez_vous (id_rdv)
    ON DELETE SET NULL ON UPDATE CASCADE
);

