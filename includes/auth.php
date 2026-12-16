<?php
// Sessie, ingelogde gebruiker en CSRF. Dit blijft in PHP omdat JavaScript
// in de browser te wijzigen is en een controle op de server niet.

require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

// Een stempel van het wachtwoord. Verandert het wachtwoord (reset of zelf
// gewijzigd), dan klopt de stempel in oude sessies niet meer en zijn die uitgelogd.
function wachtwoord_stempel(string $hash): string
{
    return substr(hash('sha256', $hash), 0, 16);
}

// De gebruiker uit de sessie, elke keer nagekeken in de database. Zo is een
// verwijderd account meteen uitgelogd en geldt een nieuwe rol meteen.
function gebruiker(): ?array
{
    static $klaar = false, $g = null;
    if ($klaar) {
        return $g;
    }
    $klaar = true;

    $s = $_SESSION['gebruiker'] ?? null;
    if ($s === null) {
        return null;
    }

    $stmt = db()->prepare('SELECT loginID, voornaam, achternaam, rol, klas, password, moet_wachtwoord_wijzigen
                           FROM login WHERE loginID = ?');
    $stmt->execute([(int) $s['id']]);
    $r = $stmt->fetch();

    if (!$r || !hash_equals((string) ($s['stempel'] ?? ''), wachtwoord_stempel($r['password']))) {
        unset($_SESSION['gebruiker']);
        return null;
    }

    $g = [
        'id' => (int) $r['loginID'], 'voornaam' => $r['voornaam'], 'achternaam' => $r['achternaam'],
        'rol' => $r['rol'], 'klas' => $r['klas'], 'stempel' => $s['stempel'],
        'moet_wijzigen' => (int) $r['moet_wachtwoord_wijzigen'] === 1,
    ];
    $_SESSION['gebruiker'] = $g;
    return $g;
}

function zet_gebruiker(array $r): void
{
    $_SESSION['gebruiker'] = ['id' => (int) $r['loginID'], 'stempel' => wachtwoord_stempel($r['password'])];
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
