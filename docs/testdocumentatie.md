# Testdocumentatie — This is Free Fashion, voorraadsysteem

Versie: oplevering, 17 december 2026
Project: voorraadsysteem voor de gratis kledingshop van Zadkine (International Business & Fashion)

## 1. Doel

Dit document laat zien wat er is getest, hoe, en met welke uitkomst. Het is
bedoeld voor de opdrachtgever en de begeleider, en voor wie het systeem later
onderhoudt en opnieuw wil testen.

## 2. Testomgeving

| Onderdeel | Versie |
|---|---|
| Webserver | XAMPP 8.2.12 (Apache 2.4.58) en de ingebouwde PHP-server |
| PHP | 8.2.12 |
| Database | MariaDB 10.4.32 |
| Browser | Google Chrome (ook headless, voor schermafbeeldingen en metingen) |
| Schermbreedtes | 360 px en 390 px (telefoon), 1280 px (laptop) |

Testgegevens zijn na het testen verwijderd. De database is bij oplevering leeg,
op de categorieën, de items en het admin-account na.

## 3. Aanpak

1. **Functionele tests (API).** Elke handeling is via de server aangeroepen, zoals
   de website dat doet, met accounts van alle drie de rollen (student, docent, admin)
   en zonder account. Gecontroleerd: het antwoord, de foutmelding en wat er in de
   database is veranderd.
2. **Browsertests.** Formulieren zijn in de browser ingevuld en verstuurd, om te zien
   wat een gebruiker op het scherm ziet.
3. **Externe testronde.** Een tester heeft het systeem met de hand getest, met
   foute invoer, grenswaarden, dubbelklikken, alle rollen en een server die eruit lag.
   De bevindingen staan in hoofdstuk 5. Alles uit "eerst oplossen" is opgelost en hertest.
4. **Mobiel.** Elke pagina is op 360 en 390 px gemeten: steekt er iets buiten het scherm?
   Daarna is met schermafbeeldingen gecontroleerd hoe het eruitziet.
5. **Codecontrole.** Alle PHP-bestanden met `php -l`, alle JavaScript met `node --check`.

## 4. Testgevallen en resultaten

Legenda: ✅ geslaagd.

### 4.1 Inloggen en accounts

| # | Test | Verwacht | Resultaat |
|---|---|---|---|
| A1 | Inloggen met juiste voor- en achternaam en wachtwoord | Doorgestuurd naar het overzicht (admin: accounts) | ✅ |
| A2 | Fout wachtwoord | Melding "Naam of wachtwoord klopt niet.", formulier blijft staan | ✅ |
| A3 | Hoofdletters en spaties in de naam | Inloggen lukt toch | ✅ |
| A4 | Naam met accent (José) met en zonder accent intypen | Inloggen lukt allebei | ✅ |
| A5 | Zes keer fout binnen een minuut | Na vijf pogingen een wachttijd (429) | ✅ |
| A6 | Account aanmaken met een naam die al bestaat | Geweigerd met uitleg | ✅ |
| A7 | Tijdelijk wachtwoord, daarna een pagina openen zonder te wijzigen | Teruggestuurd naar "Nieuw wachtwoord" | ✅ |
| A8 | Nieuw wachtwoord gelijk aan het oude, of alleen spaties | Geweigerd | ✅ |
| A9 | Zelf wachtwoord wijzigen via het menu zonder het huidige | Geweigerd; met het huidige lukt het | ✅ |
| A10 | Admin geeft een docent een nieuw wachtwoord terwijl die is ingelogd | Docent is bij de volgende klik uitgelogd | ✅ |
| A11 | Account verwijderen dat al kleding heeft gereserveerd en uitgegeven | Verwijderd; de reservering hangt weer in de winkel | ✅ |
| A12 | Verwijderd account probeert verder te werken | Uitgelogd (401) | ✅ |
| A13 | Tijdelijke wachtwoorden (20.000 keer gemaakt) | Nooit korter dan 10 tekens | ✅ |
| A14 | Kopieerknop naast het wachtwoord (formulier en venster) | Kopieert precies het getoonde wachtwoord, knop wordt een vinkje | ✅ |

### 4.2 Rechten

| # | Test | Verwacht | Resultaat |
|---|---|---|---|
| R1 | Elke pagina zonder in te loggen | Niets te zien, terug naar inloggen | ✅ |
| R2 | Student opent docent- of adminfuncties | Geweigerd (403) | ✅ |
| R3 | Student probeert het gereserveerde stuk van een ander uit te geven | Geweigerd met de naam van wie het is; student blijft op de pagina | ✅ |
| R4 | Student ziet bij andermans reservering geen knoppen | Geen knoppen; docent en admin zien ze wel | ✅ |
| R5 | Logboek als student of docent | Geweigerd; alleen de admin | ✅ |
| R6 | `.git`, `includes/`, `database/`, oude prototypepagina's via de browser | 404 (getest op Apache) | ✅ |

