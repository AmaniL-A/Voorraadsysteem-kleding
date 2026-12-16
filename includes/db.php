<?php
// De enige plek waar verbinding met de database wordt gemaakt.

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $bestand = __DIR__ . '/config.php';
    if (!is_file($bestand)) {
        throw new RuntimeException('includes/config.php ontbreekt. Kopieer includes/config.example.php.');
    }
    $c = require $bestand;

    $pdo = new PDO(
        "mysql:host={$c['host']};port=" . ($c['poort'] ?? 3306) . ";dbname={$c['naam']};charset=utf8mb4",
        $c['gebruiker'],
        $c['wachtwoord'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    return $pdo;
}
