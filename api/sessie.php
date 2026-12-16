<?php
require __DIR__ . '/start.php';

$in    = vereis_post();
$actie = (string) ($in['actie'] ?? '');

if ($actie === 'uitloggen') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    uit(['ok' => true, 'naar' => 'index.html']);
}

if ($actie === 'inloggen') {
    // Inloggen gaat op voor- en achternaam; daar maken we de inlognaam van.
    $naam = inlognaam((string) ($in['voornaam'] ?? ''), (string) ($in['achternaam'] ?? ''));
    $ip   = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

    // Na vijf mislukte pogingen binnen een minuut moet je wachten.
    // Op e-mail en IP samen, zodat niemand andermans account kan dichtzetten.
    $rem = rij('SELECT COUNT(*) AS pogingen,
                       60 - TIMESTAMPDIFF(SECOND, MIN(moment), NOW()) AS seconden
                FROM inlogpogingen
                WHERE gebruikersnaam = ? AND ip = ? AND moment > DATE_SUB(NOW(), INTERVAL 1 MINUTE)',
               [$naam, $ip]);

    if ((int) $rem['pogingen'] >= 5) {
        uit(['fout' => 'Te veel pogingen. Wacht ' . max(1, (int) $rem['seconden']) . ' seconden.'], 429);
    }

    $r = rij('SELECT loginID, voornaam, achternaam, rol, klas, password, moet_wachtwoord_wijzigen
              FROM login WHERE gebruikersnaam = ?', [$naam]);

    // Niet verklappen welke van de twee fout is.
    if (!$r || !password_verify((string) ($in['wachtwoord'] ?? ''), $r['password'])) {
        doe('INSERT INTO inlogpogingen (gebruikersnaam, ip) VALUES (?, ?)', [$naam, $ip]);
        doe('DELETE FROM inlogpogingen WHERE moment < DATE_SUB(NOW(), INTERVAL 1 DAY)');
        // 422 en geen 401: een 401 stuurt de browser terug naar het inlogscherm
        // en dan ziet niemand de melding.
        uit(['fout' => 'Naam of wachtwoord klopt niet.'], 422);
    }

    // Gelukt, dus de teller mag leeg.
    doe('DELETE FROM inlogpogingen WHERE gebruikersnaam = ? AND ip = ?', [$naam, $ip]);

    session_regenerate_id(true);
    zet_gebruiker($r);
    doe('UPDATE login SET laatst_ingelogd = NOW() WHERE loginID = ?', [$r['loginID']]);

    uit(['ok' => true, 'naar' => (int) $r['moet_wachtwoord_wijzigen'] === 1
        ? 'wachtwoord-wijzigen.html'
        : ($r['rol'] === 'admin' ? 'accounts.html' : 'overzicht.html')]);
}

if ($actie === 'wachtwoord') {
    $g     = vereis_login(true);
    $nieuw = (string) ($in['nieuw'] ?? '');
    $nu    = rij('SELECT password FROM login WHERE loginID = ?', [$g['id']]);

    // Wie zelf zijn wachtwoord wijzigt, bevestigt eerst het oude. Na een
    // tijdelijk wachtwoord hoeft dat niet: dat is net bij het inloggen gebeurd.
    if (!$g['moet_wijzigen'] && !password_verify((string) ($in['huidig'] ?? ''), $nu['password'])) {
        uit(['fout' => 'Je huidige wachtwoord klopt niet.'], 422);
    }
    if (mb_strlen(trim($nieuw)) < 8 || preg_match('/^\s|\s$/u', $nieuw)) {
        uit(['fout' => 'Het wachtwoord moet minstens 8 tekens hebben, zonder spaties aan het begin of eind.'], 422);
    }
    if ($nieuw !== (string) ($in['herhaal'] ?? '')) {
        uit(['fout' => 'De twee wachtwoorden zijn niet gelijk.'], 422);
    }
    if (password_verify($nieuw, $nu['password'])) {
        uit(['fout' => 'Kies een ander wachtwoord dan je huidige.'], 422);
    }

    $hash = password_hash($nieuw, PASSWORD_DEFAULT);
    doe('UPDATE login SET password = ?, moet_wachtwoord_wijzigen = 0 WHERE loginID = ?', [$hash, $g['id']]);

    // Andere sessies van dit account zijn nu uitgelogd; deze blijft ingelogd.
    session_regenerate_id(true);
    zet_gebruiker(['loginID' => $g['id'], 'password' => $hash]);

    uit(['ok' => true, 'naar' => $g['rol'] === 'admin' ? 'accounts.html' : 'overzicht.html']);
}

uit(['fout' => 'Onbekende actie.'], 400);
