# Database opzetten

## Nieuwe installatie (voor de klant): één bestand

1. Maak in phpMyAdmin een lege database `clothingstorage` aan met collatie
   `utf8mb4_general_ci`.
2. Importeer `tffs_oplevering.sql` (phpMyAdmin → Importeren). Daarin zit alles:
   alle tabellen, de categorieën en items, en één admin-account. Er staan geen
   kledingstukken, tellingen, events of andere accounts in.
3. Kopieer `includes/config.example.php` naar `includes/config.php` en vul de
   gegevens van de database in. Dat bestand staat in `.gitignore` en hoort daar ook.
4. Log in als admin:

   | Voornaam | Achternaam | Wachtwoord |
   |---|---|---|
   | `admin` | `admin` | `adminFREE` |

   Dit is het definitieve wachtwoord; je hoeft het niet te wijzigen. Het staat
   wel in dit project, dus iedereen die de code heeft, kent het. Wil de shop dat
   niet, kies dan via **Wachtwoord wijzigen** in het menu een ander.
   Daarna maakt de admin onder **Accounts** de docenten en studenten aan.

De migraties hieronder zijn dan niet nodig: die zitten al in `tffs_oplevering.sql`.

## Bestaande teamdatabase bijwerken

Alleen voor wie al met de oude teamdatabase werkt. Maak eerst een lege database
`clothingstorage` aan met collatie `utf8mb4_general_ci`. De dump maakt die zelf niet aan.

1. `clothingstorage.sql` importeren (phpMyAdmin → Importeren)
2. `migraties/001_uitbreiding.sql`
3. `migraties/002_classificaties.sql`
4. `migraties/003_admin.sql`
5. `migraties/004_inlogpogingen.sql`
6. `migraties/005_reserveringen.sql`
7. `migraties/006_inlognaam.sql`
8. `migraties/007_logboek.sql`
9. `migraties/008_special.sql`
10. `migraties/009_account_verwijderen.sql`

De volgorde is belangrijk: 002 heeft de kolommen uit 001 nodig.

## Beveiliging op de server

`.htaccess` in de hoofdmap zorgt dat Apache `.git`, `includes/`, `database/`,
`views/`, `Project/`, de oude prototypepagina's (`add_category*.php`,
`add_newItem.php`, `database.php`) en `.sql`/`.md`-bestanden niet uitlevert.
Dat werkt alleen als Apache `.htaccess` leest (`AllowOverride All`, standaard in XAMPP).
Controleer na het installeren dat `/.git/config` en `/database/tffs_oplevering.sql`
een 404 geven.

Zet de site op de echte server achter **HTTPS**. Het sessiecookie krijgt dan
vanzelf de vlag `secure`.

## Wat 001 verandert aan de bestaande tabellen

| Tabel | Verandering | Waarom |
|---|---|---|
| `login` | voornaam, achternaam, rol, klas, moet_wachtwoord_wijzigen, laatst_ingelogd | er stond alleen e-mail en wachtwoord in |
| `login` | `email` wordt UNIQUE | dezelfde inlognaam kon twee keer |
| `login` | `password` naar 255 tekens | een hash van `password_hash` past niet in 100 |
| `category` | afdeling, letter, maattype | de code heeft de letter nodig |
| `clothingType` | letter, maattype | idem |
| `clothingType` | `gender` van SET naar ENUM | een type kon Dames én Heren tegelijk zijn |
| `clothingType_category` | PRIMARY KEY op clothingTypeID | een type zat in meerdere categorieen, en dubbele rijen konden |
| `maten` | `maat` wordt UNIQUE | dezelfde maat kon er meerdere keren in |
| `clothing` | `code` wordt UNIQUE | twee kledingstukken konden dezelfde code krijgen |
| `clothing` | status, prefix, volgnummer, special, week, jaar, wie-wat-wanneer | ontbrak volledig |
| `clothing` | `staat` van SET naar ENUM met de vier uit de bouwspec | een stuk kon Nieuw én Gebruikt tegelijk zijn |
| `clothing` | `kleur` naar 40, `merk` naar 60 tekens | de langste waarden pasten niet |
| nieuw | `hertellingen`, `hertelling_regels`, `events` | bestonden nog niet |
| nieuw (004) | `inlogpogingen` | rem op het eindeloos proberen van wachtwoorden |
| `clothing` (005) | `gereserveerd_voor`, `reservering_tot`, `uitgegeven_aan` | een reservering hoort bij een persoon en vervalt vanzelf |
| `login` (006) | `email` heet nu `gebruikersnaam` | de school levert geen mailadressen, inloggen gaat op naam |
| nieuw (007) | `logboek` | wie deed wat met welk kledingstuk; `clothing` bewaart alleen de laatste handeling |
| `category` (008) | categorie `Special`, letter X | voor kleding die in geen enkele andere categorie past |
| verwijzingen naar `login` (009) | `ON DELETE SET NULL` | een account dat al iets gedaan had, kon niet verwijderd worden |

