<?php

require_once __DIR__ . '/api.php';

function iniciarSessao(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $https = !empty($_SERVER['HTTPS']) &&
             $_SERVER['HTTPS'] !== 'off';

    session_name('MEUBOLSO_SESSION');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

function exigirAutenticacao(): int
{
    iniciarSessao();

    if (empty($_SESSION['usuario_id'])) {
        responder(401, [
            'erro' => 'Usuario nao autenticado'
        ]);
    }

    return (int) $_SESSION['usuario_id'];
}
