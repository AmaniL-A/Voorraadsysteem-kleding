<?php
// TODO: sessie controleren, anders naar index.php

$actief = 'overzicht';
$titel  = 'Overzicht · TFFS voorraadsysteem';

// Alle inhoud staat hier, zodat het later uit de database kan komen
$gebruiker  = ['naam' => 'Sanne de Vries', 'rol' => 'Student · IBF-3B'];
$begroeting = 'Goedemorgen, Sanne';
$week       = 'Week 50';

$cijfers = [
    ['waarde' => 418, 'label' => 'In de winkel',          'accent' => false],
    ['waarde' => 46,  'label' => 'Ingevoerd deze week',   'accent' => false],
    ['waarde' => 31,  'label' => 'Uitgegeven deze week',  'accent' => false],
    ['waarde' => 7,   'label' => 'Vermist',               'accent' => true],
];

$acties = [
    ['titel' => 'Kleding invoeren',  'uitleg' => 'Nieuw binnengekomen kleding een code en sticker geven', 'icoon' => 'plus',       'vak' => 'zwart', 'link' => 'invoeren.php'],
    ['titel' => 'Kleding uitgeven',  'uitleg' => 'Code scannen als iemand iets meeneemt',                 'icoon' => 'uitgeven',   'vak' => 'wit',   'link' => 'voorraad.php'],
    ['titel' => 'Hertelling starten','uitleg' => 'Rek langslopen en tellen wat er echt hangt',            'icoon' => 'hertelling', 'vak' => 'wit',   'link' => 'hertelling.php'],
    ['titel' => 'Events',            'uitleg' => 'Volgende: Kledingruil IB&F, do 17 dec',                 'icoon' => 'events',     'vak' => 'wit',   'link' => 'events.php'],
];

$netBinnen = [
    ['code' => 'DJM7',  'item' => 'Midi jurk · S',          'door' => 'Sanne de Vries · 09:42'],
    ['code' => 'HTH12', 'item' => 'Hoodie · L',             'door' => 'Mo Amrani · 09:37'],
    ['code' => 'DAS5',  'item' => 'Sjaal · One size',       'door' => 'Lisa Kok · 09:21'],
    ['code' => 'HOC4',  'item' => 'Casual overhemd · M',    'door' => 'Mo Amrani · 09:15'],
];

$hertelling = ['datum' => 'Ma 24 nov, hele winkel.', 'aantal' => '7 stuks', 'rest' => 'niet gevonden.'];

include 'includes/head.php';
?>
<body>

<div class="app">

    <?php include 'includes/sidebar.php'; ?>

    <main class="main">

        <div class="kop">
            <div class="kop__tekst">
                <p class="kop__groet"><?= htmlspecialchars($begroeting) ?></p>
                <h1><?= htmlspecialchars($week) ?></h1>
            </div>
            <a class="knopblok" href="invoeren.php">
                Nieuw kledingstuk
                <span class="knopblok__vierkant"><?= icoon('plus') ?></span>
            </a>
        </div>

        <section class="cijfers" aria-label="Kerncijfers">
            <?php foreach ($cijfers as $cijfer): ?>
                <div class="cijfer<?= $cijfer['accent'] ? ' cijfer--accent' : '' ?>">
                    <span class="cijfer__waarde" data-waarde="<?= htmlspecialchars((string) $cijfer['waarde']) ?>"><?= htmlspecialchars((string) $cijfer['waarde']) ?></span>
                    <span class="cijfer__label"><?= htmlspecialchars($cijfer['label']) ?></span>
                </div>
            <?php endforeach; ?>
        </section>

        <div class="onderkant">

            <section class="acties">
                <h2 class="sectiekop">Wat ga je doen?</h2>
                <?php foreach ($acties as $actie): ?>
                    <a class="actie" href="<?= htmlspecialchars($actie['link']) ?>">
                        <span class="actie__vak actie__vak--<?= htmlspecialchars($actie['vak']) ?>"><?= icoon($actie['icoon']) ?></span>
                        <span class="actie__tekst">
                            <span class="actie__titel"><?= htmlspecialchars($actie['titel']) ?></span>
                            <span class="actie__uitleg"><?= htmlspecialchars($actie['uitleg']) ?></span>
                        </span>
                        <span class="actie__pijl"><?= icoon('pijl') ?></span>
                    </a>
                <?php endforeach; ?>
            </section>

            <aside class="zijkant">

                <div class="blok">
                    <div class="blok__kop">
                        <h2>Net binnen</h2>
                        <a class="blok__alles" href="voorraad.php">Alles</a>
                    </div>
                    <?php foreach ($netBinnen as $regel): ?>
                        <div class="rij">
                            <span class="rij__code"><?= htmlspecialchars($regel['code']) ?></span>
                            <span class="rij__tekst">
                                <span class="rij__item"><?= htmlspecialchars($regel['item']) ?></span>
                                <span class="rij__meta"><?= htmlspecialchars($regel['door']) ?></span>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="hertelling">
                    <span class="hertelling__label">Laatste hertelling</span>
                    <p class="hertelling__tekst"><?= htmlspecialchars($hertelling['datum']) ?> <strong><?= htmlspecialchars($hertelling['aantal']) ?></strong> <?= htmlspecialchars($hertelling['rest']) ?></p>
                    <a class="hertelling__knop" href="hertelling.php">Nieuwe telling</a>
                </div>

            </aside>

        </div>

    </main>

</div>

<script src="https://cdn.jsdelivr.net/npm/gsap@3/dist/gsap.min.js"></script>
<script src="assets/js/overzicht.js"></script>
</body>
</html>
