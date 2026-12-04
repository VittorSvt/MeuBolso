<?php

require_once __DIR__ . '/../../config/api.php';
require_once __DIR__ . '/../../config/auth.php';

verificarMetodo('GET');

$usuarioId = exigirAutenticacao();

$mes = filter_var(
    $_GET['mes'] ?? date('n'),
    FILTER_VALIDATE_INT
);

$ano = filter_var(
    $_GET['ano'] ?? date('Y'),
    FILTER_VALIDATE_INT
);

if (
    $mes === false ||
    $mes < 1 ||
    $mes > 12 ||
    $ano === false ||
    $ano < 1000 ||
    $ano > 9999
) {
    responder(400, [
        'erro' => 'Mes ou ano invalido'
    ]);
}

$inicio = sprintf('%04d-%02d-01', $ano, $mes);
$fim = date('Y-m-t', strtotime($inicio));

try {
    require_once __DIR__ . '/../../config/database.php';

    $sql = "SELECT
                COALESCE(SUM(
                    CASE WHEN tipo = 'receita'
                    THEN valor ELSE 0 END
                ), 0) AS receitas,

                COALESCE(SUM(
                    CASE WHEN tipo = 'despesa'
                    THEN valor ELSE 0 END
                ), 0) AS despesas,

                COALESCE(SUM(
                    CASE WHEN tipo = 'receita'
                    THEN valor ELSE -valor END
                ), 0) AS saldo,

                COUNT(*) AS quantidade

            FROM transacoes
            WHERE usuario_id = :usuario_id
            AND data BETWEEN :inicio AND :fim";

    $parametros = [
        'usuario_id' => $usuarioId,
        'inicio' => $inicio,
        'fim' => $fim
    ];

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);

    $resumo = $stmt->fetch();

    $sql = "SELECT
                c.id AS categoria_id,
                c.nome AS categoria,
                t.tipo,
                SUM(t.valor) AS total,
                COUNT(*) AS quantidade

            FROM transacoes t

            INNER JOIN categorias c
                ON c.id = t.categoria_id
                AND c.usuario_id = t.usuario_id

            WHERE t.usuario_id = :usuario_id
            AND t.data BETWEEN :inicio AND :fim

            GROUP BY c.id, c.nome, t.tipo
            ORDER BY total DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);

    $categorias = $stmt->fetchAll();

    responder(200, [
        'mes' => $mes,
        'ano' => $ano,
        'resumo' => $resumo,
        'categorias' => $categorias
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());

    responder(500, [
        'erro' => 'Erro interno do servidor'
    ]);
}