### 4.3 Kleding invoeren

| # | Test | Verwacht | Resultaat |
|---|---|---|---|
| I1 | Kledingstuk invoeren | Code als DBB1, melding "Opgeslagen", terug naar de keuze Dames/Heren | ✅ |
| I2 | Drie keer snel op Opslaan drukken | Precies één kledingstuk | ✅ |
| I3 | Maat die niet bestaat ("HUGE"), of een maat van een ander maattype | Geweigerd | ✅ |
| I4 | Kleur of staat die niet in de lijst staat | Geweigerd | ✅ |
| I5 | Na opslaan | Kleur, staat, merk en "bijzonder" staan weer op de standaardwaarde | ✅ |
| I6 | Categorie Special | Code als DXS1, te zien in de voorraad | ✅ |

### 4.4 Voorraad, reserveren en uitgeven

| # | Test | Verwacht | Resultaat |
|---|---|---|---|
| V1 | Student reserveert een stuk | Gereserveerd voor 7 dagen, op zijn naam | ✅ |
| V2 | Student reserveert een tweede stuk | Geweigerd: één tegelijk | ✅ |
| V3 | Docent reserveert voor een student, 1–14 dagen | Lukt; 0, 15 of 30 dagen geweigerd | ✅ |
| V4 | Reservering over de datum | Hangt vanzelf weer in de winkel | ✅ |
| V5 | Uitgeven van een gereserveerd stuk | Gaat naar degene voor wie het hing | ✅ |
| V6 | Snel uitgeven met de code van een stuk dat al is uitgegeven | Melding, geen venster | ✅ |
| V7 | Docent geeft uit zonder iemand te kiezen | Kan niet: eerst kiezen wie het meekrijgt | ✅ |
| V8 | Zoeken op "rood dames" (meerdere woorden) | Vindt rode damesstukken | ✅ |
| V9 | Zoeken op `%` | Geen resultaten (geen "alles") | ✅ |
| V10 | Code aanklikken | Venster met alle gegevens van het stuk | ✅ |
| V11 | Vermist stuk dat gereserveerd was, wordt teruggevonden en uitgegeven aan een ander | Gaat naar die ander, niet naar de oude reserveerder | ✅ |
| V12 | Server onbereikbaar | Melding "De server is niet bereikbaar" | ✅ |
| V13 | Cijfers op het overzicht en de voorraad | Gelijk ("in de winkel" zonder reserveringen) | ✅ |
| V14 | Student of docent probeert een kledingstuk te verwijderen | Geweigerd; alleen de admin ziet "Verwijderen uit voorraad" | ✅ |
| V15 | Admin verwijdert een kledingstuk (ook uitgegeven, of na een telling) | Na bevestiging weg; staat in het logboek | ✅ |
| V16 | Admin verwijdert een stuk dat in een lopende telling zit | Geweigerd: eerst de telling afronden of annuleren | ✅ |

### 4.5 Hertelling

| # | Test | Verwacht | Resultaat |
|---|---|---|---|
| H1 | Telling starten (hele winkel, afdeling, categorie) | Lijst van alles wat er hoort te hangen | ✅ |
| H2 | Stuk uitgeven tijdens de telling, daarna afronden | Blijft "uitgegeven", wordt niet "vermist" | ✅ |
| H3 | Afronden | Eerst een bevestiging met het aantal; niet-gevonden stukken worden "vermist" en komen in het logboek | ✅ |
| H4 | Telling annuleren | Niets verandert aan de voorraad | ✅ |
| H5 | Vermist stuk scannen tijdens een telling | "Teruggevonden", staat weer in de winkel | ✅ |
| H6 | Code die niet bestaat scannen | Melding, telling loopt door | ✅ |

### 4.6 Events, classificaties en logboek

| # | Test | Verwacht | Resultaat |
|---|---|---|---|
| E1 | Event met een datum in het verleden | Geweigerd | ✅ |
| E2 | Tijd 25:99 of datum 31 februari | Geweigerd | ✅ |
| C1 | Categorie of item met een naam die al bestaat | Duidelijke melding (geen databasefout) | ✅ |
| C2 | Naam langer dan 30 tekens | Melding; het veld laat ook niet meer toe | ✅ |
| C3 | Letter die al in gebruik is | Melding met de categorie die hem heeft | ✅ |
| C4 | Docent probeert een categorie te verwijderen | Geweigerd; alleen de admin ziet en mag de verwijderknoppen | ✅ |
| C5 | Admin verwijdert een item of categorie waar nog kleding onder hangt (ook uitgegeven) | Geweigerd met het aantal kledingstukken | ✅ |
| C6 | Admin verwijdert een categorie zonder kleding | Na bevestiging weg, samen met de items erin; staat in het logboek | ✅ |
| L1 | Invoeren, reserveren, uitgeven, terugzetten, vermist, teruggevonden | Elk komt in het logboek met wie, wat en wanneer | ✅ |
| L2 | Filters in het logboek (persoon, handeling, periode, zoeken) | Werken | ✅ |

