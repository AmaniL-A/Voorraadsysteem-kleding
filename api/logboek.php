<?php
require __DIR__ . '/start.php';

// Alleen de admin mag meekijken. Wil je dat docenten dit ook zien,
// maak er dan vereis_rol('docent', 'admin') van.
vereis_rol('admin');

$waar = ['1 = 1'];
$p    = [];

if (!empty($_GET['persoon'])) { $waar[] = 'l.door_id = ?'; $p[] = (int) $_GET['persoon']; }
if (!empty($_GET['actie']))   { $waar[] = 'l.actie = ?';   $p[] = (string) $_GET['actie']; }

// Zoeken op code of op een naam, want je zoekt meestal op een van die twee.
$zoek = trim((string) ($_GET['zoek'] ?? ''));
if ($zoek !== '') {
    $waar[] = '(l.code LIKE ? OR l.door_naam LIKE ? OR l.betrof_naam LIKE ? OR l.item LIKE ?)';
    $term = like_term($zoek);
    array_push($p, $term, $term, $term, $term);
}

// Standaard de laatste 30 dagen, anders wordt het onleesbaar lang.
$dagen = (int) ($_GET['dagen'] ?? 30);
if ($dagen > 0) {
    $waar[] = 'l.moment > DATE_SUB(NOW(), INTERVAL ? DAY)';
    $p[]    = $dagen;
}

$basis = implode(' AND ', $waar);

$totaal    = (int) rij("SELECT COUNT(*) AS n FROM logboek l WHERE $basis", $p)['n'];
$perPagina = 50;
$paginas   = max(1, (int) ceil($totaal / $perPagina));
$pagina    = min(max(1, (int) ($_GET['pagina'] ?? 1)), $paginas);

uit([
    'regels' => rijen("SELECT l.logID, l.moment, l.door_id, l.door_naam, l.door_rol,
                              l.actie, l.code, l.item, l.betrof_naam
                       FROM logboek l WHERE $basis
                       ORDER BY l.moment DESC, l.logID DESC
                       LIMIT $perPagina OFFSET " . (($pagina - 1) * $perPagina), $p),

    // Voor de filterknoppen: hoe vaak komt elke handeling voor.
    'tellers' => rijen("SELECT actie, COUNT(*) AS aantal FROM logboek l
                        WHERE $basis GROUP BY actie ORDER BY aantal DESC", $p),

    // De namenlijst voor het keuzemenu, alleen wie ook echt iets gedaan heeft.
    'personen' => rijen("SELECT DISTINCT l.door_id AS id, l.door_naam AS naam
                         FROM logboek l WHERE l.door_id IS NOT NULL
                         ORDER BY l.door_naam"),

    'totaal'  => $totaal,
    'pagina'  => $pagina,
    'paginas' => $paginas,
]);
