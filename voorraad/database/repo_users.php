<?php
declare(strict_types=1);

/**
 * Maakt een account aan (voor de admin-pagina van je teamgenoten).
 * Gooit InvalidArgumentException met een nette melding bij ongeldige invoer.
 */
function user_create(PDO $pdo, string $username, string $password, string $role = 'student'): int
{
    $username = trim($username);

    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
        throw new InvalidArgumentException('Gebruikersnaam: 3-50 tekens (letters, cijfers, . _ -).');
    }
    if (mb_strlen($password) < 8 || mb_strlen($password) > 200) {
        throw new InvalidArgumentException('Wachtwoord moet minimaal 8 tekens zijn.');
    }
    if (!in_array($role, ['admin', 'student'], true)) {
        throw new InvalidArgumentException('Ongeldige rol.');
    }

    $stmt = $pdo->prepare('SELECT 1 FROM login WHERE username = :u');
    $stmt->execute([':u' => $username]);
    if ($stmt->fetchColumn()) {
        throw new InvalidArgumentException('Deze gebruikersnaam bestaat al.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO login (username, password_hash, role) VALUES (:u, :p, :r)'
    );
    $stmt->execute([
        ':u' => $username,
        ':p' => password_hash($password, PASSWORD_DEFAULT),
        ':r' => $role,
    ]);
    return (int)$pdo->lastInsertId();
}

/** Controleert inloggegevens. Geeft de gebruiker terug of null. */
function user_verify(PDO $pdo, string $username, string $password): ?array
{
    $stmt = $pdo->prepare('SELECT id, username, password_hash, role FROM login WHERE username = :u');
    $stmt->execute([':u' => trim($username)]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        return ['id' => (int)$user['id'], 'username' => $user['username'], 'role' => $user['role']];
    }
    return null;
}
