<?php
require __DIR__ . '/start.php';

$g = vereis_login();

if (isset($_GET['volgende'])) {
    $prefix = strtoupper(preg_replace('/[^A-Z]/i', '', (string) $_GET['volgende']));
    $r = rij('SELECT COALESCE(MAX(volgnummer), 0) + 1 AS nummer FROM clothing WHERE prefix = ?', [$prefix]);
    uit(['code' => $prefix . $r['nummer']]);
}

$in = vereis_post();

$item = rij("SELECT ct.clothingTypeID, LEFT(c.afdeling, 1) AS afdeling,
                    c.letter AS catletter, ct.letter AS itemletter
             FROM clothingType ct
             JOIN clothingType_category tc ON tc.clothingTypeID = ct.clothingTypeID
             JOIN category c ON c.categoryID = tc.categoryID
             WHERE ct.clothingTypeID = ?", [(int) ($in['item_id'] ?? 0)]);

if (!$item) {
    uit(['fout' => 'Kies eerst een item.'], 422);
}

$maat  = trim((string) ($in['maat'] ?? ''));
$kleur = trim((string) ($in['kleur'] ?? ''));
$staat = trim((string) ($in['staat'] ?? ''));
$merk  = trim((string) ($in['merk'] ?? ''));

$maattype = (string) ($in['maattype'] ?? '');

if ($maat === '' || $kleur === '' || $staat === '') {
    uit(['fout' => 'Vul maat, kleur en staat in.'], 422);
}
// Alleen wat in de keuzelijsten staat. De browser is aan te passen, de server niet.
if (!in_array($maat, maten_voor($maattype), true)) {
    uit(['fout' => 'Kies een maat uit de lijst.'], 422);
}
if (!in_array($kleur, KLEUREN, true) || !in_array($staat, STATEN, true)) {
    uit(['fout' => 'Kies een kleur en staat uit de lijst.'], 422);
}
if (mb_strlen($merk) > 60) {
    uit(['fout' => 'Merk mag maximaal 60 tekens zijn.'], 422);
}

$prefix = $item['afdeling'] . $item['catletter'] . $item['itemletter'];

// In een transactie, anders kunnen twee mensen tegelijk hetzelfde nummer krijgen.
db()->beginTransaction();
$nummer = (int) rij('SELECT COALESCE(MAX(volgnummer), 0) + 1 AS nummer
                     FROM clothing WHERE prefix = ? FOR UPDATE', [$prefix])['nummer'];
$code   = $prefix . $nummer;

doe('INSERT INTO clothing
     (code, prefix, volgnummer, clothingTypeID, maattype, maatID, kleur, staat, merk, special,
      week, jaar, weekAmount, ingevoerd_door)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
      WEEK(CURDATE(), 3), FLOOR(YEARWEEK(CURDATE(), 3) / 100), WEEK(CURDATE(), 3), ?)', [
    $code, $prefix, $nummer, $item['clothingTypeID'],
    $maattype, maat_id($maat), $kleur, $staat,
    $merk !== '' ? $merk : null,
    !empty($in['special']) ? 1 : 0,
    $g['id'],
]);
db()->commit();

$soort = rij('SELECT typeName FROM clothingType WHERE clothingTypeID = ?', [$item['clothingTypeID']]);
log_actie($g, 'invoeren', $code, $soort['typeName'] ?? null);

uit(['ok' => true, 'code' => $code, 'afdeling' => $item['afdeling']]);
