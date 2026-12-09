-- ============================================
--  Smart Vet : database (Oracle version)
--  Same tables and same links as the MySQL version (smart_vet.sql),
--  plus: admin account, site settings, photo columns, and a real
--  support-message table (ticket_support) that keeps an email/phone
--  choice and the admin's reply.
--  Run this AFTER connecting as the "smart_vet" user (see README.md)
-- ============================================

-- delete the old tables if they exist, so this script can be run again
-- (Oracle has no "DROP TABLE IF EXISTS", so we catch the "table does not exist" error instead)
BEGIN EXECUTE IMMEDIATE 'DROP TABLE ticket_support'; EXCEPTION WHEN OTHERS THEN IF SQLCODE != -942 THEN RAISE; END IF; END;
/
BEGIN EXECUTE IMMEDIATE 'DROP TABLE rendez_vous'; EXCEPTION WHEN OTHERS THEN IF SQLCODE != -942 THEN RAISE; END IF; END;
/
BEGIN EXECUTE IMMEDIATE 'DROP TABLE adoption'; EXCEPTION WHEN OTHERS THEN IF SQLCODE != -942 THEN RAISE; END IF; END;
/
BEGIN EXECUTE IMMEDIATE 'DROP TABLE magasin'; EXCEPTION WHEN OTHERS THEN IF SQLCODE != -942 THEN RAISE; END IF; END;
/
BEGIN EXECUTE IMMEDIATE 'DROP TABLE animal'; EXCEPTION WHEN OTHERS THEN IF SQLCODE != -942 THEN RAISE; END IF; END;
/
BEGIN EXECUTE IMMEDIATE 'DROP TABLE veterinaire'; EXCEPTION WHEN OTHERS THEN IF SQLCODE != -942 THEN RAISE; END IF; END;
/
BEGIN EXECUTE IMMEDIATE 'DROP TABLE ville'; EXCEPTION WHEN OTHERS THEN IF SQLCODE != -942 THEN RAISE; END IF; END;
/
BEGIN EXECUTE IMMEDIATE 'DROP TABLE admin_user'; EXCEPTION WHEN OTHERS THEN IF SQLCODE != -942 THEN RAISE; END IF; END;
/
BEGIN EXECUTE IMMEDIATE 'DROP TABLE site_settings'; EXCEPTION WHEN OTHERS THEN IF SQLCODE != -942 THEN RAISE; END IF; END;
/


-- ---------- table VILLE ----------
-- the cities of the site (used by the veterinarians, the stores and the adoptions)
-- "GENERATED ALWAYS AS IDENTITY" is Oracle's version of MySQL's AUTO_INCREMENT
CREATE TABLE ville (
  id_ville  NUMBER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nom_ville VARCHAR2(50) NOT NULL UNIQUE
);

-- the 8 cities that are in the filters of the site
INSERT INTO ville (nom_ville) VALUES ('Tunis');
INSERT INTO ville (nom_ville) VALUES ('Ariana');
INSERT INTO ville (nom_ville) VALUES ('Sfax');
INSERT INTO ville (nom_ville) VALUES ('Sousse');
INSERT INTO ville (nom_ville) VALUES ('Nabeul');
INSERT INTO ville (nom_ville) VALUES ('Bizerte');
INSERT INTO ville (nom_ville) VALUES ('Monastir');
INSERT INTO ville (nom_ville) VALUES ('Gabes');
COMMIT;


-- ---------- table VETERINAIRE ----------
-- "photo" stores a relative path like "uploads/vets/abc123.jpg", filled in by PHP
CREATE TABLE veterinaire (
  id_veterinaire NUMBER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nom            VARCHAR2(100) NOT NULL,
  specialite     VARCHAR2(50),
  telephone      VARCHAR2(20),
  email          VARCHAR2(100),
  photo          VARCHAR2(255),
  id_ville       NUMBER NOT NULL,

  -- link with VILLE (association "se situe a")
  -- no ON DELETE clause = Oracle blocks the delete if a vet still uses that city (same idea as RESTRICT)
  CONSTRAINT fk_veterinaire_ville
    FOREIGN KEY (id_ville) REFERENCES ville (id_ville)
);

-- ---------- table ANIMAL ----------
-- the owner informations are inside this table (we have no user table)
-- Oracle has no ENUM, so "type" is just text and the allowed values are checked in PHP
CREATE TABLE animal (
  id_animal              NUMBER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nom                    VARCHAR2(100) NOT NULL,
  type                   VARCHAR2(20) NOT NULL
                           CHECK (type IN ('Dog','Cat','Bird','Rabbit','Reptile','Other')),
  race                   VARCHAR2(100),
  age                    NUMBER,
  notes                  CLOB,
  nom_proprietaire       VARCHAR2(100) NOT NULL,
  email_proprietaire     VARCHAR2(100),
  telephone_proprietaire VARCHAR2(20),
  photo                  VARCHAR2(255)
);

