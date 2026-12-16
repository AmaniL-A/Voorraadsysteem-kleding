<?php
declare(strict_types=1);
require __DIR__ . '/database/config.php';
require __DIR__ . '/database/auth.php';
require __DIR__ . '/database/repo_taxonomy.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'create') {
            $naam = trim((string)($_POST['naam'] ?? ''));
            $cats = array_filter(
                array_map(
                    fn($v) => filter_var($v, FILTER_VALIDATE_INT),
                    (array)($_POST['categories'] ?? [])
                ),
                fn($v) => $v !== false
            );
            if ($naam === '' || mb_strlen($naam) > 100) {
                flash_set('Ongeldige naam (1-100 tekens).', 'err');
            } else {
                type_create($pdo, $naam, array_values($cats));
                flash_set('Type toegevoegd.');
            }
        } elseif ($action === 'delete') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false) {
                flash_set('Ongeldig type.', 'err');
            } else {
                type_delete($pdo, $id)
                    ? flash_set('Type verwijderd.')
                    : flash_set('Type bestond niet.', 'err');
            }
        }
    } catch (PDOException $ex) {
        flash_set(($ex->errorInfo[0] ?? '') === '23000'
            ? 'Dit type bestaat al of is nog in gebruik door items.'
            : 'Er ging iets mis.', 'err');
        error_log($ex->getMessage());
    }
    redirect('types.php');
}

$title = 'Types';
$types = type_list($pdo);
$categories = category_list($pdo);

require __DIR__ . '/views/types_view.php';
