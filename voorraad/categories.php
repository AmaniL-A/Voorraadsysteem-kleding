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
            if ($naam === '' || mb_strlen($naam) > 100) {
                flash_set('Ongeldige naam (1-100 tekens).', 'err');
            } else {
                category_create($pdo, $naam);
                flash_set('Categorie toegevoegd.');
            }
        } elseif ($action === 'delete') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false) {
                flash_set('Ongeldige categorie.', 'err');
            } else {
                category_delete($pdo, $id)
                    ? flash_set('Categorie verwijderd.')
                    : flash_set('Categorie bestond niet.', 'err');
            }
        }
    } catch (PDOException $ex) {
       flash_set(($ex->errorInfo[0] ?? '') === '23000'
            ? 'Deze categorie bestaat al of is nog in gebruik.'
            : 'Er ging iets mis.', 'err');
        error_log($ex->getMessage());
    }
    redirect('categories.php');
}

$title = 'Categorieën';
$categories = category_list($pdo);

require __DIR__ . '/views/categories_view.php';
