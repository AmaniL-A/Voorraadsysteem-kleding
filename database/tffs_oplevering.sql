
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `category`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `category` (
  `categoryID` int(11) NOT NULL AUTO_INCREMENT,
  `categoryName` varchar(30) NOT NULL,
  `afdeling` enum('Dames','Heren') NOT NULL DEFAULT 'Dames',
  `letter` char(1) NOT NULL DEFAULT 'X',
  `maattype` enum('volw','kind','schoen','one') NOT NULL DEFAULT 'volw',
  PRIMARY KEY (`categoryID`),
  UNIQUE KEY `category_naam` (`categoryName`,`afdeling`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `category` WRITE;
/*!40000 ALTER TABLE `category` DISABLE KEYS */;
INSERT INTO `category` VALUES (1,'Accessoires','Dames','A','one'),(2,'Blazers','Dames','B','volw'),(3,'Blouses','Dames','B','volw'),(4,'Broeken en Jeans','Dames','B','volw'),(5,'Jassen en jacks','Dames','J','volw'),(6,'Jurken','Dames','J','volw'),(7,'Rokken','Dames','R','volw'),(8,'Truien en vesten','Dames','T','volw'),(9,'T-shirts en tops','Dames','T','volw'),(10,'Overig','Dames','O','one'),(11,'Accessoires','Heren','A','one'),(12,'Broeken en jeans','Heren','B','volw'),(13,'Colberts en gilets','Heren','C','volw'),(14,'Jassen en jacks','Heren','J','volw'),(15,'Overhemden','Heren','O','volw'),(16,'Kostuums','Heren','K','volw'),(17,'Schoenen','Heren','S','schoen'),(18,'Truien en vesten','Heren','T','volw'),(19,'T-shirts en polo\'s','Heren','T','volw'),(20,'Overig','Heren','O','one'),(25,'Special','Dames','X','volw'),(26,'Special','Heren','X','volw');
/*!40000 ALTER TABLE `category` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `clothing`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `clothing` (
  `clothingID` int(11) NOT NULL AUTO_INCREMENT,
  `weekAmount` int(11) NOT NULL DEFAULT 0,
  `clothingTypeID` int(11) NOT NULL,
  `maatID` int(11) NOT NULL,
  `kleur` varchar(40) NOT NULL,
  `staat` enum('Nieuw met label','Zo goed als nieuw','Goed','Zichtbaar gedragen') NOT NULL,
  `merk` varchar(60) DEFAULT NULL,
  `opmerking` text DEFAULT NULL,
  `code` varchar(20) NOT NULL,
  `prefix` varchar(8) NOT NULL DEFAULT '',
  `volgnummer` int(11) NOT NULL DEFAULT 0,
  `maattype` enum('volw','kind','schoen','one') NOT NULL DEFAULT 'volw',
  `special` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('in_winkel','gereserveerd','uitgegeven','vermist') NOT NULL DEFAULT 'in_winkel',
  `week` smallint(6) NOT NULL DEFAULT 0,
  `jaar` smallint(6) NOT NULL DEFAULT 0,
  `ingevoerd_door` int(11) DEFAULT NULL,
  `ingevoerd_op` datetime NOT NULL DEFAULT current_timestamp(),
  `uitgegeven_door` int(11) DEFAULT NULL,
  `uitgegeven_op` datetime DEFAULT NULL,
  `uitgegeven_aan` int(11) DEFAULT NULL,
  `gereserveerd_door` int(11) DEFAULT NULL,
  `gereserveerd_op` datetime DEFAULT NULL,
  `reservering_tot` datetime DEFAULT NULL,
  `gereserveerd_voor` int(11) DEFAULT NULL,
  PRIMARY KEY (`clothingID`),
  UNIQUE KEY `clothing_code` (`code`),
  KEY `clothingTypeID` (`clothingTypeID`),
  KEY `maatID` (`maatID`),
  KEY `clothing_prefix` (`prefix`,`volgnummer`),
  KEY `clothing_status` (`status`),
  KEY `clothing_vervalt` (`status`,`reservering_tot`),
  KEY `clothing_ingevoerd` (`ingevoerd_door`),
  KEY `clothing_gereserveerd` (`gereserveerd_door`),
  KEY `clothing_uitgegeven` (`uitgegeven_door`),
  KEY `clothing_res_voor` (`gereserveerd_voor`),
  KEY `clothing_uit_aan` (`uitgegeven_aan`),
  CONSTRAINT `clothing_gereserveerd` FOREIGN KEY (`gereserveerd_door`) REFERENCES `login` (`loginID`) ON DELETE SET NULL,
  CONSTRAINT `clothing_ibfk_1` FOREIGN KEY (`clothingTypeID`) REFERENCES `clothingtype` (`clothingTypeID`),
  CONSTRAINT `clothing_ibfk_2` FOREIGN KEY (`maatID`) REFERENCES `maten` (`maatID`),
  CONSTRAINT `clothing_ingevoerd` FOREIGN KEY (`ingevoerd_door`) REFERENCES `login` (`loginID`) ON DELETE SET NULL,
  CONSTRAINT `clothing_res_voor` FOREIGN KEY (`gereserveerd_voor`) REFERENCES `login` (`loginID`) ON DELETE SET NULL,
  CONSTRAINT `clothing_uit_aan` FOREIGN KEY (`uitgegeven_aan`) REFERENCES `login` (`loginID`) ON DELETE SET NULL,
  CONSTRAINT `clothing_uitgegeven` FOREIGN KEY (`uitgegeven_door`) REFERENCES `login` (`loginID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `clothing` WRITE;
/*!40000 ALTER TABLE `clothing` DISABLE KEYS */;
/*!40000 ALTER TABLE `clothing` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `clothingtype`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `clothingtype` (
  `clothingTypeID` int(11) NOT NULL AUTO_INCREMENT,
  `typeName` varchar(30) NOT NULL,
  `gender` enum('Dames','Heren') NOT NULL,
  `letter` char(1) NOT NULL DEFAULT 'X',
  `maattype` enum('volw','kind','schoen','one') DEFAULT NULL,
  PRIMARY KEY (`clothingTypeID`),
  UNIQUE KEY `type_naam_per_afdeling` (`typeName`,`gender`)
) ENGINE=InnoDB AUTO_INCREMENT=137 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `clothingtype` WRITE;
/*!40000 ALTER TABLE `clothingtype` DISABLE KEYS */;
INSERT INTO `clothingtype` VALUES (1,'Handschoenen','Dames','H',NULL),(2,'Mutsen','Dames','M',NULL),(3,'Hoeden','Dames','H',NULL),(4,'Riemen','Dames','R',NULL),(5,'Sieraden','Dames','S',NULL),(6,'Sjaals','Dames','S',NULL),(7,'Sokken','Dames','S',NULL),(8,'Tassen','Dames','T',NULL),(9,'Bag charmer','Dames','B',NULL),(10,'Blazer','Dames','B',NULL),(11,'Gilets','Dames','G',NULL),(12,'Bomber','Dames','B',NULL),(13,'Biker','Dames','B',NULL),(14,'Spijkerjack','Dames','S',NULL),(15,'Leren blazer','Dames','L',NULL),(16,'Blouses lange mouw','Dames','B',NULL),(17,'Blouses korte mouw','Dames','B',NULL),(18,'Broek','Dames','B',NULL),(19,'Jeans','Dames','J',NULL),(20,'Pantalons','Dames','P',NULL),(21,'Flared en wijde broeken','Dames','F',NULL),(22,'Business pantalon','Dames','B',NULL),(23,'Shorts en bermuda\'s','Dames','S',NULL),(24,'Jacks','Dames','J',NULL),(25,'Jassen kort','Dames','J',NULL),(26,'Bodywarmers','Dames','B',NULL),(27,'Jassen lang','Dames','J',NULL),(28,'Mini jurken','Dames','M',NULL),(29,'Midi jurken','Dames','M',NULL),(30,'Maxi jurken','Dames','M',NULL),(31,'Jumpsuits','Dames','J',NULL),(32,'Mini rok','Dames','M',NULL),(33,'Midi rok','Dames','M',NULL),(34,'Maxi rok','Dames','M',NULL),(35,'Spijkerrok','Dames','S',NULL),(36,'Leren rok','Dames','L',NULL),(37,'Trui','Dames','T',NULL),(38,'Vest','Dames','V',NULL),(39,'Kort vest','Dames','K',NULL),(40,'Lang vest','Dames','L',NULL),(41,'Spencer','Dames','S',NULL),(42,'V-hals trui','Dames','V',NULL),(43,'Coltrui','Dames','C',NULL),(44,'Sweater','Dames','S',NULL),(45,'Hoodie','Dames','H',NULL),(46,'T-shirts','Dames','T',NULL),(47,'Tops','Dames','T',NULL),(48,'Polo\'s','Dames','P',NULL),(49,'Overig','Dames','O',NULL),(50,'Gadgets','Heren','G',NULL),(51,'Bretels','Heren','B',NULL),(52,'Handschoenen','Heren','H',NULL),(53,'Manchetknopen','Heren','M',NULL),(54,'Mutsen en hoeden','Heren','M',NULL),(55,'Pochet','Heren','P',NULL),(56,'Riem','Heren','R',NULL),(57,'Sieraden','Heren','S',NULL),(58,'Sjaals','Heren','S',NULL),(59,'Sokken','Heren','S',NULL),(60,'Stropdas','Heren','S',NULL),(61,'Tassen','Heren','T',NULL),(62,'Vlinderstrik','Heren','V',NULL),(63,'Jeans','Heren','J',NULL),(64,'Jersey pantalon','Heren','J',NULL),(65,'Business pantalon','Heren','B',NULL),(66,'5-Pocket','Heren','P',NULL),(67,'Chino','Heren','C',NULL),(68,'Cargo broek','Heren','C',NULL),(69,'Korte broeken en shorts','Heren','K',NULL),(70,'Colbert','Heren','C',NULL),(71,'Jersey colbert','Heren','J',NULL),(72,'Business colbert','Heren','B',NULL),(73,'Gilet','Heren','G',NULL),(74,'Jacks','Heren','J',NULL),(75,'Jassen kort','Heren','J',NULL),(76,'Bodywarmers','Heren','B',NULL),(77,'Jassen lang','Heren','J',NULL),(78,'Casual overhemd','Heren','C',NULL),(79,'Business overhemd','Heren','B',NULL),(80,'Jersey overhemd','Heren','J',NULL),(81,'Korte mouw overhemd','Heren','K',NULL),(82,'Overshirt','Heren','O',NULL),(83,'Linnen overhemd','Heren','L',NULL),(84,'Extra lange mouw overhemd','Heren','E',NULL),(85,'Mix & Match pak','Heren','M',NULL),(86,'Kostuum','Heren','K',NULL),(87,'Trouwpak','Heren','T',NULL),(88,'Smoking','Heren','S',NULL),(89,'Sneakers','Heren','S',NULL),(90,'Veterschoen','Heren','V',NULL),(91,'Geklede schoen','Heren','G',NULL),(92,'Loafers','Heren','L',NULL),(93,'Laars','Heren','L',NULL),(94,'Slipper','Heren','S',NULL),(95,'Gebreid vest','Heren','G',NULL),(96,'Trui','Heren','T',NULL),(97,'Vest','Heren','V',NULL),(98,'V-hals trui','Heren','V',NULL),(99,'Ronde hals trui','Heren','R',NULL),(100,'Coltrui','Heren','C',NULL),(101,'Sweater','Heren','S',NULL),(102,'Hoodie','Heren','H',NULL),(103,'Polo\'s','Heren','P',NULL),(104,'T-shirts','Heren','T',NULL),(105,'Longsleeves','Heren','L',NULL),(106,'Overig','Heren','O',NULL),(130,'Special','Dames','S',NULL),(131,'Special','Heren','S',NULL);
/*!40000 ALTER TABLE `clothingtype` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `clothingtype_category`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `clothingtype_category` (
  `clothingTypeID` int(11) NOT NULL,
  `categoryID` int(11) NOT NULL,
  PRIMARY KEY (`clothingTypeID`),
  KEY `clothingTypeID` (`clothingTypeID`,`categoryID`),
  KEY `categoryID` (`categoryID`),
  CONSTRAINT `clothingtype_category_ibfk_1` FOREIGN KEY (`clothingTypeID`) REFERENCES `clothingtype` (`clothingTypeID`),
  CONSTRAINT `clothingtype_category_ibfk_2` FOREIGN KEY (`categoryID`) REFERENCES `category` (`categoryID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `clothingtype_category` WRITE;
/*!40000 ALTER TABLE `clothingtype_category` DISABLE KEYS */;
INSERT INTO `clothingtype_category` VALUES (1,1),(2,1),(3,1),(4,1),(5,1),(6,1),(7,1),(8,1),(9,1),(10,2),(11,2),(12,2),(13,2),(14,2),(15,2),(16,3),(17,3),(18,4),(19,4),(20,4),(21,4),(22,4),(23,4),(24,5),(25,5),(26,5),(27,5),(28,6),(29,6),(30,6),(31,6),(32,7),(33,7),(34,7),(35,7),(36,7),(37,8),(38,8),(39,8),(40,8),(41,8),(42,8),(43,8),(44,8),(45,8),(46,9),(47,9),(48,9),(49,10),(50,11),(51,11),(52,11),(53,11),(54,11),(55,11),(56,11),(57,11),(58,11),(59,11),(60,11),(61,11),(62,11),(63,12),(64,12),(65,12),(66,12),(67,12),(68,12),(69,12),(70,13),(71,13),(72,13),(73,13),(74,14),(75,14),(76,14),(77,14),(78,15),(79,15),(80,15),(81,15),(82,15),(83,15),(84,15),(85,16),(86,16),(87,16),(88,16),(89,17),(90,17),(91,17),(92,17),(93,17),(94,17),(95,18),(96,18),(97,18),(98,18),(99,18),(100,18),(101,18),(102,18),(103,19),(104,19),(105,19),(106,20),(130,25),(131,26);
/*!40000 ALTER TABLE `clothingtype_category` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `events` (
  `eventID` int(11) NOT NULL AUTO_INCREMENT,
  `naam` varchar(120) NOT NULL,
  `datum` date NOT NULL,
  `start_tijd` time DEFAULT NULL,
  `eind_tijd` time DEFAULT NULL,
  `locatie` varchar(120) DEFAULT NULL,
  `omschrijving` text DEFAULT NULL,
  `aangemaakt_door` int(11) DEFAULT NULL,
  PRIMARY KEY (`eventID`),
  KEY `event_datum` (`datum`),
  KEY `events_door` (`aangemaakt_door`),
  CONSTRAINT `events_door` FOREIGN KEY (`aangemaakt_door`) REFERENCES `login` (`loginID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `hertelling_regels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hertelling_regels` (
  `hertellingID` int(11) NOT NULL,
  `clothingID` int(11) NOT NULL,
  `geteld` tinyint(1) NOT NULL DEFAULT 0,
  `geteld_door` int(11) DEFAULT NULL,
  `geteld_op` datetime DEFAULT NULL,
  PRIMARY KEY (`hertellingID`,`clothingID`),
  KEY `clothingID` (`clothingID`),
  KEY `regel_geteld_door` (`geteld_door`),
  CONSTRAINT `hertelling_regels_ibfk_1` FOREIGN KEY (`hertellingID`) REFERENCES `hertellingen` (`hertellingID`),
  CONSTRAINT `hertelling_regels_ibfk_2` FOREIGN KEY (`clothingID`) REFERENCES `clothing` (`clothingID`),
  CONSTRAINT `regel_geteld_door` FOREIGN KEY (`geteld_door`) REFERENCES `login` (`loginID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `hertelling_regels` WRITE;
/*!40000 ALTER TABLE `hertelling_regels` DISABLE KEYS */;
/*!40000 ALTER TABLE `hertelling_regels` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `hertellingen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hertellingen` (
  `hertellingID` int(11) NOT NULL AUTO_INCREMENT,
  `scope_gender` enum('Dames','Heren') DEFAULT NULL,
  `scope_categoryID` int(11) DEFAULT NULL,
  `gestart_door` int(11) DEFAULT NULL,
  `gestart_op` datetime NOT NULL DEFAULT current_timestamp(),
  `afgerond_door` int(11) DEFAULT NULL,
  `afgerond_op` datetime DEFAULT NULL,
  PRIMARY KEY (`hertellingID`),
  KEY `scope_categoryID` (`scope_categoryID`),
  KEY `hertelling_gestart` (`gestart_door`),
  KEY `hertelling_afgerond` (`afgerond_door`),
  CONSTRAINT `hertelling_afgerond` FOREIGN KEY (`afgerond_door`) REFERENCES `login` (`loginID`) ON DELETE SET NULL,
  CONSTRAINT `hertelling_gestart` FOREIGN KEY (`gestart_door`) REFERENCES `login` (`loginID`) ON DELETE SET NULL,
  CONSTRAINT `hertellingen_ibfk_1` FOREIGN KEY (`scope_categoryID`) REFERENCES `category` (`categoryID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `hertellingen` WRITE;
/*!40000 ALTER TABLE `hertellingen` DISABLE KEYS */;
/*!40000 ALTER TABLE `hertellingen` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `inlogpogingen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inlogpogingen` (
  `pogingID` int(11) NOT NULL AUTO_INCREMENT,
  `gebruikersnaam` varchar(60) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `moment` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`pogingID`),
  KEY `poging_zoek` (`gebruikersnaam`,`ip`,`moment`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `inlogpogingen` WRITE;
/*!40000 ALTER TABLE `inlogpogingen` DISABLE KEYS */;
/*!40000 ALTER TABLE `inlogpogingen` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `logboek`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `logboek` (
  `logID` int(11) NOT NULL AUTO_INCREMENT,
  `moment` datetime NOT NULL DEFAULT current_timestamp(),
  `door_id` int(11) DEFAULT NULL,
  `door_naam` varchar(140) NOT NULL,
  `door_rol` varchar(10) NOT NULL,
  `actie` varchar(24) NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `item` varchar(80) DEFAULT NULL,
  `betrof_naam` varchar(140) DEFAULT NULL,
  PRIMARY KEY (`logID`),
  KEY `log_moment` (`moment`),
  KEY `log_persoon` (`door_id`,`moment`),
  KEY `log_actie` (`actie`,`moment`),
  KEY `log_code` (`code`),
  CONSTRAINT `log_door` FOREIGN KEY (`door_id`) REFERENCES `login` (`loginID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `logboek` WRITE;
/*!40000 ALTER TABLE `logboek` DISABLE KEYS */;
/*!40000 ALTER TABLE `logboek` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `login`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login` (
  `loginID` int(11) NOT NULL AUTO_INCREMENT,
  `voornaam` varchar(60) NOT NULL DEFAULT '',
  `achternaam` varchar(80) NOT NULL DEFAULT '',
  `gebruikersnaam` varchar(60) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol` enum('student','docent','admin') NOT NULL DEFAULT 'student',
  `klas` varchar(20) DEFAULT NULL,
  `moet_wachtwoord_wijzigen` tinyint(1) NOT NULL DEFAULT 1,
  `laatst_ingelogd` datetime DEFAULT NULL,
  `aangemaakt_op` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`loginID`),
  UNIQUE KEY `login_gebruikersnaam` (`gebruikersnaam`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `login` WRITE;
/*!40000 ALTER TABLE `login` DISABLE KEYS */;
INSERT INTO `login` VALUES (26,'Admin','Admin','admin.admin','$2y$10$2M90BWynBv0HH47/gw5sA.ppiIQMyBCz3NuZfUPNhEHgPQ6J32EIq','admin',NULL,1,NULL,'2026-12-16 15:00:07');
/*!40000 ALTER TABLE `login` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `maten`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `maten` (
  `maatID` int(11) NOT NULL AUTO_INCREMENT,
  `maat` varchar(10) NOT NULL,
  PRIMARY KEY (`maatID`),
  UNIQUE KEY `maat_uniek` (`maat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `maten` WRITE;
/*!40000 ALTER TABLE `maten` DISABLE KEYS */;
/*!40000 ALTER TABLE `maten` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

