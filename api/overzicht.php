<?php
require __DIR__ . '/start.php';
vereis_login();

verloop_reserveringen();

uit([
    'cijfers' => rij("SELECT
            COALESCE(SUM(status = 'in_winkel'), 0)                                                          AS in_winkel,
            COALESCE(SUM(YEARWEEK(ingevoerd_op, 3) = YEARWEEK(CURDATE(), 3)), 0)                            AS ingevoerd,
            COALESCE(SUM(status = 'uitgegeven' AND YEARWEEK(uitgegeven_op, 3) = YEARWEEK(CURDATE(), 3)), 0) AS uitgegeven,
            COALESCE(SUM(status = 'vermist'), 0)                                                            AS vermist
        FROM clothing"),

    'netBinnen' => rijen("SELECT k.code, m.maat, k.ingevoerd_op, ct.typeName AS item,
            CONCAT(g.voornaam, ' ', g.achternaam) AS door
        FROM clothing k
        JOIN clothingType ct ON ct.clothingTypeID = k.clothingTypeID
        JOIN maten m ON m.maatID = k.maatID
        LEFT JOIN login g ON g.loginID = k.ingevoerd_door
        ORDER BY k.ingevoerd_op DESC, k.clothingID DESC LIMIT 4"),

    'event' => rij("SELECT naam, datum FROM events WHERE datum >= CURDATE() ORDER BY datum, start_tijd LIMIT 1"),

    'hertelling' => rij("SELECT h.afgerond_op, LEFT(h.scope_gender, 1) AS scope_afdeling,
            c.categoryName AS scope_categorie, LEFT(c.afdeling, 1) AS scope_cat_afdeling,
            (SELECT COUNT(*) FROM hertelling_regels r
             WHERE r.hertellingID = h.hertellingID AND r.geteld = 0) AS vermist
        FROM hertellingen h
        LEFT JOIN category c ON c.categoryID = h.scope_categoryID
        WHERE h.afgerond_op IS NOT NULL
        ORDER BY h.afgerond_op DESC LIMIT 1"),
]);
