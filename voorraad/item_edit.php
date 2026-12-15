<?php
declare(strict_types=1);
require __DIR__ . '/database/config.php';
require __DIR__ . '/database/auth.php';
require __DIR__ . '/database/repo_items.php';
require __DIR__ . '/database/repo_taxonomy.php';

require_login();

$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT);
$item = $id === false ? null : item_get($pdo, $id);
if (!$item) {
    http_response_code(404);
    exit('Item niet gevonden.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $naam   = trim((string)($_POST['naam'] ?? ''));
    $typeId = filter_var($_POST['clothingtype_id'] ?? null, FILTER_VALIDATE_INT);

    if ($naam === '' || mb_strlen($naam) > 100 || $typeId === false) {
        flash_set('Ongeldige invoer.', 'err');
    } else {
        try {
            item_update($pdo, $id, $naam, $typeId);
            flash_set('Item gewijzigd.');
        } catch (Throwable $ex) {
            error_log($ex->getMessage());
            flash_set('Wijzigen mislukt.', 'err');
        }
    }
    redirect('item_edit.php?id=' . $id);
}

$title = 'Item bewerken';
$types = type_list_simple($pdo);
$stock = item_stock($pdo, $id);

require __DIR__ . '/views/item_edit_view.php';
