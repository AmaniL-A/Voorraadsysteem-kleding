-- Categorie "Special" voor kleding die in geen enkele andere categorie past,
-- bijvoorbeeld stukken uit het buitenland met een snit of naam die hier niet
-- bestaat. Zonder zo'n categorie kan zo'n stuk helemaal niet ingevoerd worden.
--
-- Letter X, omdat die bij geen enkele andere categorie of soort in gebruik is
-- en meteen laat zien dat het stuk niet is ingedeeld. Een code wordt dus DXS1.

INSERT INTO `category` (`categoryName`, `afdeling`, `letter`, `maattype`) VALUES
  ('Special', 'Dames', 'X', 'volw'),
  ('Special', 'Heren', 'X', 'volw')
ON DUPLICATE KEY UPDATE `letter` = VALUES(`letter`);

INSERT INTO `clothingType` (`typeName`, `gender`, `letter`, `maattype`) VALUES
  ('Special', 'Dames', 'S', NULL),
  ('Special', 'Heren', 'S', NULL)
ON DUPLICATE KEY UPDATE `letter` = VALUES(`letter`);

INSERT INTO `clothingType_category` (`clothingTypeID`, `categoryID`)
  SELECT ct.`clothingTypeID`, c.`categoryID`
    FROM `clothingType` ct
    JOIN `category` c ON c.`categoryName` = 'Special' AND c.`afdeling` = ct.`gender`
   WHERE ct.`typeName` = 'Special'
ON DUPLICATE KEY UPDATE `categoryID` = VALUES(`categoryID`);
