<?php
require __DIR__ . '/start.php';

$g = gebruiker();
if ($g !== null) {
    unset($g['stempel']);
}

uit([
    'ingelogd'  => $g !== null,
    'csrf'      => csrf_token(),
    'gebruiker' => $g,
]);
