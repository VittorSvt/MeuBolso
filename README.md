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

| Método | Endpoint | Descrição |
|---|---|---|
| GET | `/api/categorias/index