<?php
// Basis voor alle endpoints: JSON, inlogcontrole en korte query-functies.
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

// Regels voor reserveren. Wil de winkel het anders, dan pas je het hier aan
// en nergens anders.
const RESERVERING_DAGEN        = 7;  // hoe lang een reservering standaard geldt
const RESERVERING_MAX_DAGEN    = 14; // zo lang mag een docent hem maximaal zetten
const RESERVERINGEN_PER_PERSOON = 1; // zoveel stukken mag iemand tegelijk apart houden

// Minimum voor het tijdelijke wachtwoord dat de site zelf maakt.
// De generator houdt zich hieraan, dus verhoog je dit, dan worden ze langer.
const WACHTWOORD_MINIMUM = 10;

// Eén regel in het logboek. Faalt dit, dan mag de handeling zelf niet stuklopen:
// een kapot logboek is vervelend, maar een student die zijn jas niet mee kan
// krijgen is erger. Daarom vangen we de fout op en schrijven hem naar het log.
function log_actie(array $door, string $actie, ?string $code = null,
                   ?string $item = null, ?string $betrof = null): void
{
    try {
        doe('INSERT INTO logboek (door_id, door_naam, door_rol, actie, code, item, betrof_naam)
             VALUES (?, ?, ?, ?, ?, ?, ?)', [
            (int) $door['id'],
            trim($door['voornaam'] . ' ' . $door['achternaam']),
            (string) $door['rol'],
            $actie, $code, $item, $betrof,
        ]);
    } catch (Throwable $e) {
        error_log('logboek: ' . $e->getMessage());
    }
}

// Van een naam naar een inlognaam: "José Çelik" wordt "jose.celik".
// Het inlogscherm en het aanmaakscherm gebruiken allebei deze functie, anders
// kan iemand niet inloggen met het account dat net voor hem is gemaakt.
function inlognaam(string $voornaam, string $achternaam): string
{
    $schoon = static function (string $tekst): string {
        // Accenten eraf, daarna alles weg wat geen letter of cijfer is.
        $zonder = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $tekst);
        return strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $zonder !== false ? $zonder : $tekst));
    };

    return trim($schoon($voornaam) . '.' . $schoon($achternaam), '.');
}

// Vaste keuzes. Moeten gelijk blijven aan assets/js/lijsten.js.
const KLEUREN = ['Zwart', 'Wit', 'Grijs', 'Beige', 'Bruin', 'Blauw', 'Denim', 'Groen',
                 'Rood', 'Roze', 'Paars', 'Geel', 'Oranje', 'Print / multicolor'];
const STATEN  = ['Nieuw met label', 'Zo goed als nieuw', 'Goed', 'Zichtbaar gedragen'];

function maten_voor(string $maattype): array
{
    return match ($maattype) {
        'volw'   => ['XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL', '4XL'],
        'kind'   => array_map('strval', range(50, 176, 6)),
        'schoen' => array_map('strval', range(20, 48)),
        'one'    => ['One size'],
        default  => [],
    };
}

// Een reservering geldt tot reservering_tot. Er draait geen cronjob op de
// schoolserver, dus ruimen we op bij elk bezoek.
function verloop_reserveringen(): void
{
    doe("UPDATE clothing
            SET status = 'in_winkel', gereserveerd_door = NULL, gereserveerd_op = NULL,
                gereserveerd_voor = NULL, reservering_tot = NULL
          WHERE status = 'gereserveerd' AND reservering_tot < NOW()");
}

// Zoekwoord voor LIKE: % en _ zijn dan gewone tekens.
function like_term(string $woord): string
{
    return '%' . addcslashes($woord, '%_\\') . '%';
}

// Statusnamen voor in een melding. In de database staan ze als sleutel.
const STATUS_TEKST = [
    'in_winkel'    => 'in de winkel',
    'gereserveerd' => 'gereserveerd',
    'uitgegeven'   => 'uitgegeven',
    'vermist'      => 'vermist',
];

set_exception_handler(function (Throwable $e) {
    error_log('api: ' . $e->getMessage());
    http_response_code(503);
    echo json_encode(['fout' => 'De database is niet bereikbaar.']);
});

function invoer(): array
{
    $d = json_decode((string) file_get_contents('php://input'), true);
    return is_array($d) ? $d : [];
}

function uit(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Met een tijdelijk wachtwoord mag je alleen eerst een eigen wachtwoord kiezen.
function vereis_login(bool $ookTijdelijk = false): array
{
    $g = gebruiker();
    if ($g === null) {
        uit(['fout' => 'Je bent niet ingelogd.'], 401);
    }
    if ($g['moet_wijzigen'] && !$ookTijdelijk) {
        uit(['fout' => 'Kies eerst een eigen wachtwoord.', 'naar' => 'wachtwoord-wijzigen.html'], 403);
    }
    return $g;
}

function vereis_rol(string ...$rollen): array
{
    $g = vereis_login();
    if (!in_array($g['rol'], $rollen, true)) {
        uit(['fout' => 'Je hebt geen toegang tot die pagina.'], 403);
    }
    return $g;
}

function vereis_post(): array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        uit(['fout' => 'Alleen POST.'], 405);
    }
    if (!hash_equals(csrf_token(), (string) ($_SERVER['HTTP_X_CSRF'] ?? ''))) {
        uit(['fout' => 'Ongeldig verzoek. Herlaad de pagina.'], 400);
    }
    return invoer();
}

// Maten staan in een eigen tabel met een FK. Een onbekende maat komt erbij.
function maat_id(string $maat): int
{
    $r = rij('SELECT maatID FROM maten WHERE maat = ?', [$maat]);
    if ($r) {
        return (int) $r['maatID'];
    }
    doe('INSERT INTO maten (maat) VALUES (?)', [$maat]);
    return (int) db()->lastInsertId();
}

function rijen(string $sql, array $waarden = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($waarden);
    return $stmt->fetchAll();
}

function rij(string $sql, array $waarden = []): ?array
{
    return rijen($sql, $waarden)[0] ?? null;
}

function doe(string $sql, array $waarden = []): int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($waarden);
    return $stmt->rowCount();
}
