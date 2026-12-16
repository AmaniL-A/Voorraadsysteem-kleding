<?php
// Alleen toevoegen. De lijst zelf komt uit api/lijsten.php.
require __DIR__ . '/start.php';

vereis_rol('docent', 'admin');
$in = vereis_post();

$soort  = ($in['soort'] ?? 'categorie') === 'item' ? 'item' : 'categorie';
$naam   = trim((string) ($in['naam'] ?? ''));
$letter = strtoupper(substr(trim((string) ($in['letter'] ?? '')), 0, 1));

if ($naam === '') {
    uit(['fout' => 'Vul een naam in.'], 422);
}
if (mb_strlen($naam) > 30) {
    uit(['fout' => 'Een naam mag maximaal 30 tekens zijn.'], 422);
}
if (!preg_match('/^[A-Z]$/', $letter)) {
    uit(['fout' => 'De letter moet één letter van A tot Z zijn.'], 422);
}

if ($soort === 'categorie') {
    $afdeling = in_array($in['afdeling'] ?? '', ['D', 'H'], true) ? $in['afdeling'] : 'D';
    $maattype = in_array($in['maattype'] ?? '', ['volw', 'kind', 'schoen', 'one'], true) ? $in['maattype'] : 'volw';

    $bezet = array_column(rijen('SELECT categoryName AS naam FROM category
                                 WHERE LEFT(afdeling, 1) = ? AND letter = ?', [$afdeling, $letter]), 'naam');
    if ($bezet) {
        uit(['fout' => $letter . ' is al van ' . implode(', ', $bezet) . '.'], 422);
    }

    $afdNaam = $afdeling === 'H' ? 'Heren' : 'Dames';
    if (rij('SELECT categoryID FROM category WHERE categoryName = ? AND afdeling = ?', [$naam, $afdNaam])) {
        uit(['fout' => 'Er is al een categorie ' . $naam . ' bij ' . $afdNaam . '.'], 422);
    }

    doe('INSERT INTO category (afdeling, categoryName, letter, maattype) VALUES (?, ?, ?, ?)',
        [$afdeling === 'H' ? 'Heren' : 'Dames', $naam, $letter, $maattype]);
    uit(['ok' => true, 'id' => (int) db()->lastInsertId(), 'soort' => 'categorie', 'naam' => $naam, 'letter' => $letter]);
}

$catId = (int) ($in['categorie'] ?? 0);
if (!$catId) {
    uit(['fout' => 'Kies een categorie voor het item.'], 422);
}

$bezet = array_column(rijen('SELECT ct.typeName AS naam FROM clothingType ct
                             JOIN clothingType_category tc ON tc.clothingTypeID = ct.clothingTypeID
                             WHERE tc.categoryID = ? AND ct.letter = ?', [$catId, $letter]), 'naam');
if ($bezet) {
    uit(['fout' => $letter . ' is al van ' . implode(', ', $bezet) . '.'], 422);
}

// De afdeling van het type volgt die van zijn categorie; een categorie is leidend.
$cat = rij('SELECT afdeling FROM category WHERE categoryID = ?', [$catId]);
if (!$cat) {
    uit(['fout' => 'Die categorie bestaat niet.'], 422);
}

// Een itemnaam bestaat maar één keer per afdeling, ook in een andere categorie.
if (rij('SELECT clothingTypeID FROM clothingType WHERE typeName = ? AND gender = ?', [$naam, $cat['afdeling']])) {
    uit(['fout' => 'Er is al een item ' . $naam . ' bij ' . $cat['afdeling'] . '.'], 422);
}

db()->beginTransaction();
doe('INSERT INTO clothingType (typeName, gender, letter) VALUES (?, ?, ?)',
    [$naam, $cat['afdeling'], $letter]);
doe('INSERT INTO clothingType_category (clothingTypeID, categoryID) VALUES (?, ?)',
    [(int) db()->lastInsertId(), $catId]);
db()->commit();
uit(['ok' => true, 'id' => $catId, 'soort' => 'item', 'naam' => $naam, 'letter' => $letter]);
