<?php
require __DIR__ . '/start.php';

$g = vereis_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = vereis_post();
    if (!in_array($g['rol'], ['docent', 'admin'], true)) {
        uit(['fout' => 'Je hebt geen toegang tot die pagina.'], 403);
    }

    if (($in['actie'] ?? '') === 'verwijderen') {
        doe('DELETE FROM events WHERE eventID = ?', [(int) ($in['id'] ?? 0)]);
        uit(['ok' => true]);
    }

    $naam  = trim((string) ($in['naam'] ?? ''));
    $datum = (string) ($in['datum'] ?? '');
    $van = (string) ($in['start_tijd'] ?? '');
    $tot = (string) ($in['eind_tijd'] ?? '');

    if ($naam === '' || $datum === '') {
        uit(['fout' => 'Vul minstens een naam en een datum in.'], 422);
    }
    $d = DateTime::createFromFormat('!Y-m-d', $datum);
    if (!$d || $d->format('Y-m-d') !== $datum) {
        uit(['fout' => 'Die datum klopt niet.'], 422);
    }
    // Een event in het verleden zou nergens te zien zijn, en dus ook niet te verwijderen.
    if ($datum < date('Y-m-d')) {
        uit(['fout' => 'Die datum is al geweest. Kies vandaag of later.'], 422);
    }
    foreach ([$van, $tot] as $t) {
        if ($t !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $t)) {
            uit(['fout' => 'Een tijd moet tussen 00:00 en 23:59 liggen.'], 422);
        }
    }
    if (mb_strlen($naam) > 120 || mb_strlen(trim((string) ($in['locatie'] ?? ''))) > 120) {
        uit(['fout' => 'Naam en locatie mogen maximaal 120 tekens zijn.'], 422);
    }
    if ($van !== '' && $tot !== '' && $tot <= $van) {
        uit(['fout' => 'De eindtijd moet na de begintijd liggen.'], 422);
    }

    doe('INSERT INTO events (naam, datum, start_tijd, eind_tijd, locatie, omschrijving, aangemaakt_door)
         VALUES (?, ?, ?, ?, ?, ?, ?)', [
        $naam, $datum,
        $van ?: null,
        $tot ?: null,
        trim((string) ($in['locatie'] ?? '')) ?: null,
        trim((string) ($in['omschrijving'] ?? '')) ?: null,
        $g['id'],
    ]);
    uit(['ok' => true]);
}

uit([
    'magBeheren' => in_array($g['rol'], ['docent', 'admin'], true),
    'events'     => rijen('SELECT eventID AS id, naam, datum, start_tijd, eind_tijd, locatie, omschrijving
                           FROM events WHERE datum >= CURDATE() ORDER BY datum, start_tijd'),
]);
