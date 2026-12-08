# MeuBolso

API REST para controle de finanças pessoais, desenvolvida em PHP como projeto final da disciplina.

O MeuBolso permite que usuários organizem suas receitas e despesas, gerenciem categorias e acompanhem seu desempenho financeiro por meio de resumos mensais.

## Funcionalidades

- Cadastro de usuários.
- Autenticação por sessão.
- Consulta dos dados do usuário autenticado.
- Cadastro, consulta, edição e exclusão de categorias.
- Cadastro, consulta, edição e exclusão de transações financeiras.
- Separação entre receitas e despesas.
- Filtros de transações por tipo, categoria e período.
- Paginação dos resultados.
- Resumo financeiro mensal.
- Agrupamento de valores por categoria.
- Isolamento dos dados de cada usuário.

## Tecnologias utilizadas

- **PHP 8.3** — desenvolvimento da API.
- **MariaDB 11.4** — banco de dados relacional.
- **PDO** — conexão e consultas ao banco de dados.
- **Apache** — servidor web.
- **Docker e Docker Compose** — ambiente de desenvolvimento.
- **HTML, CSS e JavaScript** — estrutura da interface.

## Estrutura do projeto

```text
MeuBolso/
├── api/
│   ├── auth/
│   │   ├── cadastro.php
│   │   ├── login.php
│   │   ├── logout.php
│   │   └── me.php
│   ├── categorias/
│   │   └── index.php
│   ├── resumo/
│   │   └── index.php
│   └── transacoes/
│       └── index.php
├── config/
│   ├── api.php
│   ├── auth.php
│   └── database.php
├── database/
│   ├── schema.sql
│   └── seed.sql
├── docker/
├── public/
│   ├── css/
│   ├── js/
│   └── index.php
├── testes/
├── .env.example
├── compose.yaml
├── Dockerfile
└── README.md
```

## Como executar o projeto

### Pré-requisitos

- Docker.
- Docker Compose.
- Git.

### 1. Clonar o repositório

```bash
git clone https://github.com/VittorSvt/MeuBolso.git
cd MeuBolso
```

### 2. Configurar as variáveis de ambiente

Crie o arquivo `.env` a partir do exemplo:

```bash
cp .env.example .env
```

Edite o arquivo `.env` e configure as credenciais do banco de dados:

```env
DB_HOST=db
DB_NAME=meubolso
DB_USER=meubolso
DB_PASSWORD=sua_senha
DB_ROOT_PASSWORD=sua_senha_root
```

Utilize senhas próprias e fortes. O arquivo `.env` contém informações privadas e não deve ser enviado ao GitHub.

### 3. Iniciar os containers

```bash
docker compose up -d --build
```

O Docker irá construir o ambiente PHP com Apache e iniciar o banco MariaDB.

### 4. Verificar a aplicação

A aplicação ficará disponível em:

```text
http://localhost:8080
```

A rota inicial retorna informações sobre o funcionamento da aplicação e a conexão com o banco de dados.

### 5. Verificar os containers

```bash
docker compose ps
```

Para visualizar os logs:

```bash
docker compose logs -f
```

Para encerrar os containers:

```bash
docker compose down
```

**Observação:** os scripts `schema.sql` e `seed.sql` são executados na inicialização de um volume de banco novo. Se o volume já existir, o MariaDB não executará novamente esses scripts automaticamente.

## Banco de dados

O banco de dados utiliza três tabelas principais:

| Tabela | Responsabilidade |
|---|---|
| `usuarios` | Armazena os dados e credenciais dos usuários. |
| `categorias` | Armazena as categorias de receitas e despesas. |
| `transacoes` | Armazena as movimentações financeiras. |

### Relacionamentos

- Um usuário pode possuir várias categorias.
- Um usuário pode possuir várias transações.
- Uma categoria pode estar vinculada a várias transações.
- Cada transação pertence a um usuário e a uma categoria.

O banco utiliza chaves estrangeiras para manter a integridade dos relacionamentos e uma restrição para impedir valores de transações iguais ou inferiores a zero.

## Autenticação

