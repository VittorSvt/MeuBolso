  <?php

require_once __DIR__ . '/../../config/api.php';

verificarMetodo('POST');

$dados = receberJson();

if (
    !isset($dados['nome'], $dados['email'], $dados['senha']) ||
    !is_string($dados['nome']) ||
    !is_string($dados['email']) ||
    !is_string($dados['senha'])
) {
    responder(400, [
        'erro' => 'Nome, email e senha sao obrigatorios'
    ]);
}

$nome = trim($dados['nome']);
$email = strtolower(trim($dados['email']));
$senha = $dados['senha'];

if (strlen($nome) < 3 || strlen($nome) > 200) {
    responder(400, [
        'erro' => 'O nome deve possuir entre 3 e 200 caracteres'
    ]);
}

if (
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 150
) {
    responder(400, [
        'erro' => 'Email invalido'
    ]);
}

if (
    strlen($senha) < 8 ||
    strlen($senha) > 72 ||
    strpos($senha, "\0") !== false
) {
    responder(400, [
        'erro' => 'A senha deve possuir entre 8 e 72 bytes validos'
    ]);
}

try {
    require_once __DIR__ . '/../../config/database.php';

    $sql = "SELECT id FROM usuarios WHERE email = :email";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'email' => $email
    ]);

    if ($stmt->fetch()) {
        responder(409, [
            'erro' => 'Email ja cadastrado'
        ]);
    }

    $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

    $sql = "INSERT INTO usuarios (nome, email, senha_hash)
            VALUES (:nome, :email, :senha_hash)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'nome' => $nome,
        'email' => $email,
        'senha_hash' => $senhaHash
    ]);

    responder(201, [
        'mensagem' => 'Usuario cadastrado com sucesso',
        'usuario' => [
            'id' => (int) $pdo->lastInsertId(),
            'nome' => $nome,
            'email' => $email
        ]
    ]);

} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? null) === 1062) {
        responder(409, [
            'erro' => 'Email ja cadastrado'
        ]);
    }

    error_log($e->getMessage());

    responder(500, [
        'erro' => 'Erro interno do servidor'
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());

    responder(500, [
        'erro' => 'Erro interno do servidor'
    ]);
}
