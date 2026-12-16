<?php
$current = basename($_SERVER['SCRIPT_NAME']);
$nav = [
    ['item_add.php', 'Invoeren', '+', ['item_add.php']],
    ['items.php',    'Voorraad', '↗', ['items.php', 'item_edit.php']],
];
if (is_admin()) {
    $nav[] = ['categories.php', 'Categorieën', '▦', ['categories.php']];
    $nav[] = ['types.php',      'Types',       '▤', ['types.php']];
}
$username  = (string)($_SESSION['username'] ?? 'Gebruiker');
$roleLabel = is_admin() ? 'Admin' : 'Student';
?>
<!doctype html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Voorraad') ?> · This is Free Fashion</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="brand">
            <span class="l1">This is</span>
            <span class="l2">Free</span>
            <span class="l3">Fashion</span>
            <span class="sub">Shop · Voorraad</span>
        </div>

        <nav>
            <?php foreach ($nav as [$href, $label, $icon, $pages]): ?>
                <a href="<?= e($href) ?>" class="<?= in_array($current, $pages, true) ? 'active' : '' ?>">
                    <span class="icon"><?= e($icon) ?></span><?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="userbox">
            <div class="name"><?= e($username) ?></div>
            <div class="role"><?= e($roleLabel) ?></div>
            <a class="logout" href="logout.php">Uitloggen</a>
            <span class="tag">Zadkine · IB&amp;F</span>
        </div>
    </aside>

    <main class="content">
<?php if ($f = flash_get()): ?>
        <div class="flash <?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
<?php endif; ?>