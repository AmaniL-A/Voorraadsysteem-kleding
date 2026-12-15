<?php
declare(strict_types=1);

// ---- Instellingen ---------------------------------------------------------
const DB_HOST = '127.0.0.1';
const DB_NAME = 'clothingstorage';
const DB_USER = 'root';
const DB_PASS = '';

// Pagina waar niet-ingelogde gebruikers naartoe gaan (teamgenoten maken die).
const LOGIN_URL = 'login.php';

// TESTMODUS: logt automatisch in als admin (user id 1) zolang de echte login
// er nog niet is. ZET DIT OP false ZODRA DE LOGIN WERKT!
const DEV_MODE = true;
// ---------------------------------------------------------------------------

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]
);

// ---- Hulpfuncties ---------------------------------------------------------

/** Veilig tonen in HTML (tegen XSS). */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $token = (string)($_POST['csrf'] ?? '');
    if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(403);
        exit('Ongeldig formulier, ga terug en probeer het opnieuw.');
    }
}

function flash_set(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function flash_get(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Alleen POST toegestaan');
    }
    csrf_check();
}