-- ---------- table RENDEZ_VOUS ----------
-- one appointment concerns ONE animal and is received by ONE veterinarian
-- Oracle has no TIME type, so "heure" is stored as text like '14:30'
CREATE TABLE rendez_vous (
  id_rdv         NUMBER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  date_rdv       DATE NOT NULL,
  heure          VARCHAR2(5) NOT NULL,
  motif          VARCHAR2(200),
  statut         VARCHAR2(20) DEFAULT 'pending' NOT NULL
                   CHECK (statut IN ('pending','confirmed','done','cancelled')),
  id_animal      NUMBER NOT NULL,
  id_veterinaire NUMBER NOT NULL,

  -- a veterinarian cannot have 2 appointments at the same date and time
  CONSTRAINT uq_rdv_slot UNIQUE (id_veterinaire, date_rdv, heure),

  -- link with ANIMAL (association "concerne")
  CONSTRAINT fk_rdv_animal
    FOREIGN KEY (id_animal) REFERENCES animal (id_animal)
    ON DELETE CASCADE,

  -- link with VETERINAIRE (association "recoit")
  CONSTRAINT fk_rdv_veterinaire
    FOREIGN KEY (id_veterinaire) REFERENCES veterinaire (id_veterinaire)
    ON DELETE CASCADE
);

-- ---------- table ADOPTION ----------
CREATE TABLE adoption (
  id_adoption     NUMBER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nom             VARCHAR2(100) NOT NULL,
  type            VARCHAR2(20) NOT NULL
                    CHECK (type IN ('Dog','Cat','Bird','Rabbit','Reptile','Other')),
  race            VARCHAR2(100),
  age             NUMBER,
  description     CLOB,
  statut          VARCHAR2(20) DEFAULT 'available' NOT NULL
                    CHECK (statut IN ('available','requested','adopted')),
  nom_demandeur   VARCHAR2(100),
  email_demandeur VARCHAR2(100),
  id_ville        NUMBER NOT NULL,

  -- link with VILLE (association "est situee a")
  CONSTRAINT fk_adoption_ville
    FOREIGN KEY (id_ville) REFERENCES ville (id_ville)
);

-- ---------- table MAGASIN ----------
CREATE TABLE magasin (
  id_magasin NUMBER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nom        VARCHAR2(100) NOT NULL,
  categorie  VARCHAR2(50),
  adresse    VARCHAR2(200),
  telephone  VARCHAR2(20),
  id_ville   NUMBER NOT NULL,

  -- link with VILLE (association "se trouve a")
  CONSTRAINT fk_magasin_ville
    FOREIGN KEY (id_ville) REFERENCES ville (id_ville)
);

-- ---------- table TICKET_SUPPORT ----------
-- a real support message sent from frontoffice/support.php.
-- "contact_method" tells the admin HOW the visitor wants to be answered:
--   'email' -> "email" holds their address, the admin replies by email
--   'phone' -> "telephone" holds their number, the admin replies by SMS
CREATE TABLE ticket_support (
  id_ticket      NUMBER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nom            VARCHAR2(100) NOT NULL,
  contact_method VARCHAR2(10) DEFAULT 'email' NOT NULL
                   CHECK (contact_method IN ('email','phone')),
  email          VARCHAR2(100),
  telephone      VARCHAR2(20),
  sujet          VARCHAR2(150),
  message        CLOB NOT NULL,
  statut         VARCHAR2(20) DEFAULT 'open' NOT NULL
                   CHECK (statut IN ('open','closed')),
  date_ticket    DATE DEFAULT SYSDATE,
  reponse        CLOB,
  date_reponse   DATE,
  id_rdv         NUMBER,

  -- link with RENDEZ_VOUS (association "porte sur") - optional, not used by the UI yet
  CONSTRAINT fk_ticket_rdv
    FOREIGN KEY (id_rdv) REFERENCES rendez_vous (id_rdv)
    ON DELETE SET NULL
);

-- ---------- table ADMIN_USER ----------
-- the only account(s) allowed into the back office.
CREATE TABLE admin_user (
  id_admin      NUMBER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  username      VARCHAR2(50) NOT NULL UNIQUE,
  password_hash VARCHAR2(255) NOT NULL,
  email         VARCHAR2(100)
);

-- default admin account: username "admin", password "SmartVet2026!"
-- (this hash was generated with PHP's own password_hash(), change it any time
--  from the backoffice "Settings" page is NOT possible yet - change the password
--  by running: php -r "echo password_hash('your-new-password', PASSWORD_BCRYPT);"
--  and pasting the result here, then re-running this INSERT by hand.)
INSERT INTO admin_user (username, password_hash, email)
VALUES ('admin', '$2y$10$PA1rWtVzUmai8vSx2YOsIe7TlQElj5EcZY94j.76BcwDaCE/UfTZK', 'admin@smartvet.tn');
COMMIT;

-- ---------- table SITE_SETTINGS ----------
-- ONE row (id_setting = 1) that the admin edits from backoffice/settings.php.
-- Every page reads this row to color itself, pick its fonts, and show the
-- real support email/phone - so the admin can restyle the whole site without
-- touching any code.
CREATE TABLE site_settings (
  id_setting     NUMBER PRIMARY KEY,
  site_tagline   VARCHAR2(200),
  support_email  VARCHAR2(100),
  support_phone  VARCHAR2(20),
  color_primary  VARCHAR2(20),
  color_accent   VARCHAR2(20),
  color_gold     VARCHAR2(20),
  font_heading   VARCHAR2(50),
  font_body      VARCHAR2(50),
  site_logo      VARCHAR2(255),
  hero_photo     VARCHAR2(255)
);

INSERT INTO site_settings (
  id_setting, site_tagline, support_email, support_phone,
  color_primary, color_accent, color_gold, font_heading, font_body,
  site_logo, hero_photo
) VALUES (
  1, 'Pet care in one place: your animals, veterinarians, adoption and stores.',
  'support@smartvet.tn', '+216 70 123 456',
  '#0e2a5c', '#1a7fb4', '#c9a24b', 'Poppins', 'Inter',
  'assets/img/smart-vet.png', 'assets/img/smart-vet.png'
);
COMMIT;
