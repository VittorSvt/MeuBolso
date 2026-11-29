<?php

require_once __DIR__ . '/../../config/api.php';
require_once __DIR__ . '/../../config/auth.php';

verificarMetodo('GET');

$usuarioId = exigirAutenticacao();

try {
    require_once __DIR__ . '/../../config/database.php';

    $sql = "SELECT id, nome, email, perfil
            FROM usuarios
            WHERE id = :id";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'id' => $usuarioId
    ]);

    $usuario = $stmt->fetch();

    if (!$usuario) {
        $_SESSION = [];
        session_destroy();

        responder(401, [
            'erro' => 'Sessao invalida'
        ]);
    }

    responder(200, [
        'usuario' => $usuario
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());

    responder(500, [
        'erro' => 'Erro interno do servidor'
    ]);
}
