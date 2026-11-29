<?php

require_once __DIR__ . '/../../config/api.php';
require_once __DIR__ . '/../../config/auth.php';

verificarMetodo('POST');

$dados = receberJson();

if (
    !isset($dados['email'], $dados['senha']) ||
    !is_string($dados['email']) ||
    !is_string($dados['senha'])
) {
    responder(400, [
        'erro' => 'Email e senha sao obrigatorios'
    ]);
}

$email = strtolower(trim($dados['email']));
$senha = $dados['senha'];

if (
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 150 ||
    $senha === '' ||
    strlen($senha) > 72 ||
    strpos($senha, "\0") !== false
) {
    responder(400, [
        'erro' => 'Dados invalidos'
    ]);
}

try {
    require_once __DIR__ . '/../../config/database.php';

    $sql = "SELECT id, nome, email, senha_hash, perfil
            FROM usuarios
            WHERE email = :email";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'email' => $email
    ]);

    $usuario = $stmt->fetch();

    if (!$usuario || !password_verify($senha, $usuario['senha_hash'])) {
        responder(401, [
            'erro' => 'Email ou senha incorretos'
        ]);
    }

    iniciarSessao();

    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Erro ao renovar sessao');
    }

    $_SESSION['usuario_id'] = (int) $usuario['id'];
    $_SESSION['perfil'] = $usuario['perfil'];

    responder(200, [
        'mensagem' => 'Login realizado com sucesso',
        'usuario' => [
            'id' => (int) $usuario['id'],
            'nome' => $usuario['nome'],
            'email' => $usuario['email'],
            'perfil' => $usuario['perfil']
        ]
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());

    responder(500, [
        'erro' => 'Erro interno do servidor'
    ]);
}
