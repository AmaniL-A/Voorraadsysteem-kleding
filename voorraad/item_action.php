<?php
declare(strict_types=1);
/*
 * Alle knoppen (Tel, Reserveer, Geef vrij, Verwijder) sturen hiernaartoe via POST.
 */
require __DIR__ . '/database/config.php';
require __DIR__ . '/database/auth.php';
require __DIR__ . '/database/repo_items.php';

require_login();
require_post();

$userId = current_user_id();
$action = (string)($_POST['action'] ?? '');
$id     = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$aantal = filter_var(
    $_POST['aantal'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 0, 'max_range' => 100000]]
);

// Waar gaan we heen na de actie? (vaste lijst, geen vrije URL)
$back = (($_POST['back'] ?? '') === 'edit' && $id !== false)
    ? 'item_edit.php?id=' . $id
    : 'items.php';

if ($id === false) {
    flash_set('Ongeldig item.', 'err');
    redirect('items.php');
}

try {
    switch ($action) {
        case 'tel':
            if ($aantal === false) {
                flash_set('Ongeldig aantal.', 'err');
                break;
            }
            item_set_count($pdo, $id, (string)($_POST['maat'] ?? ''), $aantal);
            flash_set('Aantal bijgewerkt.');
            break;

        case 'reserveer':
            item_reserve($pdo, $id, $userId)
                ? flash_set('Gereserveerd.')
                : flash_set('Dit item is al gereserveerd.', 'err');
            break;

        case 'vrijgeven':
            item_release($pdo, $id, $userId, is_admin())
                ? flash_set('Reservering opgeheven.')
                : flash_set('Je mag deze reservering niet opheffen.', 'err');
            break;

        case 'verwijder':
            if (!is_admin()) {
                http_response_code(403);
                flash_set('Alleen een admin mag verwijderen.', 'err');
                break;
            }
            item_delete($pdo, $id)
                ? flash_set('Item verwijderd.')
                : flash_set('Item bestond niet.', 'err');
            $back = 'items.php';
            break;

        default:
            flash_set('Onbekende actie.', 'err');
    }
} catch (InvalidArgumentException $ex) {
    flash_set($ex->getMessage(), 'err');
} catch (Throwable $ex) {
    error_log($ex->getMessage());
    flash_set('Er ging iets mis, probeer het opnieuw.', 'err');
}

redirect($back);
