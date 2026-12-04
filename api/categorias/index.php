<?php

require_once __DIR__ . '/../../config/api.php';
require_once __DIR__ . '/../../config/auth.php';

$usuarioId = exigirAutenticacao();
$metodo = $_SERVER['REQUEST_METHOD'];

$id = null;

if (isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if ($id === false || $id <= 0) {
        responder(400, ['erro' => 'ID invalido']);
    }
}

function validarCategoria(array $dados): array
{
    if (
        !isset($dados['nome'], $dados['tipo']) ||
        !is_string($dados['nome']) ||
        !is_string($dados['tipo'])
    ) {
        responder(400, [
            'erro' => 'Nome e tipo sao obrigatorios'
        ]);
    }

    $nome = trim($dados['nome']);
    $tipo = $dados['tipo'];

    if ($nome === '' || strlen($nome) > 200) {
        responder(400, ['erro' => 'Nome invalido']);
    }

    if (!in_array($tipo, ['receita', 'despesa'], true)) {
        responder(400, ['erro' => 'Tipo invalido']);
    }

    return [
        'nome' => $nome,
        'tipo' => $tipo
    ];
}

try {
    require_once __DIR__ . '/../../config/database.php';

    switch ($metodo) {
        case 'GET':

            if ($id !== null) {
                $sql = "SELECT id, nome, tipo
                        FROM categorias
                        WHERE id = :id
                        AND usuario_id = :usuario_id";

                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'id' => $id,
                    'usuario_id' => $usuarioId
                ]);

                $categoria = $stmt->fetch();

                if (!$categoria) {
                    responder(404, [
                        'erro' => 'Categoria nao encontrada'
                    ]);
                }

                responder(200, ['categoria' => $categoria]);
            }

            $sql = "SELECT id, nome, tipo
                    FROM categorias
                    WHERE usuario_id = :usuario_id
                    ORDER BY nome";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'usuario_id' => $usuarioId
            ]);

            responder(200, [
                'categorias' => $stmt->fetchAll()
            ]);

        case 'POST':

            $dados = validarCategoria(receberJson());

            $sql = "INSERT INTO categorias
                    (usuario_id, nome, tipo)
                    VALUES (:usuario_id, :nome, :tipo)";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'usuario_id' => $usuarioId,
                'nome' => $dados['nome'],
                'tipo' => $dados['tipo']
            ]);

            responder(201, [
                'mensagem' => 'Categoria criada com sucesso',
                'categoria' => [
                    'id' => (int) $pdo->lastInsertId(),
                    'nome' => $dados['nome'],
                    'tipo' => $dados['tipo']
                ]
            ]);

        case 'PUT':

            if ($id === null) {
                responder(400, ['erro' => 'ID obrigatorio']);
            }

            $dados = validarCategoria(receberJson());

            $pdo->beginTransaction();

            $sql = "SELECT id, tipo
                    FROM categorias
                    WHERE id = :id
                    AND usuario_id = :usuario_id
                    FOR UPDATE";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'id' => $id,
                'usuario_id' => $usuarioId
            ]);

            $categoria = $stmt->fetch();

            if (!$categoria) {
                $pdo->rollBack();

                responder(404, [
                    'erro' => 'Categoria nao encontrada'
                ]);
            }

            if ($categoria['tipo'] !== $dados['tipo']) {
                $sql = "SELECT id FROM transacoes
                        WHERE categoria_id = :id
                        LIMIT 1";

                $stmt = $pdo->prepare($sql);
                $stmt->execute(['id' => $id]);

                if ($stmt->fetch()) {
                    $pdo->rollBack();

                    responder(409, [
                        'erro' => 'Categoria possui transacoes vinculadas'
                    ]);
                }
            }

            $sql = "UPDATE categorias
                    SET nome = :nome, tipo = :tipo
                    WHERE id = :id
                    AND usuario_id = :usuario_id";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'nome' => $dados['nome'],
                'tipo' => $dados['tipo'],
                'id' => $id,
                'usuario_id' => $usuarioId
            ]);

            $pdo->commit();

            responder(200, [
                'mensagem' => 'Categoria atualizada com sucesso',
                'categoria' => [
                    'id' => $id,
                    'nome' => $dados['nome'],
                    'tipo' => $dados['tipo']
                ]
            ]);

        case 'DELETE':

            if ($id === null) {
                responder(400, ['erro' => 'ID obrigatorio']);
            }

            $sql = "DELETE FROM categorias
                    WHERE id = :id
                    AND usuario_id = :usuario_id";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'id' => $id,
                'usuario_id' => $usuarioId
            ]);

            if ($stmt->rowCount() === 0) {
                responder(404, [
                    'erro' => 'Categoria nao encontrada'
                ]);
            }

            http_response_code(204);
            exit;

        default:

            header('Allow: GET, POST, PUT, DELETE');

            responder(405, [
                'erro' => 'Metodo nao permitido'
            ]);
    }

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if (($e->errorInfo[1] ?? null) === 1451) {
        responder(409, [
            'erro' => 'Categoria possui transacoes vinculadas'
        ]);
    }

    error_log($e->getMessage());

    responder(500, ['erro' => 'Erro interno do servidor']);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    responder(500, ['erro' => 'Erro interno do servidor']);
}
