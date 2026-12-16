<?php
require __DIR__ . '/start.php';

$g          = vereis_login();
$magStarten = in_array($g['rol'], ['docent', 'admin'], true);

function lopend(): ?array
{
    return rij("SELECT h.hertellingID AS id, LEFT(h.scope_gender, 1) AS scope_afdeling, h.gestart_op,
                       c.categoryName AS scope_categorie, LEFT(c.afdeling, 1) AS scope_cat_afdeling,
                       CONCAT(g.voornaam, ' ', g.achternaam) AS door
                FROM hertellingen h
                LEFT JOIN category c ON c.categoryID = h.scope_categoryID
                LEFT JOIN login g ON g.loginID = h.gestart_door
                WHERE h.afgerond_op IS NULL LIMIT 1");
}

function regels(int $id): array
{
    return rijen("SELECT k.code, m.maat, k.week, ct.typeName AS item, r.geteld
                  FROM hertelling_regels r
                  JOIN clothing k ON k.clothingID = r.clothingID
                  JOIN clothingType ct ON ct.clothingTypeID = k.clothingTypeID
                  JOIN maten m ON m.maatID = k.maatID
                  WHERE r.hertellingID = ? ORDER BY k.code", [$id]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in    = vereis_post();
    $actie = (string) ($in['actie'] ?? '');
    $h     = lopend();

    if ($actie === 'starten') {
        if (!$magStarten) {
            uit(['fout' => 'Je hebt geen toegang tot die pagina.'], 403);
        }
        if ($h) {
            uit(['fout' => 'Er loopt al een telling.'], 422);
        }

        $scope = (string) ($in['scope'] ?? 'alles');
        $afd   = in_array($scope, ['D', 'H'], true) ? $scope : null;
        $cat   = (int) ($in['categorie'] ?? 0) ?: null;

        doe('INSERT INTO hertellingen (scope_gender, scope_categoryID, gestart_door) VALUES (?, ?, ?)',
            [$afd === null ? null : ($afd === 'H' ? 'Heren' : 'Dames'), $cat, $g['id']]);
        $id = (int) db()->lastInsertId();

        $waar = ["k.status IN ('in_winkel', 'gereserveerd')"];
        $p    = [$id];
        if ($afd !== null) { $waar[] = 'LEFT(c.afdeling, 1) = ?'; $p[] = $afd; }
        if ($cat !== null) { $waar[] = 'c.categoryID = ?';          $p[] = $cat; }

        doe('INSERT INTO hertelling_regels (hertellingID, clothingID)
             SELECT ?, k.clothingID FROM clothing k
             JOIN clothingType_category tc ON tc.clothingTypeID = k.clothingTypeID
             JOIN category c ON c.categoryID = tc.categoryID
             WHERE ' . implode(' AND ', $waar), $p);

        uit(['ok' => true]);
    }

    if (!$h) {
        uit(['fout' => 'Er loopt geen telling.'], 422);
    }

    if ($actie === 'annuleren') {
        if (!$magStarten) {
            uit(['fout' => 'Je hebt geen toegang tot die pagina.'], 403);
        }
        // Er verandert niets aan de voorraad: de telling verdwijnt gewoon.
        db()->beginTransaction();
        doe('DELETE FROM hertelling_regels WHERE hertellingID = ?', [$h['id']]);
        doe('DELETE FROM hertellingen WHERE hertellingID = ?', [$h['id']]);
        db()->commit();
        uit(['ok' => true]);
    }

    if ($actie === 'afronden') {
        if (!$magStarten) {
            uit(['fout' => 'Je hebt geen toegang tot die pagina.'], 403);
        }

        // Alleen wat nu nog in de winkel of apart hoort te hangen, kan vermist zijn.
        // Is iets tijdens de telling uitgegeven, dan is het niet kwijt.
        $kwijt = rijen("SELECT k.clothingID, k.code, ct.typeName AS item
                        FROM hertelling_regels r
                        JOIN clothing k ON k.clothingID = r.clothingID
                        JOIN clothingType ct ON ct.clothingTypeID = k.clothingTypeID
                        WHERE r.hertellingID = ? AND r.geteld = 0
                          AND k.status IN ('in_winkel', 'gereserveerd')
                        ORDER BY k.code", [$h['id']]);

        db()->beginTransaction();
        foreach ($kwijt as $k) {
            doe("UPDATE clothing
                    SET status = 'vermist', gereserveerd_door = NULL, gereserveerd_op = NULL,
                        gereserveerd_voor = NULL, reservering_tot = NULL
                  WHERE clothingID = ?", [$k['clothingID']]);
        }
        doe('UPDATE hertellingen SET afgerond_door = ?, afgerond_op = NOW() WHERE hertellingID = ?', [$g['id'], $h['id']]);
        db()->commit();

        foreach ($kwijt as $k) {
            log_actie($g, 'vermist', $k['code'], $k['item']);
        }

        uit(['ok' => true, 'vermist' => array_column($kwijt, 'code')]);
    }

    if ($actie === 'tellen' || $actie === 'ongedaan') {
        $code = trim((string) ($in['code'] ?? ''));
        $r = rij('SELECT k.clothingID, k.code, k.status, m.maat, ct.typeName AS item, r.geteld
                  FROM clothing k
                  JOIN clothingType ct ON ct.clothingTypeID = k.clothingTypeID
                  JOIN maten m ON m.maatID = k.maatID
                  LEFT JOIN hertelling_regels r ON r.clothingID = k.clothingID AND r.hertellingID = ?
                  WHERE UPPER(k.code) = UPPER(?)', [$h['id'], $code]);

        if (!$r) {
            uit(['fout' => $code . ' bestaat niet. Controleer de code.', 'regels' => regels($h['id'])], 404);
        }
        // Een vermist stuk dat je tegenkomt, is gewoon terug.
        if ($r['geteld'] === null && $actie === 'tellen' && $r['status'] === 'vermist') {
            doe("UPDATE clothing SET status = 'in_winkel' WHERE clothingID = ?", [$r['clothingID']]);
            log_actie($g, 'gevonden', $r['code'], $r['item']);
            uit(['ok' => true, 'gevonden' => true, 'code' => $r['code'], 'item' => $r['item'], 'maat' => $r['maat'],
                 'actie' => $actie, 'regels' => regels($h['id'])]);
        }
        if ($r['geteld'] === null) {
            uit(['fout' => $r['code'] . ' hoort niet bij deze telling.', 'regels' => regels($h['id'])], 422);
        }

        $nieuw = $actie === 'tellen' ? 1 : 0;
        if ((int) $r['geteld'] === $nieuw) {
            uit([
                'fout'   => $nieuw ? $r['code'] . ' was al geteld.' : $r['code'] . ' stond al op nog te vinden.',
                'regels' => regels($h['id']),
            ], 422);
        }

        doe('UPDATE hertelling_regels r JOIN clothing k ON k.clothingID = r.clothingID
             SET r.geteld = ?, r.geteld_door = ?, r.geteld_op = ?
             WHERE r.hertellingID = ? AND UPPER(k.code) = UPPER(?)',
            [$nieuw, $nieuw ? $g['id'] : null, $nieuw ? date('Y-m-d H:i:s') : null, $h['id'], $code]);

        uit(['ok' => true, 'code' => $r['code'], 'item' => $r['item'], 'maat' => $r['maat'],
             'actie' => $actie, 'regels' => regels($h['id'])]);
    }

    uit(['fout' => 'Onbekende actie.'], 400);
}

$h = lopend();

uit([
    'magStarten' => $magStarten,
    'lopend'     => $h,
    'regels'     => $h ? regels($h['id']) : [],
    'vorige'     => rijen("SELECT h.afgerond_op, LEFT(h.scope_gender, 1) AS scope_afdeling,
                                  c.categoryName AS scope_categorie, LEFT(c.afdeling, 1) AS scope_cat_afdeling,
                                  (SELECT COUNT(*) FROM hertelling_regels r
                                   WHERE r.hertellingID = h.hertellingID AND r.geteld = 0) AS vermist
                           FROM hertellingen h
                           LEFT JOIN category c ON c.categoryID = h.scope_categoryID
                           WHERE h.afgerond_op IS NOT NULL
                           ORDER BY h.afgerond_op DESC LIMIT 5"),
]);
