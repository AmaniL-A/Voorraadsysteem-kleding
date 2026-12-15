<?php
declare(strict_types=1);
require __DIR__ . '/database/config.php';
require __DIR__ . '/database/auth.php';
require __DIR__ . '/database/repo_items.php';

require_login();

$title = 'Voorraad';
$items = item_list($pdo);

require __DIR__ . '/views/items_view.php';
