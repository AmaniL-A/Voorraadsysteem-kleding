-- Een account dat iets heeft gedaan (kleding ingevoerd, uitgegeven, geteld)
-- kon niet verwijderd worden: de verwijzingen naar dat account blokkeerden het.
-- Nu wordt zo'n verwijzing leeg (NULL). Het kledingstuk en de telling blijven
-- bestaan; het logboek bewaart de naam als tekst, dus de geschiedenis blijft leesbaar.

ALTER TABLE `hertellingen` MODIFY `gestart_door` INT(11) NULL;

ALTER TABLE `clothing`
  DROP FOREIGN KEY `clothing_ingevoerd`,
  DROP FOREIGN KEY `clothing_gereserveerd`,
  DROP FOREIGN KEY `clothing_uitgegeven`,
  DROP FOREIGN KEY `clothing_res_voor`,
  DROP FOREIGN KEY `clothing_uit_aan`;

ALTER TABLE `clothing`
  ADD CONSTRAINT `clothing_ingevoerd`    FOREIGN KEY (`ingevoerd_door`)    REFERENCES `login` (`loginID`) ON DELETE SET NULL,
  ADD CONSTRAINT `clothing_gereserveerd` FOREIGN KEY (`gereserveerd_door`) REFERENCES `login` (`loginID`) ON DELETE SET NULL,
  ADD CONSTRAINT `clothing_uitgegeven`   FOREIGN KEY (`uitgegeven_door`)   REFERENCES `login` (`loginID`) ON DELETE SET NULL,
  ADD CONSTRAINT `clothing_res_voor`     FOREIGN KEY (`gereserveerd_voor`) REFERENCES `login` (`loginID`) ON DELETE SET NULL,
  ADD CONSTRAINT `clothing_uit_aan`      FOREIGN KEY (`uitgegeven_aan`)    REFERENCES `login` (`loginID`) ON DELETE SET NULL;

ALTER TABLE `events` DROP FOREIGN KEY `events_ibfk_1`;
ALTER TABLE `events`
  ADD CONSTRAINT `events_door` FOREIGN KEY (`aangemaakt_door`) REFERENCES `login` (`loginID`) ON DELETE SET NULL;

ALTER TABLE `hertellingen` DROP FOREIGN KEY `hertellingen_ibfk_2`, DROP FOREIGN KEY `hertellingen_ibfk_3`;
ALTER TABLE `hertellingen`
  ADD CONSTRAINT `hertelling_gestart`  FOREIGN KEY (`gestart_door`)  REFERENCES `login` (`loginID`) ON DELETE SET NULL,
  ADD CONSTRAINT `hertelling_afgerond` FOREIGN KEY (`afgerond_door`) REFERENCES `login` (`loginID`) ON DELETE SET NULL;

ALTER TABLE `hertelling_regels` DROP FOREIGN KEY `hertelling_regels_ibfk_3`;
ALTER TABLE `hertelling_regels`
  ADD CONSTRAINT `regel_geteld_door` FOREIGN KEY (`geteld_door`) REFERENCES `login` (`loginID`) ON DELETE SET NULL;
