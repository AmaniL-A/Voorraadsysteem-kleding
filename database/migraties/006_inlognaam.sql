-- Inloggen op naam in plaats van op e-mailadres.
--
-- De school levert geen mailadressen aan en we hebben het domein niet, dus
-- een kolom `email` met daarin "jan.jansen" zou liegen over wat erin staat.
-- Daarom heet hij voortaan `gebruikersnaam`.
--
-- Een student logt in met zijn voor- en achternaam. Daar maakt de site
-- "voornaam.achternaam" van: kleine letters, zonder spaties of leestekens.

ALTER TABLE `login`
  DROP INDEX `login_email`,
  CHANGE `email` `gebruikersnaam` VARCHAR(60) NOT NULL,
  ADD UNIQUE KEY `login_gebruikersnaam` (`gebruikersnaam`);

ALTER TABLE `inlogpogingen`
  DROP INDEX `poging_zoek`,
  CHANGE `email` `gebruikersnaam` VARCHAR(60) NOT NULL,
  ADD KEY `poging_zoek` (`gebruikersnaam`, `ip`, `moment`);

-- Accounts die er al staan krijgen een inlognaam uit hun eigen naam.
-- Het oude adres is niet bruikbaar: wie "admin@glr.nl" laat staan kan straks
-- niet meer inloggen, want het inlogscherm vraagt om een naam.
UPDATE `login`
   SET `gebruikersnaam` = LOWER(CONCAT(
         REGEXP_REPLACE(`voornaam`,   '[^a-zA-Z0-9]', ''), '.',
         REGEXP_REPLACE(`achternaam`, '[^a-zA-Z0-9]', '')));
