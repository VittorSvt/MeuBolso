<?php

function responder(int $status, array $dados): void
{
    http_response_code($status);

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode($dados, JSON_UNESCAPED_UNICODE);

    exit;
}

function receberJson(): array
{
    $conteudo = file_get_contents('php://input');

    $dados = json_decode($conteudo, true);

    if (json_last_error() !== JSON_ERROR_NONE || !is_array($dados)) {
        responder(400, [
            'erro' => 'JSON invalido'
        ]);
    }

    return $dados;
}

function verificarMetodo(string $metodo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $metodo) {
        header('Allow: ' . $metodo);

        responder(405, [
            'erro' => 'Metodo nao permitido'
        ]);
    }
}
