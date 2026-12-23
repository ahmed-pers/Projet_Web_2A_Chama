-- ============================================
--  Smart Vet : database (MySQL / MariaDB)
--  Same tables and same links as the entity-association diagram
--  All the tables are linked (no table alone)
-- ============================================

CREATE DATABASE IF NOT EXISTS smart_vet
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE smart_vet;

-- delete the old tables if they exist (the tables with foreign keys first)
DROP TABLE IF EXISTS ticket_support;
DROP TABLE IF EXISTS rendez_vous;
DROP TABLE IF EXISTS adoption;
DROP TABLE IF EXISTS magasin;
DROP TABLE IF EXISTS animal;
DROP TABLE IF EXISTS veterinaire;
DROP TABLE IF EXISTS ville;


-- ---------- table VILLE ----------
-- the cities of the site (used by the veterinarians, the stores and the adoptions)
CREATE TABLE ville (
  id_ville  INT AUTO_INCREMENT PRIMARY KEY,
  nom_ville VARCHAR(50) NOT NULL UNIQUE
);

-- the 8 cities that are in the filters of the site
INSERT INTO ville (nom_ville) VALUES
  ('Tunis'), ('Ariana'), ('Sfax'), ('Sousse'),
  ('Nabeul'), ('Bizerte'), ('Monastir'), ('Gabes');


-- ---------- table VETERINAIRE ----------
CREATE TABLE veterinaire (
  id_veterinaire INT AUTO_INCREMENT PRIMARY KEY,
  nom            VARCHAR(100) NOT NULL,
  specialite     VARCHAR(50),
  telephone      VARCHAR(20),
  email          VARCHAR(100),
  id_ville       INT NOT NULL,

  -- link with VILLE (association "se situe à")
  CONSTRAINT fk_veterinaire_ville
    FOREIGN KEY (id_ville) REFERENCES ville (id_ville)
    ON DELETE RESTRICT ON UPDATE CASCADE
);

-- ---------- table ANIMAL ----------
-- the owner informations are inside this table (we have no user table)
CREATE TABLE animal (
  id_animal              INT AUTO_INCREMENT PRIMARY KEY,
  nom                    VARCHAR(100) NOT NULL,
  type                   ENUM('Dog','Cat','Bird','Rabbit','Reptile','Other') NOT NULL,
  race                   VARCHAR(100),
  age                    INT,
  notes                  TEXT,
  nom_proprietaire       VARCHAR(100) NOT NULL,
  email_proprietaire     VARCHAR(100),
  telephone_proprietaire VARCHAR(20)
);

-- ---------- table RENDEZ_VOUS ----------
-- one appointment concerns ONE animal and is received by ONE veterinarian
CREATE TABLE rendez_vous (
  id_rdv         INT AUTO_INCREMENT PRIMARY KEY,
  date_rdv       DATE NOT NULL,
  heure          TIME NOT NULL,
  motif          VARCHAR(200),
  statut         ENUM('pending','confirmed','done','cancelled') NOT NULL DEFAULT 'pending',
  id_animal      INT NOT NULL,
  id_veterinaire INT NOT NULL,

  -- a veterinarian cannot have 2 appointments at the same date and time
  UNIQUE (id_veterinaire, date_rdv, heure),

  -- link with ANIMAL (association "concerne")
  CONSTRAINT fk_rdv_animal
    FOREIGN KEY (id_animal) REFERENCES animal (id_animal)
    ON DELETE CASCADE ON UPDATE CASCADE,

  -- link with VETERINAIRE (association "reçoit")
  CONSTRAINT fk_rdv_veterinaire
    FOREIGN KEY (id_veterinaire) REFERENCES veterinaire (id_veterinaire)
    ON DELETE CASCADE ON UPDATE CASCADE
);

-- ---------- table ADOPTION ----------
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

  -- link with VILLE (association "est située à")
  CONSTRAINT fk_adoption_ville
    FOREIGN KEY (id_ville) REFERENCES ville (id_ville)
    ON DELETE RESTRICT ON UPDATE CASCADE
);

-- ---------- table MAGASIN ----------
CREATE TABLE magasin (
  id_magasin INT AUTO_INCREMENT PRIMARY KEY,
  nom        VARCHAR(100) NOT NULL,
  categorie  VARCHAR(50),
  adresse    VARCHAR(200),
  telephone  VARCHAR(20),
  id_ville   INT NOT NULL,

  -- link with VILLE (association "se trouve à")
  CONSTRAINT fk_magasin_ville
    FOREIGN KEY (id_ville) REFERENCES ville (id_ville)
    ON DELETE RESTRICT ON UPDATE CASCADE
);

-- ---------- table TICKET_SUPPORT ----------
-- a message to the support can be about an appointment (id_rdv can be empty)
CREATE TABLE ticket_support (
  id_ticket   INT AUTO_INCREMENT PRIMARY KEY,
  nom         VARCHAR(100),
  email       VARCHAR(100),
  message     TEXT NOT NULL,
  statut      ENUM('open','closed') NOT NULL DEFAULT 'open',
  date_ticket DATE,
  id_rdv      INT NULL,

  -- link with RENDEZ_VOUS (association "porte sur")
  CONSTRAINT fk_ticket_rdv
    FOREIGN KEY (id_rdv) REFERENCES rendez_vous (id_rdv)
    ON DELETE SET NULL ON UPDATE CASCADE
);
