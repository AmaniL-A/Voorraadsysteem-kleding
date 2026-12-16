-- Reserveringen krijgen een eigenaar en een einddatum.
--
-- Tot nu toe hield `gereserveerd_door` alleen bij wie op de knop drukte.
-- Voor de winkel moet je weten voor WIE het stuk apart hangt, en tot wanneer.
-- Daarom drie kolommen erbij:
--
--   gereserveerd_voor  de student of docent die het stuk komt halen
--   reservering_tot    het moment waarop de reservering vanzelf vervalt
--   uitgegeven_aan     wie het stuk uiteindelijk heeft meegekregen
--
-- `gereserveerd_door` blijft bestaan en betekent nu duidelijk: wie het
-- heeft vastgelegd. Een docent kan dus voor een student reserveren.

ALTER TABLE `clothing`
  ADD `reservering_tot`   DATETIME NULL AFTER `gereserveerd_op`,
  ADD `gereserveerd_voor` INT      NULL AFTER `reservering_tot`,
  ADD `uitgegeven_aan`    INT      NULL AFTER `uitgegeven_op`,
  ADD KEY `clothing_vervalt` (`status`, `reservering_tot`),
  ADD CONSTRAINT `clothing_res_voor` FOREIGN KEY (`gereserveerd_voor`) REFERENCES `login` (`loginID`),
  ADD CONSTRAINT `clothing_uit_aan`  FOREIGN KEY (`uitgegeven_aan`)    REFERENCES `login` (`loginID`);

-- Reserveringen die er al stonden krijgen alsnog een eigenaar en een einddatum,
-- zodat ze niet eeuwig blijven hangen.
UPDATE `clothing`
   SET `gereserveerd_voor` = `gereserveerd_door`,
       `reservering_tot`   = DATE_ADD(COALESCE(`gereserveerd_op`, NOW()), INTERVAL 7 DAY)
 WHERE `status` = 'gereserveerd'
   AND `reservering_tot` IS NULL;
