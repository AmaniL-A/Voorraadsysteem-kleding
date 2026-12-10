<?php
// Menu: 'groep' is een kopje, de rest zijn links. $actief bepaalt welke link actief is.
$menu = [
    ['type' => 'link',  'sleutel' => 'overzicht',      'label' => 'Overzicht',      'link' => 'overzicht.php',      'icoon' => 'overzicht'],
    ['type' => 'link',  'sleutel' => 'invoeren',       'label' => 'Invoeren',       'link' => 'invoeren.php',       'icoon' => 'plus'],
    ['type' => 'link',  'sleutel' => 'voorraad',       'label' => 'Voorraad',       'link' => 'voorraad.php',       'icoon' => 'uitgeven'],
    ['type' => 'link',  'sleutel' => 'hertelling',     'label' => 'Hertelling',     'link' => 'hertelling.php',     'icoon' => 'hertelling'],
    ['type' => 'link',  'sleutel' => 'events',         'label' => 'Events',         'link' => 'events.php',         'icoon' => 'events'],
    ['type' => 'groep', 'label' => 'Alleen docent'],
    ['type' => 'link',  'sleutel' => 'classificaties', 'label' => 'Classificaties', 'link' => 'classificaties.php', 'icoon' => 'classificaties'],
    ['type' => 'groep', 'label' => 'Alleen admin'],
    ['type' => 'link',  'sleutel' => 'accounts',       'label' => 'Accounts',       'link' => 'accounts.php',       'icoon' => 'accounts'],
];
?>
<div class="sidebar">

    <a class="merk merk--klein" href="overzicht.php" aria-label="This is Free Fashion en Zadkine, naar overzicht">
        <span class="merk__woord">
            <span class="merk__regel merk__regel--1"><span>This</span><span>is</span></span>
            <span class="merk__regel merk__regel--2">Free</span>
            <span class="merk__regel merk__regel--3">
                <span>Fashion</span>
                <img class="merk__logo" src="assets/img/zadkine-logo.jpg" alt="">
            </span>
        </span>
        <span class="merk__sub">Shop · Voorraad</span>
    </a>

    <nav class="menu" aria-label="Hoofdmenu">
        <?php foreach ($menu as $item): ?>
            <?php if ($item['type'] === 'groep'): ?>
                <p class="menu__groep"><?= htmlspecialchars($item['label']) ?></p>
            <?php else: ?>
                <a class="menu__link" href="<?= htmlspecialchars($item['link']) ?>"<?= ($item['sleutel'] === ($actief ?? '')) ? ' aria-current="page"' : '' ?>>
                    <?= icoon($item['icoon']) ?>
                    <?= htmlspecialchars($item['label']) ?>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <div class="zijvoet">
        <p class="zijvoet__persoon"><strong><?= htmlspecialchars($gebruiker['naam']) ?></strong><br><?= htmlspecialchars($gebruiker['rol']) ?></p>
        <a class="zijvoet__uitloggen" href="uitloggen.php">Uitloggen</a>
        <p class="zijvoet__opleiding">International Business &amp; Fashion</p>
    </div>

</div>