A API utiliza autenticação baseada em sessões PHP.

Após realizar o login, o servidor cria uma sessão e envia um cookie ao cliente. As rotas protegidas utilizam essa sessão para identificar o usuário.

As configurações de sessão incluem:

- `HttpOnly`: impede o acesso ao cookie por JavaScript.
- `SameSite=Lax`: adiciona proteção contra determinados cenários de CSRF.
- `Secure`: habilitado quando a aplicação está sendo acessada por HTTPS.
- Regeneração do identificador da sessão após o login.

As senhas são armazenadas utilizando `password_hash()` e verificadas com `password_verify()`.

**Importante:** o ambiente local utiliza HTTP. Em produção, a aplicação deve ser disponibilizada por HTTPS.

## Documentação da API

**URL base:**

```text
http://localhost:8080
```

As respostas da API utilizam JSON e o cabeçalho:

```http
Content-Type: application/json
```

As rotas protegidas exigem uma sessão autenticada. Ao utilizar `curl`, é possível armazenar e reutilizar o cookie de sessão com `-c` e `-b`.

### 1. Autenticação

| Método | Endpoint | Descrição | Autenticação |
|---|---|---|---|
| POST | `/api/auth/cadastro.php` | Cadastrar usuário | Não |
| POST | `/api/auth/login.php` | Realizar login | Não |
| POST | `/api/auth/logout.php` | Encerrar sessão | Sim |
| GET | `/api/auth/me.php` | Consultar usuário autenticado | Sim |

#### Cadastro

```http
POST /api/auth/cadastro.php
```

Exemplo de corpo:

```json
{
  "nome": "João da Silva",
  "email": "joao@email.com",
  "senha": "Senha123!"
}
```

Resposta de sucesso: `201 Created`.

```json
{
  "mensagem": "Usuario cadastrado com sucesso",
  "usuario": {
    "id": 1,
    "nome": "João da Silva",
    "email": "joao@email.com"
  }
}
```

Validações:
- Nome entre 3 e 200 caracteres.
- E-mail válido, com até 150 caracteres.
- Senha entre 8 e 72 bytes.
- E-mail duplicado retorna `409 Conflict`.

#### Login

```http
POST /api/auth/login.php
```

Exemplo:

```json
{
  "email": "joao@email.com",
  "senha": "Senha123!"
}
```

Resposta de sucesso: `200 OK`.

```json
{
  "mensagem": "Login realizado com sucesso",
  "usuario": {
    "id": 1,
    "nome": "João da Silva",
    "email": "joao@email.com",
    "perfil": "usuario"
  }
}
```

Credenciais incorretas retornam `401 Unauthorized`.

#### Logout

```http
POST /api/auth/logout.php
```

Encerra a sessão e invalida o cookie de autenticação.

Resposta de sucesso: `204 No Content`.

#### Consultar usuário autenticado

```http
GET /api/auth/me.php
```

Resposta de sucesso: `200 OK`.

```json
{
  "usuario": {
    "id": 1,
    "nome": "João da Silva",
    "email": "joao@email.com",
    "perfil": "usuario"
  }
}
```

### 2. Categorias

**Endpoint:** `/api/categorias/index.php`

Todas as operações exigem autenticação.

| Método | Endpoint | Descrição | Sucesso |
|---|---|---|---|
| GET | `/api/categorias/index.php` | Lista as categorias do usuário | 200 |
| GET | `/api/categorias/index.php?id=1` | Busca uma categoria | 200 / 404 |
| POST | `/api/categorias/index.php` | Cria categoria | 201 |
| PUT | `/api/categorias/index.php?id=1` | Atualiza categoria | 200 |
| DELETE | `/api/categorias/index.php?id=1` | Remove categoria | 204 |

Corpo (POST/PUT):

```json
{ "nome": "Mercado", "tipo": "despesa" }
```

- `nome`: obrigatório, até 200 caracteres. `tipo`: `receita` ou `despesa`.
- Dados inválidos retornam `400`.
- Excluir uma categoria que possui transações retorna `409 Conflict`.

