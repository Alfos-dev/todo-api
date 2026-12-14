# To-Do API (PHP + Slim)

[![CI](https://github.com/Alfos-dev/todo-api/actions/workflows/ci.yml/badge.svg)](https://github.com/Alfos-dev/todo-api/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/Alfos-dev/todo-api)](https://github.com/Alfos-dev/todo-api/releases)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

API REST de lista de tarefas com **prioridades** e **filtros**, feita com PHP 8.1+, Slim Framework 4 e SQLite (PDO), com uma interface web simples que consome a própria API.

Exercita: rotas REST, códigos HTTP (200, 201, 400, 404, 405), validação de payload JSON, filtros por query string e respostas padronizadas em JSON.

## Documentação

- [Arquitetura e implementação](docs/ARQUITETURA.md): camadas, fluxo de requisições, modelo de dados, contrato REST, decisões técnicas, instalação, release e operação.

## Instalação rápida (recomendada)

Requisitos:

- PHP 8.1+ com `pdo`, `pdo_sqlite`, `mbstring` e `json`
- `curl` e `tar`

O Composer **não é necessário** para usar o pacote de release, que já inclui as dependências em `vendor/`.

```bash
curl -fsSL https://github.com/Alfos-dev/todo-api/releases/latest/download/install.sh | bash
```

O instalador baixa a última release, valida o checksum, instala em `~/todo-api` e inicia o servidor em http://localhost:8000.

Acesse:

- Interface: http://localhost:8000/
- API: http://localhost:8000/tasks
- Saúde: http://localhost:8000/health

Para parar o servidor, use `Ctrl+C`.

### Opções do instalador

```bash
# instalar sem iniciar
curl -fsSL https://github.com/Alfos-dev/todo-api/releases/latest/download/install.sh | bash -s -- --no-start

# instalar uma versão específica
curl -fsSL https://github.com/Alfos-dev/todo-api/releases/latest/download/install.sh | bash -s -- --version v1.0.0

# escolher diretório e porta
curl -fsSL https://github.com/Alfos-dev/todo-api/releases/latest/download/install.sh | bash -s -- --dir "$HOME/apps/todo-api" --port 8080
```

Depois de instalar sem iniciar:

```bash
~/todo-api/start.sh
# ou
PORT=8080 ~/todo-api/start.sh
```

Se preferir revisar o instalador antes de executar:

```bash
curl -fsSL -o install.sh https://github.com/Alfos-dev/todo-api/releases/latest/download/install.sh
less install.sh
bash install.sh
```

## Desenvolvimento

```bash
git clone https://github.com/Alfos-dev/todo-api.git
cd todo-api
composer install
composer start
```

O servidor sobe em http://localhost:8000. O banco SQLite é criado automaticamente em `database/tasks.sqlite` (use a variável `DB_PATH` para mudar o local).

```bash
DB_PATH=/tmp/tasks.sqlite composer start
```

## Interface web

A página inicial em `/` permite:

- criar tarefas com título, descrição, prioridade e prazo;
- listar, filtrar por status e prioridade;
- alterar o status entre `pending`, `in_progress` e `done`;
- remover tarefas;
- visualizar o JSON bruto da API.

A interface usa apenas HTML, CSS e JavaScript puro, sem build frontend, e faz requisições para os mesmos endpoints REST.

## Endpoints

| Método | Rota          | Descrição                   | Sucesso |
|--------|---------------|-----------------------------|---------|
| GET    | `/`           | Interface web               | 200     |
| GET    | `/health`     | Verificação de saúde        | 200     |
| GET    | `/tasks`      | Lista tarefas (com filtros) | 200     |
| GET    | `/tasks/{id}` | Busca uma tarefa            | 200     |
| POST   | `/tasks`      | Cria uma tarefa             | 201     |
| PATCH  | `/tasks/{id}` | Atualização parcial         | 200     |
| DELETE | `/tasks/{id}` | Remove uma tarefa           | 200     |

Erros: `400` (payload/parâmetros inválidos), `404` (tarefa ou rota não encontrada), `405` (método não permitido) e `500`.

### Campos da tarefa

| Campo         | Tipo   | Regras                                    |
|---------------|--------|-------------------------------------------|
| `title`       | string | obrigatório no POST, 1–120 caracteres     |
| `description` | string | opcional, até 2000 caracteres ou `null`   |
| `status`      | string | `pending` (padrão), `in_progress`, `done` |
| `priority`    | string | `low`, `medium` (padrão), `high`          |
| `due_date`    | string | opcional, formato `YYYY-MM-DD` ou `null`  |

### Filtros (query string)

`GET /tasks?status=pending&priority=high&limit=20&offset=0`

- `status` e `priority`: valores acima
- `limit`: 1–100 (padrão 50) · `offset`: ≥ 0 (padrão 0)

### Exemplos

```bash
# criar
curl -X POST http://localhost:8000/tasks \
  -H "Content-Type: application/json" \
  -d '{"title": "Estudar Slim", "priority": "high", "due_date": "2026-12-31"}'

# listar
curl http://localhost:8000/tasks

# atualizar parcialmente
curl -X PATCH http://localhost:8000/tasks/1 \
  -H "Content-Type: application/json" \
  -d '{"status": "done"}'

# filtrar
curl "http://localhost:8000/tasks?status=pending&priority=high"

# remover
curl -X DELETE http://localhost:8000/tasks/1
```

Resposta de criação:

```json
{
  "id": 1,
  "title": "Estudar Slim",
  "description": null,
  "status": "pending",
  "priority": "high",
  "due_date": "2026-12-31",
  "created_at": "2026-12-14T12:00:00Z",
  "updated_at": "2026-12-14T12:00:00Z"
}
```

Formato de erro:

```json
{
  "error": {
    "status": 400,
    "message": "Payload ou parâmetros inválidos",
    "details": [{ "field": "title", "message": "Campo obrigatório" }]
  }
}
```

## Testes

```bash
composer test
```

O projeto inclui:

- CI em `.github/workflows/ci.yml`, rodando os testes em PHP 8.1, 8.2, 8.3, 8.4 e 8.5 a cada push/PR;
- release automática em `.github/workflows/release.yml`, criada a partir de tags `v*.*.*`, com pacote `todo-api.tar.gz`, checksum e instalador.

## Estrutura

```
install.sh                 # instalador via curl
start.sh                   # inicia o servidor e a interface
docs/ARQUITETURA.md        # documentação técnica
public/
  index.php                # ponto de entrada da API
  favicon.svg
  assets/
    app.js                 # interface consumindo a API
    style.css
templates/index.html       # HTML da interface
src/
  Bootstrap.php            # rotas, middlewares e tratamento de erros
  HomeController.php       # interface e /health
  TaskController.php       # handlers dos endpoints
  TaskRepository.php       # acesso ao banco (PDO)
  TaskValidator.php        # validação de payload e filtros
  Database.php             # conexão e criação da tabela
  Exception/               # exceções de validação (400) e not found (404)
tests/
  TaskApiTest.php          # testes de integração da API
  UiTest.php               # testes da interface e do /health
```

## Repositório

- Código: https://github.com/Alfos-dev/todo-api
- Issues: https://github.com/Alfos-dev/todo-api/issues

## Licença

Este projeto está licenciado sob a [MIT License](LICENSE).
