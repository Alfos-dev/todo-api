# To-Do API (PHP + Slim)

[![CI](https://github.com/Alfos-dev/todo-api/actions/workflows/ci.yml/badge.svg)](https://github.com/Alfos-dev/todo-api/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

API REST de lista de tarefas com **prioridades** e **filtros**, feita com PHP 8.1+, Slim Framework 4 e SQLite (PDO).

Exercita: rotas REST, códigos HTTP (200, 201, 400, 404, 405), validação de payload JSON, filtros por query string e respostas padronizadas em JSON.

## Requisitos

- PHP 8.1+ com as extensões `pdo`, `pdo_sqlite`, `mbstring` e `json`
- [Composer](https://getcomposer.org)

## Como rodar

```bash
git clone https://github.com/Alfos-dev/todo-api.git
cd todo-api
composer install
composer start
```

A API sobe em http://localhost:8000. O banco SQLite é criado automaticamente em `database/tasks.sqlite` (use a variável `DB_PATH` para mudar o local).

```bash
DB_PATH=/tmp/tasks.sqlite composer start
```

## Endpoints

| Método | Rota          | Descrição                   | Sucesso |
|--------|---------------|-----------------------------|---------|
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

O projeto inclui uma workflow de CI em `.github/workflows/ci.yml` que valida o `composer.json` e roda os testes em PHP 8.1, 8.2, 8.3, 8.4 e 8.5 a cada push/PR.

## Estrutura

```
public/index.php          # ponto de entrada
src/
  Bootstrap.php           # rotas, middlewares e tratamento de erros
  TaskController.php      # handlers dos endpoints
  TaskRepository.php      # acesso ao banco (PDO)
  TaskValidator.php       # validação de payload e filtros
  Database.php            # conexão e criação da tabela
  Exception/              # exceções de validação (400) e not found (404)
tests/TaskApiTest.php     # testes de integração (PHPUnit)
```

## Repositório

- Código: https://github.com/Alfos-dev/todo-api
- Issues: https://github.com/Alfos-dev/todo-api/issues

## Licença

Este projeto está licenciado sob a [MIT License](LICENSE).
