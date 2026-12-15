<?php
declare(strict_types=1);
require __DIR__ . '/database/config.php';
require __DIR__ . '/database/auth.php';
require __DIR__ . '/database/repo_items.php';
require __DIR__ . '/database/repo_taxonomy.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $naam   = trim((string)($_POST['naam'] ?? ''));
    $typeId = filter_var($_POST['clothingtype_id'] ?? null, FILTER_VALIDATE_INT);
    $maat   = (string)($_POST['maat'] ?? '');
    $aantal = filter_var(
        $_POST['aantal'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0, 'max_range' => 100000]]
    );

    if ($naam === '' || mb_strlen($naam) > 100 || $typeId === false || $aantal === false) {
        flash_set('Ongeldige invoer.', 'err');
    } else {
        try {
            item_create($pdo, $naam, $typeId, $maat, $aantal);
            flash_set('Item toegevoegd.');
            redirect('items.php');
        } catch (InvalidArgumentException $ex) {
            flash_set($ex->getMessage(), 'err');
        } catch (Throwable $ex) {
            error_log($ex->getMessage());
            flash_set('Er ging iets mis, probeer het opnieuw.', 'err');
        }
    }
    redirect('item_add.php');
}

$title = 'Item toevoegen';
$types = type_list_simple($pdo);

require __DIR__ . '/views/item_add_view.php';