### 4.7 Mobiel en weergave

| # | Test | Verwacht | Resultaat |
|---|---|---|---|
| M1 | Alle 8 pagina's op 360 en 390 px | Niets steekt buiten het scherm | ✅ |
| M2 | Menu op de telefoon | Smalle balk met knop "Menu"; klapt open en dicht (ook met Escape) | ✅ |
| M3 | Filters in de voorraad op de telefoon | Ingeklapt achter "Filters" | ✅ |
| M4 | Melding na opslaan op de telefoon | Over de volle breedte, niets afgesneden | ✅ |
| M5 | Wisselen van pagina | Het magenta blok schuift naar het nieuwe menu-item en de inhoud vervaagt. Komt de animatie niet op gang, dan gaat de pagina na 0,45 s toch open | ✅ |
| M6 | "Minder beweging" aan in het besturingssysteem | Geen animaties, alles werkt | ✅ |
| M7 | Animatie twee keer vlak na elkaar gestart (bijv. Hertelling laden) | Tekst eindigt volledig zwart, niet half doorzichtig (grijs) | ✅ |
| M8 | Invoeren met de muis door de stappen klikken | Geen focusrand die steeds verschijnt; met Tab gaat de focus wel mee | ✅ |

## 5. Externe testronde: bevindingen en oplossing

| Bevinding | Ernst | Opgelost |
|---|---|---|
| Hertelling zette uitgegeven kleding op "vermist" | Hoog | ✅ H2 |
| Fout wachtwoord gaf geen melding | Hoog | ✅ A2 |
| Dubbelklik op Opslaan maakte een extra kledingstuk | Hoog | ✅ I2 |
| Telling afronden zonder bevestiging, niet te annuleren | Hoog | ✅ H3, H4 |
| Gebruikt account niet te verwijderen | Hoog | ✅ A11 |
| Verwijderd account bleef ingelogd; reset beëindigde sessies niet | Hoog | ✅ A10, A12 |
| Verplicht wachtwoord wijzigen was over te slaan | Hoog | ✅ A7, A8 |
| Verborgen reservering na vermist/teruggevonden | Middel | ✅ V11 |
| Vermist stuk tijdens telling werd geweigerd | Middel | ✅ H5 |
| Cijfers overzicht en voorraad verschilden | Middel | ✅ V13 |
| Maat "HUGE" en tijd 25:99 geaccepteerd | Middel | ✅ I3, E2 |
| Events in het verleden verdwenen | Middel | ✅ E1 |
| Dubbele classificatienaam gaf databasefout | Middel | ✅ C1, C2 |
| Student werd weggestuurd bij andermans reservering | Laag | ✅ R3, R4 |
| Snel uitgeven: opende bij uitgegeven stuk, "Voor mijzelf" vooraf gekozen | Laag | ✅ V6, V7 |
| Kleur en staat bleven staan voor het volgende stuk | Laag | ✅ I5 |
| Zoeken op twee woorden en op `%` | Laag | ✅ V8, V9 |
| Geen melding als de server eruit lag | Laag | ✅ V12 |
| `.git` publiek bereikbaar | Hoog | ✅ R6 |
| Geen link om je wachtwoord te wijzigen | Laag | ✅ A9 |
| Inlogpagina's verwezen naar de docent i.p.v. de beheerder | Laag | ✅ |

## 6. Niet getest en bekende beperkingen

- **Niet getest:** Safari en Firefox, echte telefoons (alleen schermbreedtes in Chrome),
  meerdere mensen precies tegelijk, de echte schoolserver met HTTPS.
- **Kopiëren:** de kopieerknop is getest met een nagebootst klembord. Op een server
  zonder HTTPS gebruikt hij een oudere methode die de meeste browsers nog ondersteunen.
- **Niet gebouwd:** kledingstukken, classificaties, events en accounts aanpassen.
  Dat kan nu alleen door te verwijderen en opnieuw in te voeren.
- **Codes:** verwijder je het laatst ingevoerde stuk (bijv. DAB3), dan krijgt het
  volgende stuk van die soort weer DAB3. In het logboek staan dan twee stukken met die code.

## 7. Zelf opnieuw testen

Na een installatie volstaat deze rondgang van ongeveer tien minuten:

1. Log in als admin (`admin` / `admin` / `adminFREE`) en maak een docent en een student aan.
2. Log in als docent, voer drie kledingstukken in.
3. Log in als student, reserveer er één. Probeer een tweede: dat moet geweigerd worden.
4. Als docent: start een hertelling, tel er één, geef er één uit, rond af. Alleen het
   derde stuk mag op "vermist" staan.
5. Controleer in het logboek (admin) dat alle handelingen erin staan.
6. Open `/.git/config` en `/database/tffs_oplevering.sql` in de browser: beide moeten 404 geven.
7. Verwijder daarna de testaccounts; de testkleding kan alleen via de database weg.
