# Voorraadsysteem (backend items)

PHP 8 + MySQL (XAMPP). Alle queries gebruiken PDO prepared statements, alle uitvoer wordt geëscaped, alle formulieren hebben een CSRF-token.

## Installeren
1. Zet de bestanden in `C:\xampp\htdocs\` (of een submap).
2. phpMyAdmin → tabblad **SQL** → plak `sql/schema.sql` → Starten.
   (Let op: dit maakt de tabellen opnieuw aan en verwijdert de oude inhoud.)
3. Open `http://localhost/items.php`.
4. Echte admin instellen: `php tools/create_admin.php admin JOUW_WACHTWOORD`

## Structuur
- `database/config.php`    verbinding + hulpfuncties (e, csrf, flash)
- `database/auth.php`      require_login / require_admin
- `database/repo_*.php`    alle queries (items, categorieën/types, gebruikers)
- `*.php` in de hoofdmap   controllers (logica)
- `views/`                 alleen HTML

## Voor de teamgenoten (login/admin)
- Na een geslaagde login: `session_regenerate_id(true);` en zet
  `$_SESSION['user_id']` (login.id) en `$_SESSION['role']` (`admin` of `student`).
- Wachtwoord controleren: `user_verify($pdo, $username, $password)` (repo_users.php).
- Account aanmaken op de admin-pagina: `user_create($pdo, $username, $password, $role)`.
  Gooit een `InvalidArgumentException` met een nette melding bij ongeldige invoer.
- Zet `DEV_MODE` in `database/config.php` op `false` zodra de login werkt, en pas
  `LOGIN_URL` aan naar jullie loginpagina.
- Bestanden in een submap (bijv. `Project/`) laden config met
  `require __DIR__ . '/../database/config.php';`
