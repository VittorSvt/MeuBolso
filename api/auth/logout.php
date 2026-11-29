<?php

require_once __DIR__ . '/../../config/api.php';
require_once __DIR__ . '/../../config/auth.php';

verificarMetodo('POST');

exigirAutenticacao();

$_SESSION = [];

$parametros = session_get_cookie_params();

setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $parametros['path'],
    'domain' => $parametros['domain'],
    'secure' => $parametros['secure'],
    'httponly' => $parametros['httponly'],
    'samesite' => $parametros['samesite']
]);

session_destroy();

http_response_code(204);
exit;
