<!doctype html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Voorraad') ?></title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; color: #111; }
        header { display: flex; justify-content: space-between; align-items: center;
                 padding: 16px 32px; border-bottom: 1px solid #111; }
        header a { margin-left: 16px; color: #111; text-decoration: none; font-weight: 600; }
        main { max-width: 1000px; margin: 32px auto; padding: 0 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid #ddd; vertical-align: middle; }
        th { border-bottom: 2px solid #111; font-size: 13px; text-transform: uppercase; }
        .badge { display: inline-block; padding: 2px 8px; border: 1px solid #111;
                 font-size: 12px; font-weight: 700; text-transform: uppercase; }
        .badge.res { background: #d6008f; border-color: #d6008f; color: #fff; }
        button, .btn { padding: 6px 12px; border: 1px solid #111; background: #fff; color: #111;
                       cursor: pointer; font: inherit; text-decoration: none; display: inline-block; }
        button.pink { background: #d6008f; border-color: #d6008f; color: #fff; }
        button.dark { background: #111; color: #fff; }
        form.inline { display: inline; }
        input, select { padding: 6px; font: inherit; }
        .flash { padding: 10px 14px; margin-bottom: 16px; border: 1px solid #111; }
        .flash.ok { background: #e8f7ec; } .flash.err { background: #fde8e8; }
        label { display: block; margin: 10px 0; }
        .muted { color: #666; font-size: 13px; }
    </style>
</head>
<body>
<header>
    <strong>WARENHUIS</strong>
    <nav>
        <a href="items.php">Voorraad</a>
        <a href="item_add.php">Item toevoegen</a>
        <?php if (is_admin()): ?>
            <a href="categories.php">Categorieën</a>
            <a href="types.php">Types</a>
        <?php endif; ?>
    </nav>
</header>
<main>
<?php if ($f = flash_get()): ?>
    <div class="flash <?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
<?php endif; ?>
