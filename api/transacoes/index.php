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

function validarDataFiltro($data): bool
{
    if (
        !is_string($data) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $data)
    ) {
        return false;
    }

    $partes = explode('-', $data);

    return
        (int) $partes[0] >= 1000 &&
        checkdate(
            (int) $partes[1],
            (int) $partes[2],
            (int) $partes[0]
        );
}

function validarTransacao(array $dados): array
{
    if (
        !isset(
            $dados['categoria_id'],
            $dados['descricao'],
            $dados['valor'],
            $dados['tipo'],
            $dados['data']
        )
    ) {
        responder(400, [
            'erro' => 'Todos os campos sao obrigatorios'
        ]);
    }

    $categoriaId = filter_var(
        $dados['categoria_id'],
        FILTER_VALIDATE_INT
    );

    if ($categoriaId === false || $categoriaId <= 0) {
        responder(400, ['erro' => 'Categoria invalida']);
    }

    if (!is_string($dados['descricao'])) {
        responder(400, ['erro' => 'Descricao invalida']);
    }

    $descricao = trim($dados['descricao']);

    if ($descricao === '' || strlen($descricao) > 255) {
        responder(400, ['erro' => 'Descricao invalida']);
    }

    if (
        !is_int($dados['valor']) &&
        !is_float($dados['valor']) &&
        !is_string($dados['valor'])
    ) {
        responder(400, ['erro' => 'Valor invalido']);
    }

    $valor = (string) $dados['valor'];

    if (
        !preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $valor) ||
        (float) $valor <= 0
    ) {
        responder(400, ['erro' => 'Valor invalido']);
    }

    $tipo = $dados['tipo'];

    if (!in_array($tipo, ['receita', 'despesa'], true)) {
        responder(400, ['erro' => 'Tipo invalido']);
    }

    $data = $dados['data'];

    if (!validarDataFiltro($data)) {
        responder(400, ['erro' => 'Data invalida']);
    }

    return [
        'categoria_id' => $categoriaId,
        'descricao' => $descricao,
        'valor' => $valor,
        'tipo' => $tipo,
        'data' => $data
    ];
}

function verificarCategoria(
    PDO $pdo,
    int $usuarioId,
    int $categoriaId,
    string $tipo
): void {
    $sql = "SELECT id, tipo
            FROM categorias
            WHERE id = :id
            AND usuario_id = :usuario_id
            FOR UPDATE";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'id' => $categoriaId,
        'usuario_id' => $usuarioId
    ]);

    $categoria = $stmt->fetch();

    if (!$categoria) {
        $pdo->rollBack();

        responder(404, [
            'erro' => 'Categoria nao encontrada'
        ]);
    }

    if ($categoria['tipo'] !== $tipo) {
        $pdo->rollBack();

        responder(400, [
            'erro' => 'Tipo da transacao incompativel com a categoria'
        ]);
    }
}

