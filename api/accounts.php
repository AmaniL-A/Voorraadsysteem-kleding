<?php
require __DIR__ . '/start.php';

$ik = vereis_rol('admin');

function tijdelijk_wachtwoord(): string
{
    $woorden = ['Katoen', 'Denim', 'Linnen', 'Wol', 'Zijde', 'Fluweel', 'Canvas', 'Tweed',
                'Flanel', 'Satijn', 'Corduroy', 'Kasjmier', 'Jersey', 'Ribfluweel'];
    $woord = $woorden[random_int(0, count($woorden) - 1)];

    // Vroeger stonden er altijd twee cijfers achter. Bij een kort woord als "Wol"
    // werd het wachtwoord daardoor te kort en weigerde het aanmaken.
    // Nu vullen we aan met zoveel cijfers als nodig: nooit minder dan twee.
    $aantal  = max(2, WACHTWOORD_MINIMUM - strlen($woord) - 2);
    $cijfers = '';
    for ($i = 0; $i < $aantal; $i++) {
        $cijfers .= random_int(0, 9);
    }

    return $woord . '-' . $cijfers . '!';
}

if (isset($_GET['nieuw_wachtwoord'])) {
    uit(['wachtwoord' => tijdelijk_wachtwoord()]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in    = vereis_post();
    $actie = (string) ($in['actie'] ?? 'aanmaken');
    $id    = (int) ($in['id'] ?? 0);

    if ($actie === 'verwijderen') {
        if ($id === (int) $ik['id']) {
            uit(['fout' => 'Je kunt je eigen account niet verwijderen.'], 422);
        }
        // Wat voor deze persoon apart hing, hangt weer gewoon in de winkel.
        // De rest van de verwijzingen maakt de database zelf leeg (migratie 009).
        db()->beginTransaction();
        doe("UPDATE clothing
                SET status = 'in_winkel', gereserveerd_door = NULL, gereserveerd_op = NULL,
                    gereserveerd_voor = NULL, reservering_tot = NULL
              WHERE status = 'gereserveerd' AND gereserveerd_voor = ?", [$id]);
        $weg = doe("DELETE FROM login WHERE loginID = ? AND rol <> 'admin'", [$id]);
        db()->commit();

        if (!$weg) {
            uit(['fout' => 'Account niet gevonden.'], 404);
        }
        uit(['ok' => true]);
    }

    if ($actie === 'reset') {
        $wie = rij('SELECT voornaam, achternaam, gebruikersnaam FROM login WHERE loginID = ?', [$id]);
        if (!$wie) {
            uit(['fout' => 'Account niet gevonden.'], 404);
        }

        $ww = tijdelijk_wachtwoord();
        doe('UPDATE login SET password = ?, moet_wachtwoord_wijzigen = 1 WHERE loginID = ?',
            [password_hash($ww, PASSWORD_DEFAULT), $id]);

        uit(['ok' => true, 'wachtwoord' => $ww,
             'naam' => $wie['voornaam'] . ' ' . $wie['achternaam'],
             'inlognaam' => $wie['gebruikersnaam']]);
    }

    $rol        = ($in['rol'] ?? 'student') === 'docent' ? 'docent' : 'student';
    $voornaam   = trim((string) ($in['voornaam'] ?? ''));
    $achternaam = trim((string) ($in['achternaam'] ?? ''));
    $ww         = (string) ($in['wachtwoord'] ?? '');

    if ($voornaam === '' || $achternaam === '') {
        uit(['fout' => 'Vul een voornaam en achternaam in.'], 422);
    }
    if (strlen($ww) < WACHTWOORD_MINIMUM) {
        uit(['fout' => 'Het tijdelijke wachtwoord moet minstens '
                     . WACHTWOORD_MINIMUM . ' tekens hebben.'], 422);
    }

    // De inlognaam komt uit de naam. Klas vult de school later zelf aan.
    $naam = inlognaam($voornaam, $achternaam);

    if ($naam === '.' || $naam === '') {
        uit(['fout' => 'Die naam levert geen bruikbare inlognaam op. Gebruik letters.'], 422);
    }

    // Twee mensen met dezelfde naam kunnen niet allebei op naam inloggen.
    // Daarom weigeren we het, in plaats van een account te maken waar
    // niemand mee binnenkomt.
    $bestaat = rij('SELECT voornaam, achternaam FROM login WHERE gebruikersnaam = ?', [$naam]);
    if ($bestaat) {
        uit(['fout' => 'Er is al een ' . $bestaat['voornaam'] . ' ' . $bestaat['achternaam']
                     . '. Zet er iets bij waarmee je ze uit elkaar houdt, bijvoorbeeld een'
                     . ' tweede voornaam of een letter, en geef die naam door aan de student.'], 422);
    }

    doe('INSERT INTO login (voornaam, achternaam, gebruikersnaam, password, rol, klas, moet_wachtwoord_wijzigen)
         VALUES (?, ?, ?, ?, ?, NULL, ?)', [
        $voornaam, $achternaam, $naam, password_hash($ww, PASSWORD_DEFAULT),
        $rol, !empty($in['moet_wijzigen']) ? 1 : 0,
    ]);
    uit(['ok' => true, 'naam' => $voornaam . ' ' . $achternaam, 'rol' => $rol,
         'inlognaam' => $naam, 'wachtwoord' => $ww]);
}

$rol  = in_array($_GET['rol'] ?? '', ['student', 'docent'], true) ? (string) $_GET['rol'] : null;
$zoek = trim((string) ($_GET['zoek'] ?? ''));

$waar = ["rol <> 'admin'", "CONCAT(voornaam, ' ', achternaam) LIKE ?"];
$p    = [like_term($zoek)];
if ($rol !== null) {
    $waar[] = 'rol = ?';
    $p[]    = $rol;
}

uit([
    'lijst' => rijen('SELECT loginID AS id, voornaam, achternaam, gebruikersnaam, rol, klas, laatst_ingelogd
                      FROM login WHERE ' . implode(' AND ', $waar) . '
                      ORDER BY voornaam, achternaam', $p),
    'cijfers' => rij("SELECT
            COALESCE(SUM(rol = 'student'), 0) AS studenten,
            COALESCE(SUM(rol = 'docent'), 0)  AS docenten,
            COALESCE(SUM(laatst_ingelogd >= NOW() - INTERVAL 7 DAY), 0) AS actief
        FROM login WHERE rol <> 'admin'"),
    'wachtwoord' => tijdelijk_wachtwoord(),
]);
