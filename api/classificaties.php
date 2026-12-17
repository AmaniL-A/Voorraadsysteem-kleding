<?php
// Toevoegen (docent en admin) en verwijderen (alleen admin).
// De lijst zelf komt uit api/lijsten.php.
require __DIR__ . '/start.php';

$g  = vereis_rol('docent', 'admin');
$in = vereis_post();

if (($in['actie'] ?? '') === 'verwijderen') {
    if ($g['rol'] !== 'admin') {
        uit(['fout' => 'Alleen de admin kan categorieën en items verwijderen.'], 403);
    }
    $id = (int) ($in['id'] ?? 0);

    if (($in['soort'] ?? '') === 'item') {
        $item = rij("SELECT ct.clothingTypeID AS id, ct.typeName AS naam, c.categoryName AS categorie, c.afdeling
                     FROM clothingType ct
                     JOIN clothingType_category tc ON tc.clothingTypeID = ct.clothingTypeID
                     JOIN category c ON c.categoryID = tc.categoryID
                     WHERE ct.clothingTypeID = ?", [$id]);
        if (!$item) {
            uit(['fout' => 'Dat item bestaat niet (meer).'], 404);
        }
        $types = [$id];
        $wat   = 'item ' . $item['afdeling'] . ' · ' . $item['categorie'] . ' · ' . $item['naam'];
    } else {
        $cat = rij('SELECT categoryID AS id, categoryName AS naam, afdeling FROM category WHERE categoryID = ?', [$id]);
        if (!$cat) {
            uit(['fout' => 'Die categorie bestaat niet (meer).'], 404);
        }
        $types = array_map('intval', array_column(
            rijen('SELECT clothingTypeID FROM clothingType_category WHERE categoryID = ?', [$id]), 'clothingTypeID'));
        $wat   = 'categorie ' . $cat['afdeling'] . ' · ' . $cat['naam'];
    }

    // Hangt er nog kleding onder (ook uitgegeven of vermist), dan niet:
    // die kleding zou anders nergens meer bij horen.
    if ($types) {
        $plek = implode(',', array_fill(0, count($types), '?'));
        $n = (int) rij("SELECT COUNT(*) AS n FROM clothing WHERE clothingTypeID IN ($plek)", $types)['n'];
        if ($n > 0) {
            uit(['fout' => 'Er ' . ($n === 1 ? 'hoort nog 1 kledingstuk' : "horen nog $n kledingstukken")
                         . ' bij ' . (isset($cat) ? 'deze categorie' : 'dit item')
                         . ' (ook uitgegeven of vermist telt mee). Verwijderen kan pas als er geen kleding meer bij hoort.'], 422);
        }
    }

    db()->beginTransaction();
    if ($types) {
        doe("DELETE FROM clothingType_category WHERE clothingTypeID IN ($plek)", $types);
        doe("DELETE FROM clothingType WHERE clothingTypeID IN ($plek)", $types);
    }
    if (isset($cat)) {
        // Een oude telling van deze categorie blijft bestaan, zonder verwijzing.
        doe('UPDATE hertellingen SET scope_categoryID = NULL WHERE scope_categoryID = ?', [$id]);
        doe('DELETE FROM category WHERE categoryID = ?', [$id]);
    }
    db()->commit();

    log_actie($g, 'classificatie_weg', null, $wat);
    uit(['ok' => true, 'wat' => $wat, 'items' => isset($cat) ? count($types) : 1]);
}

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
