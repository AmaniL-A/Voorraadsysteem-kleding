-- Voorraadsysteem: complete database (opnieuw aanmaken)
-- LET OP: dit verwijdert de tabellen login, category, clothingtype,
-- clothingtype_category, maten, clothing en clothing_stock en maakt ze opnieuw aan.

CREATE DATABASE IF NOT EXISTS clothingstorage
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE clothingstorage;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS clothing_stock, clothing, clothingtype_category,
                     clothingtype, category, maten, login;
SET FOREIGN_KEY_CHECKS = 1;

-- Accounts (admin maakt accounts voor studenten)
CREATE TABLE login (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','student') NOT NULL DEFAULT 'student',
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_username (username)
) ENGINE=InnoDB;

CREATE TABLE category (
  id   INT AUTO_INCREMENT PRIMARY KEY,
  naam VARCHAR(100) NOT NULL,
  UNIQUE KEY uniq_category (naam)
) ENGINE=InnoDB;

CREATE TABLE clothingtype (
  id   INT AUTO_INCREMENT PRIMARY KEY,
  naam VARCHAR(100) NOT NULL,
  UNIQUE KEY uniq_type (naam)
) ENGINE=InnoDB;

CREATE TABLE clothingtype_category (
  clothingtype_id INT NOT NULL,
  category_id     INT NOT NULL,
  PRIMARY KEY (clothingtype_id, category_id),
  FOREIGN KEY (clothingtype_id) REFERENCES clothingtype(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id)     REFERENCES category(id)     ON DELETE CASCADE
) ENGINE=InnoDB;

-- Maten: worden door gebruikers zelf ingevoerd (S, M, 42, One size, ...)
CREATE TABLE maten (
  id   INT AUTO_INCREMENT PRIMARY KEY,
  naam VARCHAR(20) NOT NULL,
  UNIQUE KEY uniq_maat (naam)
) ENGINE=InnoDB;

CREATE TABLE clothing (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  code            VARCHAR(20) NULL,
  naam            VARCHAR(100) NOT NULL,
  clothingtype_id INT NOT NULL,
  status          ENUM('beschikbaar','gereserveerd') NOT NULL DEFAULT 'beschikbaar',
  reserved_by     INT NULL,
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_code (code),
  FOREIGN KEY (clothingtype_id) REFERENCES clothingtype(id),
  FOREIGN KEY (reserved_by)     REFERENCES login(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Voorraad per item per maat
CREATE TABLE clothing_stock (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  clothing_id INT NOT NULL,
  maat_id     INT NOT NULL,
  aantal      INT NOT NULL DEFAULT 0,
  UNIQUE KEY uniq_item_maat (clothing_id, maat_id),
  FOREIGN KEY (clothing_id) REFERENCES clothing(id) ON DELETE CASCADE,
  FOREIGN KEY (maat_id)     REFERENCES maten(id)
) ENGINE=InnoDB;

-- Startgegevens
-- Admin met id 1: kan nog NIET inloggen (wachtwoord '!' is geen geldige hash).
-- Zet een echt wachtwoord met:  php tools/create_admin.php admin JOUW_WACHTWOORD
INSERT INTO login (id, username, password_hash, role) VALUES (1, 'admin', '!', 'admin');

INSERT INTO category (naam) VALUES ('Kleding'), ('Accessoires'), ('Schoenen'), ('Overig');
INSERT INTO clothingtype (naam) VALUES ('T-shirt'), ('Broek'), ('Hoodie'), ('Sneakers');
INSERT INTO clothingtype_category (clothingtype_id, category_id)
  SELECT t.id, c.id FROM clothingtype t JOIN category c
   ON (t.naam IN ('T-shirt','Broek','Hoodie') AND c.naam = 'Kleding')
   OR (t.naam = 'Sneakers' AND c.naam = 'Schoenen');