try {
    require_once __DIR__ . '/../../config/database.php';

    switch ($metodo) {
        case 'GET':

            $sql = "SELECT
                        t.id,
                        t.categoria_id,
                        c.nome AS categoria,
                        t.descricao,
                        t.valor,
                        t.tipo,
                        t.data
                    FROM transacoes t
                    INNER JOIN categorias c
                        ON c.id = t.categoria_id
                        AND c.usuario_id = t.usuario_id
                    WHERE t.usuario_id = :usuario_id";

            $parametros = [
                'usuario_id' => $usuarioId
            ];

            if ($id !== null) {
                $sql .= " AND t.id = :id";
                $parametros['id'] = $id;
            }

            if (isset($_GET['tipo'])) {
                $tipo = $_GET['tipo'];

                if (
                    !is_string($tipo) ||
                    !in_array($tipo, ['receita', 'despesa'], true)
                ) {
                    responder(400, ['erro' => 'Tipo de filtro invalido']);
                }

                $sql .= " AND t.tipo = :tipo";
                $parametros['tipo'] = $tipo;
            }

            if (isset($_GET['categoria_id'])) {
                $categoriaId = filter_var(
                    $_GET['categoria_id'],
                    FILTER_VALIDATE_INT
                );

                if ($categoriaId === false || $categoriaId <= 0) {
                    responder(400, [
                        'erro' => 'Categoria do filtro invalida'
                    ]);
                }

                $sql .= " AND t.categoria_id = :categoria_id";
                $parametros['categoria_id'] = $categoriaId;
            }

            if (isset($_GET['data_inicio'])) {
                $dataInicio = $_GET['data_inicio'];

                if (!validarDataFiltro($dataInicio)) {
                    responder(400, [
                        'erro' => 'Data inicial invalida'
                    ]);
                }

                $sql .= " AND t.data >= :data_inicio";
                $parametros['data_inicio'] = $dataInicio;
            }

            if (isset($_GET['data_fim'])) {
                $dataFim = $_GET['data_fim'];

                if (!validarDataFiltro($dataFim)) {
                    responder(400, [
                        'erro' => 'Data final invalida'
                    ]);
                }

                $sql .= " AND t.data <= :data_fim";
                $parametros['data_fim'] = $dataFim;
            }

            if (
                isset($dataInicio, $dataFim) &&
                $dataInicio > $dataFim
            ) {
                responder(400, [
                    'erro' => 'Data inicial nao pode ser maior que a data final'
                ]);
            }

            if ($id !== null) {
                $sql .= " ORDER BY t.data DESC, t.id DESC";

                $stmt = $pdo->prepare($sql);
                $stmt->execute($parametros);

                $transacao = $stmt->fetch();

                if (!$transacao) {
                    responder(404, [
                        'erro' => 'Transacao nao encontrada'
                    ]);
                }

                responder(200, [
                    'transacao' => $transacao
                ]);
            }

            // Configuracao da paginacao

            $pagina = 1;
            $limite = 10;

            if (isset($_GET['pagina'])) {
                $pagina = filter_var(
                    $_GET['pagina'],
                    FILTER_VALIDATE_INT
                );

                if ($pagina === false || $pagina <= 0) {
                    responder(400, [
                        'erro' => 'Pagina invalida'
                    ]);
                }
            }

            if (isset($_GET['limite'])) {
                $limite = filter_var(
                    $_GET['limite'],
                    FILTER_VALIDATE_INT
                );

                if (
                    $limite === false ||
                    $limite <= 0 ||
                    $limite > 100
                ) {
                    responder(400, [
                        'erro' => 'Limite deve estar entre 1 e 100'
                    ]);
                }
            }

            // Conta o total de registros encontrados

            $sqlTotal = "SELECT COUNT(*)
                         FROM transacoes t
                         WHERE t.usuario_id = :usuario_id";

            $parametrosTotal = [
                'usuario_id' => $usuarioId
            ];

            if (isset($tipo)) {
                $sqlTotal .= " AND t.tipo = :tipo";
                $parametrosTotal['tipo'] = $tipo;
            }

            if (isset($categoriaId)) {
                $sqlTotal .= " AND t.categoria_id = :categoria_id";
                $parametrosTotal['categoria_id'] = $categoriaId;
            }

            if (isset($dataInicio)) {
                $sqlTotal .= " AND t.data >= :data_inicio";
                $parametrosTotal['data_inicio'] = $dataInicio;
            }

            if (isset($dataFim)) {
                $sqlTotal .= " AND t.data <= :data_fim";
                $parametrosTotal['data_fim'] = $dataFim;
            }

            $stmtTotal = $pdo->prepare($sqlTotal);
            $stmtTotal->execute($parametrosTotal);

            $total = (int) $stmtTotal->fetchColumn();

            $totalPaginas = (int) ceil($total / $limite);

            // Calcula quantos registros devem ser ignorados

            $offset = ($pagina - 1) * $limite;

            // Busca somente os registros da pagina solicitada

            $sql .= " ORDER BY t.data DESC, t.id DESC
                      LIMIT :limite OFFSET :offset";

            $stmt = $pdo->prepare($sql);

            foreach ($parametros as $chave => $valor) {
                $stmt->bindValue(':' . $chave, $valor);
            }

            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

            $stmt->execute();

            responder(200, [
                'transacoes' => $stmt->fetchAll(),
                'paginacao' => [
                    'pagina' => $pagina,
                    'limite' => $limite,
                    'total' => $total,
                    'total_paginas' => $totalPaginas
                ]
            ]);

        case 'POST':

            $dados = validarTransacao(receberJson());

            $pdo->beginTransaction();

            verificarCategoria(
                $pdo,
                $usuarioId,
                $dados['categoria_id'],
                $dados['tipo']
            );

            $sql = "INSERT INTO transacoes
                    (
                        usuario_id,
                        categoria_id,
                        descricao,
                        valor,
                        tipo,
                        data
                    )
                    VALUES
                    (
                        :usuario_id,
                        :categoria_id,
                        :descricao,
                        :valor,
                        :tipo,
                        :data
                    )";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'usuario_id' => $usuarioId,
                'categoria_id' => $dados['categoria_id'],
                'descricao' => $dados['descricao'],
                'valor' => $dados['valor'],
                'tipo' => $dados['tipo'],
                'data' => $dados['data']
            ]);

            $novoId = (int) $pdo->lastInsertId();

            $pdo->commit();

            responder(201, [
                'mensagem' => 'Transacao criada com sucesso',
                'transacao' => array_merge(
                    ['id' => $novoId],
                    $dados
                )
            ]);

        case 'PUT':

            if ($id === null) {
                responder(400, ['erro' => 'ID obrigatorio']);
            }

            $dados = validarTransacao(receberJson());

            $pdo->beginTransaction();

            verificarCategoria(
                $pdo,
                $usuarioId,
                $dados['categoria_id'],
                $dados['tipo']
            );

            $sql = "SELECT id
                    FROM transacoes
                    WHERE id = :id
                    AND usuario_id = :usuario_id
                    FOR UPDATE";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'id' => $id,
                'usuario_id' => $usuarioId
            ]);

            if (!$stmt->fetch()) {
                $pdo->rollBack();

                responder(404, [
                    'erro' => 'Transacao nao encontrada'
                ]);
            }

            $sql = "UPDATE transacoes
                    SET categoria_id = :categoria_id,
                        descricao = :descricao,
                        valor = :valor,
                        tipo = :tipo,
                        data = :data
                    WHERE id = :id
                    AND usuario_id = :usuario_id";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'categoria_id' => $dados['categoria_id'],
                'descricao' => $dados['descricao'],
                'valor' => $dados['valor'],
                'tipo' => $dados['tipo'],
                'data' => $dados['data'],
                'id' => $id,
                'usuario_id' => $usuarioId
            ]);

            $pdo->commit();

            responder(200, [
                'mensagem' => 'Transacao atualizada com sucesso',
                'transacao' => array_merge(
                    ['id' => $id],
                    $dados
                )
            ]);

        case 'DELETE':

            if ($id === null) {
                responder(400, ['erro' => 'ID obrigatorio']);
            }

            $sql = "DELETE FROM transacoes
                    WHERE id = :id
                    AND usuario_id = :usuario_id";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'id' => $id,
                'usuario_id' => $usuarioId
            ]);

            if ($stmt->rowCount() === 0) {
                responder(404, [
                    'erro' => 'Transacao nao encontrada'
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

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    responder(500, [
        'erro' => 'Erro interno do servidor'
    ]);
}