### 3. Transações

**Endpoint:** `/api/transacoes/index.php`

Todas as operações exigem autenticação.

| Método | Endpoint | Descrição | Sucesso |
|---|---|---|---|
| GET | `/api/transacoes/index.php` | Lista com filtros e paginação | 200 |
| GET | `/api/transacoes/index.php?id=1` | Busca uma transação | 200 / 404 |
| POST | `/api/transacoes/index.php` | Cria transação | 201 |
| PUT | `/api/transacoes/index.php?id=1` | Atualiza transação | 200 |
| DELETE | `/api/transacoes/index.php?id=1` | Remove transação | 204 |

Corpo (POST/PUT):

```json
{
  "categoria_id": 2,
  "descricao": "Compras no mercado",
  "valor": "350.75",
  "tipo": "despesa",
  "data": "2026-11-08"
}
```

Validações: valor positivo com até 2 casas decimais, data real no formato `AAAA-MM-DD`, tipo igual ao tipo da categoria (senão `400`) e categoria de outro usuário retorna `404`.

Filtros da listagem (query string): `tipo`, `categoria_id`, `data_inicio`, `data_fim`, `pagina` e `limite` (1 a 100, padrão 10).

### 4. Resumo mensal

`GET /api/resumo/index.php?mes=11&ano=2026` (autenticado) retorna os totais de receitas, despesas e saldo, e o total por categoria. Mês ou ano inválidos retornam `400`.

### Códigos de status utilizados

| Código | Quando ocorre |
|---|---|
| 200 OK | Consultas e atualizações bem-sucedidas, login |
| 201 Created | Cadastro de usuário, categoria ou transação |
| 204 No Content | DELETE e logout |
| 400 Bad Request | JSON inválido ou dados que não passam na validação do servidor |
| 401 Unauthorized | Sem sessão válida ou credenciais incorretas |
| 404 Not Found | Recurso inexistente (ou de outro usuário) |
| 405 Method Not Allowed | Método HTTP não suportado pela rota |
| 409 Conflict | E-mail já cadastrado; categoria com transações vinculadas |
| 500 Internal Server Error | Falha inesperada (detalhes apenas no log do servidor) |

### Exemplo com curl

```bash
curl -k -c cookies.txt -H 'Content-Type: application/json' \
  -d '{"email":"teste@meubolso.local","senha":"SUA_SENHA"}' \
  https://localhost:8443/api/auth/login.php

curl -k -b cookies.txt https://localhost:8443/api/transacoes/index.php
```

## Frontend

A interface está em `public/index.html` (HTML semântico), `public/css/style.css` (layout responsivo) e `public/js/scripts.js`. O JavaScript usa `fetch` com `credentials: 'same-origin'` para enviar o cookie de sessão, atualiza o DOM com os dados recebidos e exibe, em um elemento `role="alert"`, a mensagem de erro devolvida pela API. Os textos vindos do servidor são inseridos com `textContent`, nunca com `innerHTML`, evitando XSS.

Caminho de uma ação (ex.: criar transação): submit do formulário → `fetch POST /api/transacoes/index.php` → validação no servidor → `INSERT` via PDO → resposta `201` em JSON → o JavaScript recarrega a lista e o resumo e atualiza a tela.

## Testes automatizados

Com a aplicação rodando, execute:

```bash
./testes/smoke.sh
```

O script cadastra um usuário novo, faz login e percorre o CRUD conferindo os status 200, 201, 204, 400, 401, 404, 405 e 409, terminando com o logout.

## Decisões de projeto

- **Sessão com cookie** em vez de JWT: o servidor controla a sessão e consegue invalidá-la no logout.
- **Senhas com `password_hash()`** e `password_verify()`.
- **PDO com prepared statements**, evitando SQL injection.
- **Isolamento por usuário:** as consultas filtram pelo usuário da sessão.
- **Validação no servidor**; o frontend só melhora a experiência.
- **Caddy como proxy reverso** para ter HTTPS sem alterar o código PHP.
- **Docker Compose** para reproduzir o ambiente (aplicação, banco e proxy).