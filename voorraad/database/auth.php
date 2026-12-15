<?php
declare(strict_types=1);
/*
 * Toegangscontrole. Teamgenoten zetten bij het inloggen:
 *   $_SESSION['user_id'] = <login.id>;
 *   $_SESSION['role']    = 'admin' of 'student';
 * (en roepen session_regenerate_id(true) aan na het inloggen)
 */

function require_login(): void
{
    if (DEV_MODE && empty($_SESSION['user_id'])) {
        $_SESSION['user_id'] = 1;
        $_SESSION['role']    = 'admin';
    }
    if (empty($_SESSION['user_id'])) {
        redirect(LOGIN_URL);
    }
}

function current_user_id(): int
{
    return (int)($_SESSION['user_id'] ?? 0);
}

function is_admin(): bool
{
    return ($_SESSION['role'] ?? '') === 'admin';
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Geen toegang: alleen voor admins.');
    }
}
