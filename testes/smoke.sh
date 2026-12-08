#!/usr/bin/env bash
# Teste automatizado de ponta a ponta da API (requer a aplicacao rodando).
# Uso: ./testes/smoke.sh [URL_BASE]   (padrao: https://localhost:8443)
 
BASE="${1:-https://localhost:8443}"
JAR="$(mktemp)"
EMAIL="teste_$(date +%s)@exemplo.com"
FALHAS=0
 
# Executa curl e confere o status HTTP. Guarda o corpo em /tmp/resp.json
verificar() {
  local descricao="$1" esperado="$2"; shift 2
  local status
  status=$(curl -sk -o /tmp/resp.json -w '%{http_code}' -b "$JAR" -c "$JAR" "$@")
  if [ "$status" = "$esperado" ]; then
    echo "OK    $descricao -> $status"
  else
    echo "FALHA $descricao -> esperado $esperado, recebido $status"
    cat /tmp/resp.json; echo
    FALHAS=$((FALHAS + 1))
  fi
}
J='Content-Type: application/json'
 
verificar "rota protegida sem login (401)"      401 "$BASE/api/transacoes/index.php"
verificar "cadastro com dados invalidos (400)"  400 -X POST -H "$J" -d '{"nome":"a","email":"x","senha":"1"}' "$BASE/api/auth/cadastro.php"
verificar "cadastro valido (201)"               201 -X POST -H "$J" -d "{\"nome\":\"Teste Auto\",\"email\":\"$EMAIL\",\"senha\":\"Senha1234\"}" "$BASE/api/auth/cadastro.php"
verificar "cadastro duplicado (409)"            409 -X POST -H "$J" -d "{\"nome\":\"Teste Auto\",\"email\":\"$EMAIL\",\"senha\":\"Senha1234\"}" "$BASE/api/auth/cadastro.php"
verificar "login com senha errada (401)"        401 -X POST -H "$J" -d "{\"email\":\"$EMAIL\",\"senha\":\"errada123\"}" "$BASE/api/auth/login.php"
verificar "login valido (200)"                  200 -X POST -H "$J" -d "{\"email\":\"$EMAIL\",\"senha\":\"Senha1234\"}" "$BASE/api/auth/login.php"
verificar "usuario autenticado (200)"           200 "$BASE/api/auth/me.php"
 
verificar "criar categoria (201)"               201 -X POST -H "$J" -d '{"nome":"Mercado","tipo":"despesa"}' "$BASE/api/categorias/index.php"
CAT=$(sed -E 's/.*"categoria":\{"id":([0-9]+).*/\1/' /tmp/resp.json)
verificar "categoria invalida (400)"            400 -X POST -H "$J" -d '{"nome":"","tipo":"outro"}' "$BASE/api/categorias/index.php"
verificar "listar categorias (200)"             200 "$BASE/api/categorias/index.php"
 
verificar "criar transacao (201)"               201 -X POST -H "$J" -d "{\"categoria_id\":$CAT,\"descricao\":\"Compras\",\"valor\":\"50.90\",\"tipo\":\"despesa\",\"data\":\"2026-12-01\"}" "$BASE/api/transacoes/index.php"
TR=$(sed -E 's/.*"transacao":\{"id":([0-9]+).*/\1/' /tmp/resp.json)
verificar "valor negativo (400)"                400 -X POST -H "$J" -d "{\"categoria_id\":$CAT,\"descricao\":\"x\",\"valor\":\"-5\",\"tipo\":\"despesa\",\"data\":\"2026-12-01\"}" "$BASE/api/transacoes/index.php"
verificar "buscar transacao (200)"              200 "$BASE/api/transacoes/index.php?id=$TR"
verificar "transacao inexistente (404)"         404 "$BASE/api/transacoes/index.php?id=999999"
verificar "atualizar transacao (200)"           200 -X PUT -H "$J" -d "{\"categoria_id\":$CAT,\"descricao\":\"Compras mes\",\"valor\":\"60.00\",\"tipo\":\"despesa\",\"data\":\"2026-12-02\"}" "$BASE/api/transacoes/index.php?id=$TR"
verificar "resumo mensal (200)"                 200 "$BASE/api/resumo/index.php?mes=12&ano=2026"
verificar "excluir categoria com transacao (409)" 409 -X DELETE "$BASE/api/categorias/index.php?id=$CAT"
verificar "metodo nao permitido (405)"          405 -X PATCH "$BASE/api/transacoes/index.php?id=$TR"
verificar "excluir transacao (204)"             204 -X DELETE "$BASE/api/transacoes/index.php?id=$TR"
verificar "excluir categoria (204)"             204 -X DELETE "$BASE/api/categorias/index.php?id=$CAT"
verificar "logout (204)"                        204 -X POST "$BASE/api/auth/logout.php"
verificar "apos logout (401)"                   401 "$BASE/api/auth/me.php"
 
rm -f "$JAR" /tmp/resp.json
if [ "$FALHAS" -eq 0 ]; then echo "Todos os testes passaram."; else echo "$FALHAS teste(s) falharam."; exit 1; fi
 