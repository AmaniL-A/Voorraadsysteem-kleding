-- 004 Houdt mislukte inlogpogingen bij, zodat iemand niet eindeloos
-- wachtwoorden kan proberen. Na vijf fouten binnen een minuut moet je wachten.

CREATE TABLE `inlogpogingen` (
  `pogingID` INT AUTO_INCREMENT PRIMARY KEY,
  `email`  VARCHAR(50) NOT NULL,
  `ip`     VARCHAR(45) NOT NULL,
  `moment` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `poging_zoek` (`email`,`ip`,`moment`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
