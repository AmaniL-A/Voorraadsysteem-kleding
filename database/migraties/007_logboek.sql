-- Logboek: wie deed wat met welk kledingstuk, en wanneer.
--
-- Op `clothing` staat alleen de LAATSTE handeling. Reserveert iemand een stuk,
-- zegt het af, en reserveert een ander het daarna, dan is dat eerste spoor weg.
-- Voor toezicht heb je de geschiedenis nodig, dus die komt in een eigen tabel.
--
-- De namen staan er als tekst bij, niet alleen als verwijzing. Verwijdert de
-- admin later een account, dan blijft het logboek leesbaar; anders stond er
-- "onbekend heeft DAH14 meegenomen" en daar heeft niemand iets aan.

CREATE TABLE `logboek` (
  `logID`       INT AUTO_INCREMENT PRIMARY KEY,
  `moment`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `door_id`     INT          NULL,
  `door_naam`   VARCHAR(140) NOT NULL,
  `door_rol`    VARCHAR(10)  NOT NULL,
  `actie`       VARCHAR(24)  NOT NULL,
  `code`        VARCHAR(20)  NULL,
  `item`        VARCHAR(80)  NULL,
  `betrof_naam` VARCHAR(140) NULL,
  KEY `log_moment`  (`moment`),
  KEY `log_persoon` (`door_id`, `moment`),
  KEY `log_actie`   (`actie`, `moment`),
  KEY `log_code`    (`code`),
  CONSTRAINT `log_door` FOREIGN KEY (`door_id`) REFERENCES `login` (`loginID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
