<?php
require __DIR__ . '/start.php';

$g = vereis_login();

verloop_reserveringen();

// Een docent of admin mag voor een ander reserveren en andermans reservering opheffen.
$staf = in_array($g['rol'], ['docent', 'admin'], true);

// De namenlijst voor het keuzemenu in het reserveervenster.
if (isset($_GET['personen'])) {
    if (!$staf) {
        uit(['fout' => 'Alleen een docent kan voor iemand anders reserveren.'], 403);
    }
    uit(['personen' => rijen("SELECT loginID AS id, CONCAT(voornaam, ' ', achternaam) AS naam, rol, klas
                              FROM login WHERE rol <> 'admin'
                              ORDER BY voornaam, achternaam")]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in    = vereis_post();
    $code  = trim((string) ($in['code'] ?? ''));
    $actie = (string) ($in['actie'] ?? '');

    $stuk = rij("SELECT k.clothingID, k.code, k.status, k.gereserveerd_voor, m.maat,
                        ct.typeName AS item,
                        CONCAT(gv.voornaam, ' ', gv.achternaam) AS voor_naam
                 FROM clothing k
                 JOIN clothingType ct ON ct.clothingTypeID = k.clothingTypeID
                 JOIN maten m ON m.maatID = k.maatID
                 LEFT JOIN login gv ON gv.loginID = k.gereserveerd_voor
                 WHERE UPPER(k.code) = UPPER(?)", [$code]);

    if (!$stuk) {
        uit(['fout' => $code . ' bestaat niet. Controleer de code.'], 404);
    }

    $toegestaan = [
        'uitgeven'        => ['in_winkel', 'gereserveerd'],
        'reserveren'      => ['in_winkel'],
        'reservering_weg' => ['gereserveerd'],
        'terugzetten'     => ['uitgegeven'],
        'gevonden'        => ['vermist'],
        'verwijderen'     => ['in_winkel', 'gereserveerd', 'uitgegeven', 'vermist'],
    ];
    if (!isset($toegestaan[$actie]) || !in_array($stuk['status'], $toegestaan[$actie], true)) {
        uit(['fout' => $stuk['code'] . ' staat op ' . STATUS_TEKST[$stuk['status']] . '. Dat kan niet.'], 422);
    }

    // Een gereserveerd stuk hoort bij één persoon. Een ander komt er niet aan.
    if ($stuk['status'] === 'gereserveerd' && !$staf
        && (int) $stuk['gereserveerd_voor'] !== (int) $g['id']) {
        uit(['fout' => $stuk['code'] . ' is gereserveerd voor ' . ($stuk['voor_naam'] ?: 'iemand anders')
                     . '. Alleen die persoon of een docent kan er iets mee.'], 403);
    }

    // Verwijderen: alleen de admin, bijvoorbeeld voor iets dat per ongeluk of dubbel is ingevoerd.
    if ($actie === 'verwijderen') {
        if ($g['rol'] !== 'admin') {
            uit(['fout' => 'Alleen de admin kan kledingstukken verwijderen.'], 403);
        }
        $inTelling = rij('SELECT 1 FROM hertelling_regels r
                          JOIN hertellingen h ON h.hertellingID = r.hertellingID
                          WHERE r.clothingID = ? AND h.afgerond_op IS NULL', [$stuk['clothingID']]);
        if ($inTelling) {
            uit(['fout' => $stuk['code'] . ' zit in de telling die nu loopt. Rond die eerst af of annuleer hem.'], 422);
        }

        db()->beginTransaction();
        doe('DELETE FROM hertelling_regels WHERE clothingID = ?', [$stuk['clothingID']]);
        doe('DELETE FROM clothing WHERE clothingID = ?', [$stuk['clothingID']]);
        db()->commit();

        log_actie($g, 'verwijderd', $stuk['code'], $stuk['item']);
        uit(['ok' => true, 'code' => $stuk['code'], 'actie' => $actie, 'item' => $stuk['item'], 'maat' => $stuk['maat']]);
    }

    if ($actie === 'reserveren') {
        // Een student reserveert voor zichzelf, een docent mag iemand kiezen.
        $voor  = $staf ? (int) ($in['voor'] ?? $g['id']) : (int) $g['id'];
        $dagen = $staf ? (int) ($in['dagen'] ?? RESERVERING_DAGEN) : RESERVERING_DAGEN;

        if ($dagen < 1 || $dagen > RESERVERING_MAX_DAGEN) {
            uit(['fout' => 'Kies tussen 1 en ' . RESERVERING_MAX_DAGEN . ' dagen.'], 422);
        }

        $persoon = rij('SELECT loginID, voornaam, achternaam FROM login WHERE loginID = ?', [$voor]);
        if (!$persoon) {
            uit(['fout' => 'Die persoon bestaat niet.'], 422);
        }

        // Eén stuk tegelijk apart houden, anders hangt de halve winkel vol.
        $lopend = rij("SELECT COUNT(*) AS n, MIN(code) AS eerste
                       FROM clothing WHERE status = 'gereserveerd' AND gereserveerd_voor = ?", [$voor]);

        if ((int) $lopend['n'] >= RESERVERINGEN_PER_PERSOON) {
            $naam = $voor === (int) $g['id'] ? 'Je hebt' : $persoon['voornaam'] . ' heeft';
            uit(['fout' => $naam . ' al een stuk gereserveerd (' . $lopend['eerste']
                         . '). Haal die eerst op of zeg de reservering af.'], 422);
        }

        doe("UPDATE clothing
                SET status = 'gereserveerd', gereserveerd_op = NOW(), gereserveerd_door = ?,
                    gereserveerd_voor = ?, reservering_tot = DATE_ADD(NOW(), INTERVAL $dagen DAY)
              WHERE clothingID = ?", [$g['id'], $voor, $stuk['clothingID']]);

        $tot = rij('SELECT reservering_tot FROM clothing WHERE clothingID = ?', [$stuk['clothingID']]);

        log_actie($g, 'reserveren', $stuk['code'], $stuk['item'],
                  $persoon['voornaam'] . ' ' . $persoon['achternaam']);

        uit([
            'ok' => true, 'code' => $stuk['code'], 'actie' => $actie,
            'item' => $stuk['item'], 'maat' => $stuk['maat'],
            'voor' => $persoon['voornaam'] . ' ' . $persoon['achternaam'],
            'tot'  => $tot['reservering_tot'], 'dagen' => $dagen,
        ]);
    }

    if ($actie === 'uitgeven') {
        // Was het gereserveerd, dan gaat het naar degene voor wie het hing.
        // Anders mag een docent iemand kiezen; een student krijgt het zelf.
        $aan = $stuk['status'] === 'gereserveerd' ? (int) $stuk['gereserveerd_voor'] : 0;
        if (!$aan) {
            $aan = $staf ? (int) ($in['aan'] ?? 0) : (int) $g['id'];
        }
        if ($aan && !rij('SELECT loginID FROM login WHERE loginID = ?', [$aan])) {
            uit(['fout' => 'Die persoon bestaat niet.'], 422);
        }

        doe("UPDATE clothing
                SET status = 'uitgegeven', uitgegeven_op = NOW(), uitgegeven_door = ?,
                    uitgegeven_aan = ?, gereserveerd_door = NULL, gereserveerd_op = NULL,
                    gereserveerd_voor = NULL, reservering_tot = NULL
              WHERE clothingID = ?", [$g['id'], $aan ?: null, $stuk['clothingID']]);

        $naam = $aan ? rij("SELECT CONCAT(voornaam, ' ', achternaam) AS naam FROM login WHERE loginID = ?", [$aan])['naam'] : null;

        log_actie($g, 'uitgeven', $stuk['code'], $stuk['item'], $naam);

        uit([
            'ok' => true, 'code' => $stuk['code'], 'actie' => $actie,
            'item' => $stuk['item'], 'maat' => $stuk['maat'], 'aan' => $naam,
        ]);
    }

    $queries = [
        'reservering_weg' => "UPDATE clothing SET status='in_winkel', gereserveerd_door=NULL, gereserveerd_op=NULL,
                                     gereserveerd_voor=NULL, reservering_tot=NULL WHERE clothingID=?",
        'terugzetten'     => "UPDATE clothing SET status='in_winkel', uitgegeven_op=NULL, uitgegeven_door=?,
                                     uitgegeven_aan=NULL WHERE clothingID=?",
        'gevonden'        => "UPDATE clothing SET status='in_winkel', uitgegeven_door=?, gereserveerd_door=NULL,
                                     gereserveerd_op=NULL, gereserveerd_voor=NULL, reservering_tot=NULL
                               WHERE clothingID=?",
    ];
    doe($queries[$actie], $actie === 'reservering_weg'
        ? [$stuk['clothingID']]
        : [$g['id'], $stuk['clothingID']]);

    log_actie($g, $actie, $stuk['code'], $stuk['item'],
              $stuk['status'] === 'gereserveerd' ? $stuk['voor_naam'] : null);

    uit(['ok' => true, 'code' => $stuk['code'], 'actie' => $actie,
         'item' => $stuk['item'], 'maat' => $stuk['maat']]);
}

// --- Eén kledingstuk, voor het detailvenster --------------------------------
if (!empty($_GET['detail'])) {
    $stuk = rij("SELECT k.code, k.week, k.jaar, k.status, k.special, k.kleur, k.staat,
                        k.merk, k.opmerking, k.maattype, k.prefix, k.volgnummer,
                        m.maat, ct.typeName AS item, c.categoryName AS categorie,
                        LEFT(c.afdeling, 1) AS afdeling,
                        k.ingevoerd_op, k.gereserveerd_op, k.uitgegeven_op,
                        k.reservering_tot, k.gereserveerd_voor,
                        CONCAT(gv.voornaam, ' ', gv.achternaam) AS voor_naam,
                        CONCAT(ga.voornaam, ' ', ga.achternaam) AS aan_naam,
                        CONCAT(gi.voornaam, ' ', gi.achternaam) AS ingevoerd_door,
                        CONCAT(gr.voornaam, ' ', gr.achternaam) AS gereserveerd_door,
                        CONCAT(gu.voornaam, ' ', gu.achternaam) AS uitgegeven_door
                 FROM clothing k
                 JOIN clothingType ct ON ct.clothingTypeID = k.clothingTypeID
                 JOIN clothingType_category tc ON tc.clothingTypeID = ct.clothingTypeID
                 JOIN category c ON c.categoryID = tc.categoryID
                 JOIN maten m ON m.maatID = k.maatID
                 LEFT JOIN login gi ON gi.loginID = k.ingevoerd_door
                 LEFT JOIN login gr ON gr.loginID = k.gereserveerd_door
                 LEFT JOIN login gu ON gu.loginID = k.uitgegeven_door
                 LEFT JOIN login gv ON gv.loginID = k.gereserveerd_voor
                 LEFT JOIN login ga ON ga.loginID = k.uitgegeven_aan
                 WHERE UPPER(k.code) = UPPER(?)", [(string) $_GET['detail']]);

    if (!$stuk) {
        uit(['fout' => 'Dat kledingstuk bestaat niet.'], 404);
    }

    uit($stuk);
}

// --- Filters ---------------------------------------------------------------
$waar = ['1 = 1'];
$p    = [];

$afdelingen = array_values(array_intersect((array) ($_GET['afdeling'] ?? []), ['D', 'H']));
if ($afdelingen) {
    $waar[] = 'LEFT(c.afdeling, 1) IN (' . implode(',', array_fill(0, count($afdelingen), '?')) . ')';
    $p = array_merge($p, $afdelingen);
}
if (!empty($_GET['categorie'])) { $waar[] = 'c.categoryID = ?'; $p[] = (int) $_GET['categorie']; }
if (!empty($_GET['maattype']))  { $waar[] = 'k.maattype = ?'; $p[] = (string) $_GET['maattype']; }
if (!empty($_GET['week']))      { $waar[] = 'k.week = ?';     $p[] = (int) $_GET['week']; }
if (!empty($_GET['special']))   { $waar[] = 'k.special = 1'; }

// Zoeken doet meerdere kolommen tegelijk, zodat je niet hoeft te weten
// of je nu op code, merk of kleur zoekt.
// Elk woord moet ergens voorkomen: "trouwpak rood" vindt een rood trouwpak.
$zoek = trim((string) ($_GET['zoek'] ?? ''));
foreach (array_slice(preg_split('/\s+/u', $zoek, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $woord) {
    $waar[] = '(k.code LIKE ? OR k.merk LIKE ? OR k.kleur LIKE ? OR k.staat LIKE ?
                OR ct.typeName LIKE ? OR c.categoryName LIKE ? OR c.afdeling LIKE ?)';
    $term = like_term($woord);
    array_push($p, $term, $term, $term, $term, $term, $term, $term);
}

$basis = implode(' AND ', $waar);
$van   = 'FROM clothing k
          JOIN clothingType ct ON ct.clothingTypeID = k.clothingTypeID
          JOIN clothingType_category tc ON tc.clothingTypeID = ct.clothingTypeID
          JOIN category c ON c.categoryID = tc.categoryID
          JOIN maten m ON m.maatID = k.maatID';

$tellers = rijen("SELECT k.status, COUNT(*) AS aantal $van WHERE $basis GROUP BY k.status", $p);

$status = (string) ($_GET['status'] ?? 'alle');
$pWaar  = $p;
if ($status !== 'alle' && $status !== '') {
    $basis .= ' AND k.status = ?';
    $pWaar[] = $status;
}

$totaal    = (int) rij("SELECT COUNT(*) AS n $van WHERE $basis", $pWaar)['n'];
$perPagina = 24;
$paginas   = max(1, (int) ceil($totaal / $perPagina));
$pagina    = min(max(1, (int) ($_GET['pagina'] ?? 1)), $paginas);

uit([
    'rijen' => rijen("SELECT k.code, k.week, m.maat, k.status, k.special,
                             ct.typeName AS item, c.categoryName AS categorie,
                             LEFT(c.afdeling, 1) AS afdeling,
                             k.reservering_tot, k.gereserveerd_voor,
                             CONCAT(gv.voornaam, ' ', gv.achternaam) AS voor_naam
                      $van
                      LEFT JOIN login gv ON gv.loginID = k.gereserveerd_voor
                      WHERE $basis
                      ORDER BY k.ingevoerd_op DESC, k.clothingID DESC
                      LIMIT $perPagina OFFSET " . (($pagina - 1) * $perPagina), $pWaar),
    'tellers' => $tellers,
    'totaal'  => rij("SELECT
            COALESCE(SUM(status = 'in_winkel'), 0)    AS in_winkel,
            COALESCE(SUM(status = 'gereserveerd'), 0) AS gereserveerd,
            COALESCE(SUM(status = 'uitgegeven'), 0)   AS uitgegeven,
            COALESCE(SUM(status = 'vermist'), 0)      AS vermist,
            COALESCE(SUM(special = 1), 0)             AS specials
        FROM clothing"),
    'weken'   => array_column(rijen('SELECT DISTINCT week FROM clothing ORDER BY week DESC'), 'week'),
    'pagina'  => $pagina,
    'paginas' => $paginas,
]);
