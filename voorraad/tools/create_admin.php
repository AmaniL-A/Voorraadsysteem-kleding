<?php
declare(strict_types=1);
/*
 * Zet het wachtwoord van de admin (of maakt de admin aan).
 * Gebruik in de terminal:  php tools/create_admin.php admin JOUW_WACHTWOORD
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Alleen via de command line.');
}

require __DIR__ . '/../database/config.php';

$username = $argv[1] ?? '';
$password = $argv[2] ?? '';

if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username) || strlen($password) < 8) {
    fwrite(STDERR, "Gebruik: php tools/create_admin.php <gebruikersnaam> <wachtwoord (min. 8 tekens)>\n");
    exit(1);
}

$stmt = $pdo->prepare(
    "INSERT INTO login (username, password_hash, role) VALUES (:u, :p, 'admin')
     ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), role = 'admin'"
);
$stmt->execute([':u' => $username, ':p' => password_hash($password, PASSWORD_DEFAULT)]);

echo "Admin '$username' is klaar.\n";
