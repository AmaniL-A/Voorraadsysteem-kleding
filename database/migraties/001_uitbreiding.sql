-- 001 Breidt de bestaande clothingstorage-database uit tot wat de site nodig heeft.
-- Draai dit NA het importeren van clothingstorage.sql.
-- Tabelnamen van het team blijven staan, er komen alleen kolommen en tabellen bij.

-- Inloggen: naam, rol en klas hoorden er nog niet bij.
ALTER TABLE `login`
  MODIFY `password` VARCHAR(255) NOT NULL,
  ADD `voornaam`   VARCHAR(60) NOT NULL DEFAULT '' AFTER `loginID`,
  ADD `achternaam` VARCHAR(80) NOT NULL DEFAULT '' AFTER `voornaam`,
  ADD `rol`  ENUM('student','docent','admin') NOT NULL DEFAULT 'student',
  ADD `klas` VARCHAR(20) NULL,
  ADD `moet_wachtwoord_wijzigen` TINYINT(1) NOT NULL DEFAULT 1,
  ADD `laatst_ingelogd` DATETIME NULL,
  ADD `aangemaakt_op`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD UNIQUE KEY `login_email` (`email`);

-- Categorie: afdeling, de letter die in de code komt en welke matenlijst erbij hoort.
-- De afdeling van een categorie is leidend; clothingType.gender wordt daaruit gevuld.
ALTER TABLE `category`
  ADD `afdeling` ENUM('Dames','Heren') NOT NULL DEFAULT 'Dames',
  ADD `letter`   CHAR(1) NOT NULL DEFAULT 'X',
  ADD `maattype` ENUM('volw','kind','schoen','one') NOT NULL DEFAULT 'volw',
  ADD UNIQUE KEY `category_naam` (`categoryName`,`afdeling`);

-- Type: eigen letter. gender was een SET, waardoor een type Dames en Heren
-- tegelijk kon zijn. Dat kan niet, dus het wordt een ENUM.
ALTER TABLE `clothingType`
  ADD `letter` CHAR(1) NOT NULL DEFAULT 'X',
  ADD `maattype` ENUM('volw','kind','schoen','one') NULL,
  MODIFY `gender` ENUM('Dames','Heren') NOT NULL,
  ADD UNIQUE KEY `type_naam_per_afdeling` (`typeName`,`gender`);

-- Een type zat in meerdere categorieen tegelijk. De code haalt zijn letter uit
-- de categorie, dus er mag er maar een zijn. Dubbele rijen waren ook mogelijk.
DELETE t1 FROM `clothingType_category` t1
  JOIN `clothingType_category` t2
    ON t1.clothingTypeID = t2.clothingTypeID AND t1.categoryID > t2.categoryID;
ALTER TABLE `clothingType_category`
  ADD PRIMARY KEY (`clothingTypeID`);

-- Maten: dezelfde maat kon er meerdere keren in.
ALTER TABLE `maten`
  ADD UNIQUE KEY `maat_uniek` (`maat`);

-- Kledingstuk: status, volgnummer en wie wat deed ontbraken volledig.
-- code had geen UNIQUE, dus twee stuks konden dezelfde code krijgen.
-- staat stond als SET met andere woorden dan de bouwspec; het worden de vier
-- uit de spec. merk en kleur waren te kort voor de langste waarden.
ALTER TABLE `clothing`
  MODIFY `code` VARCHAR(20) NOT NULL,
  MODIFY `weekAmount` INT NOT NULL DEFAULT 0,
  MODIFY `staat` ENUM('Nieuw met label','Zo goed als nieuw','Goed','Zichtbaar gedragen') NOT NULL,
  MODIFY `kleur` VARCHAR(40) NOT NULL,
  MODIFY `merk`  VARCHAR(60) NULL,
  ADD `prefix`     VARCHAR(8) NOT NULL DEFAULT '',
  ADD `volgnummer` INT NOT NULL DEFAULT 0,
  ADD `maattype`   ENUM('volw','kind','schoen','one') NOT NULL DEFAULT 'volw',
  ADD `special`    TINYINT(1) NOT NULL DEFAULT 0,
  ADD `status`     ENUM('in_winkel','gereserveerd','uitgegeven','vermist') NOT NULL DEFAULT 'in_winkel',
  ADD `week` SMALLINT NOT NULL DEFAULT 0,
  ADD `jaar` SMALLINT NOT NULL DEFAULT 0,
  ADD `ingevoerd_door` INT NULL,
  ADD `ingevoerd_op`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD `uitgegeven_door` INT NULL,
  ADD `uitgegeven_op`   DATETIME NULL,
  ADD `gereserveerd_door` INT NULL,
  ADD `gereserveerd_op`   DATETIME NULL,
  ADD UNIQUE KEY `clothing_code` (`code`),
  ADD KEY `clothing_prefix` (`prefix`,`volgnummer`),
  ADD KEY `clothing_status` (`status`),
  ADD CONSTRAINT `clothing_ingevoerd`   FOREIGN KEY (`ingevoerd_door`)     REFERENCES `login`(`loginID`),
  ADD CONSTRAINT `clothing_uitgegeven`  FOREIGN KEY (`uitgegeven_door`)    REFERENCES `login`(`loginID`),
  ADD CONSTRAINT `clothing_gereserveerd` FOREIGN KEY (`gereserveerd_door`) REFERENCES `login`(`loginID`);

-- Hertellingen bestonden nog niet.
CREATE TABLE `hertellingen` (
  `hertellingID` INT AUTO_INCREMENT PRIMARY KEY,
  `scope_gender` ENUM('Dames','Heren') NULL,
  `scope_categoryID` INT NULL,
  `gestart_door` INT NOT NULL,
  `gestart_op`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `afgerond_door` INT NULL,
  `afgerond_op`   DATETIME NULL,
  FOREIGN KEY (`scope_categoryID`) REFERENCES `category`(`categoryID`),
  FOREIGN KEY (`gestart_door`)  REFERENCES `login`(`loginID`),
  FOREIGN KEY (`afgerond_door`) REFERENCES `login`(`loginID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `hertelling_regels` (
  `hertellingID` INT NOT NULL,
  `clothingID`   INT NOT NULL,
  `geteld`       TINYINT(1) NOT NULL DEFAULT 0,
  `geteld_door`  INT NULL,
  `geteld_op`    DATETIME NULL,
  PRIMARY KEY (`hertellingID`,`clothingID`),
  FOREIGN KEY (`hertellingID`) REFERENCES `hertellingen`(`hertellingID`),
  FOREIGN KEY (`clothingID`)   REFERENCES `clothing`(`clothingID`),
  FOREIGN KEY (`geteld_door`)  REFERENCES `login`(`loginID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `events` (
  `eventID` INT AUTO_INCREMENT PRIMARY KEY,
  `naam`    VARCHAR(120) NOT NULL,
  `datum`   DATE NOT NULL,
  `start_tijd` TIME NULL,
  `eind_tijd`  TIME NULL,
  `locatie`      VARCHAR(120) NULL,
  `omschrijving` TEXT NULL,
  `aangemaakt_door` INT NULL,
  KEY `event_datum` (`datum`),
  FOREIGN KEY (`aangemaakt_door`) REFERENCES `login`(`loginID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