## Let op

`add_category_process.php` en de andere oude prototypepagina's hebben geen
inlogcontrole. `.htaccess` blokkeert ze; haal ze weg als het team ze niet meer nodig heeft.

## Reserveren

De regels staan bovenin `api/start.php` en nergens anders:

| Instelling | Nu | Wat het doet |
|---|---|---|
| `RESERVERING_DAGEN` | 7 | hoe lang een reservering standaard geldt |
| `RESERVERING_MAX_DAGEN` | 14 | zo lang mag een docent hem hoogstens zetten |
| `RESERVERINGEN_PER_PERSOON` | 1 | zoveel stukken mag iemand tegelijk apart houden |

Pas je `RESERVERING_DAGEN` aan, zet dan dezelfde waarde in
`assets/js/lijsten.js`. Die wordt alleen gebruikt om in het venster de einddatum
te laten zien voordat je op reserveren drukt.

Een reservering hoort bij één persoon. Alleen die persoon, een docent of de
admin kan hem opheffen of het stuk uitgeven; een andere student krijgt een 403.
Het stuk blijft wel gewoon zichtbaar in de voorraad, met de naam erbij.

Er draait geen cronjob op de schoolserver. Verlopen reserveringen worden daarom
opgeruimd bij elk bezoek aan de voorraad of het overzicht: `verloop_reserveringen()`
in `api/start.php` zet alles over de datum terug naar `in_winkel`.

## Accounts en sessies

Elke aanvraag kijkt in de database of het account nog bestaat en of het
wachtwoord nog hetzelfde is. Verwijdert de admin een account, of zet hij een
nieuw wachtwoord, dan is die persoon bij de volgende klik uitgelogd. Met een
tijdelijk wachtwoord kan iemand niets anders dan eerst een eigen wachtwoord kiezen.

## Inloggen

Er zijn geen e-mailadressen. Een student vult op het inlogscherm zijn
**voornaam** en **achternaam** in. `inlognaam()` in `api/start.php` maakt daar
`voornaam.achternaam` van: accenten eraf, kleine letters, geen spaties of
leestekens. Die waarde staat in `login.gebruikersnaam`.

Zowel het inlogscherm als het aanmaakscherm gebruikt diezelfde functie. Pas je
hem aan, dan verandert het voor allebei tegelijk — anders kan iemand niet meer
inloggen met een account dat net is gemaakt.

`José Çelik` kan dus inloggen als "José Çelik" én als "Jose Celik".

**Twee mensen met exact dezelfde naam kunnen niet allebei inloggen.** Het
aanmaken wordt daarom geweigerd met de melding wie er al is. De docent zet er
dan iets bij (een tweede voornaam of een letter) en geeft die naam door.

## Logboek

`api/start.php` heeft `log_actie()`. Die wordt aangeroepen in `api/voorraad.php`
(reserveren, afzeggen, uitgeven, terugzetten, teruggevonden), in
`api/invoeren.php` en in `api/hertelling.php` (vermist na een telling, teruggevonden tijdens een telling). Mislukt het wegschrijven, dan gaat de handeling zelf gewoon
door en komt de fout in het serverlog: een kapot logboek mag niet betekenen dat
een student zijn jas niet mee kan krijgen.

De namen staan als tekst in de tabel, niet alleen als verwijzing naar `login`.
Verwijdert de admin later een account, dan blijft het logboek leesbaar.

De pagina is `logboek.html` en is **alleen voor de admin**. Wil je dat docenten
mogen meekijken, verander dan in `api/logboek.php` de regel
`vereis_rol('admin')` in `vereis_rol('docent', 'admin')` en in
`assets/js/logboek.js` de lijst `['admin']` in `['docent', 'admin']`.

## Special en Bijzonder zijn twee verschillende dingen

| | Wat het is | Waar |
|---|---|---|
| Categorie **Special** | een categorie zoals Blazers of Rokken, voor kleding die nergens in past | `category`, letter X, codes als `DXS1` |
| **Bijzonder** (het sterretje) | een vinkje op een kledingstuk: vintage, designer, zeldzaam | `clothing.special`, kolom 0 of 1 |

Het sterretje heette eerst ook "Special". Dat is hernoemd naar "Bijzonder" toen
de categorie erbij kwam, anders betekende hetzelfde woord twee dingen.

De **kolom** in de database heet nog `clothing.special`, en de filter in de
adresbalk ook (`?special=1`). Alleen de tekst op het scherm is veranderd.
