<?php
// Geeft een inline SVG-icoon terug, maat wordt in style.css bepaald
function icoon(string $naam): string
{
    $paden = [
        'overzicht'      => 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z',
        'plus'           => 'M12 4v16M4 12h16',
        'uitgeven'       => 'M6 18L18 6M9 6h9v9',
        'hertelling'     => 'M20 12a8 8 0 1 1-2.4-5.7M20 4v5h-5',
        'events'         => 'M4 6h16v14H4zM4 10h16M8 3v5M16 3v5',
        'classificaties' => 'M4 6h10M4 12h16M4 18h12M18 4v4M16 6h4',
        'accounts'       => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21v-1a6 6 0 0 1 12 0v1M16 11h6M19 8v6',
        'pijl'           => 'M4 12h15M13 6l6 6-6 6',
    ];

    if (!isset($paden[$naam])) {
        return '';
    }

    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="square" aria-hidden="true"><path d="' . $paden[$naam] . '"></path></svg>';
}
?>
<!doctype html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titel ?? 'TFFS voorraadsysteem') ?></title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Arimo:wght@400;700&display=swap">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
