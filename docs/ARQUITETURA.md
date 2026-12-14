# To-Do API — Arquitetura e Implementação

> Documentação técnica da versão **v1.0.1** do projeto
> [Alfos-dev/todo-api](https://github.com/Alfos-dev/todo-api).

## 1. Visão geral

A To-Do API é uma aplicação PHP que expõe uma API REST para gerenciamento de tarefas e uma interface web simples que consome essa mesma API. O projeto foi concebido para ser pequeno, legível e fácil de executar, sem abrir mão de conceitos importantes de arquitetura:

- separação entre entrada HTTP, validação, regras de aplicação e persistência;
- contrato REST explícito e respostas JSON padronizadas;
- persistência em SQLite via PDO, com consultas preparadas;
- frontend sem framework e sem etapa de build;
- testes de integração com PHPUnit;
- CI em múltiplas versões do PHP;
- distribuição por release com instalador via `curl`.

### 1.1 Objetivos

| Objetivo | Como é atendido |
|----------|-----------------|
| API REST previsível | Rotas Slim, métodos HTTP e códigos de status consistentes |
| Baixo custo de operação | SQLite, sem serviço externo de banco |
| Instalação simples | Release com `vendor/` e instalador `install.sh` |
| Interface utilizável | HTML/CSS/JS puro consumindo a API |
| Código testável | App Slim criado por factory e banco em memória nos testes |
| Evolução segura | Validação centralizada, prepared statements e testes de integração |

### 1.2 Escopo atual

Incluído:

- CRUD de tarefas;
- prioridades (`low`, `medium`, `high`);
- status (`pending`, `in_progress`, `done`);
- prazo opcional (`YYYY-MM-DD`);
- filtros por status e prioridade;
- paginação por `limit` e `offset`;
- interface web para criação, listagem, filtro, mudança de status e remoção;
- endpoint de saúde;
- instalador e release automatizada.

Fora do escopo:

- autenticação e autorização;
- multiusuário;
- notificações;
- anexos;
- auditoria;
- WebSocket/tempo real;
- deploy em produção com Nginx/Apache e PHP-FPM.

## 2. Stack tecnológica

| Camada | Tecnologia | Papel |
|--------|------------|-------|
| Linguagem | PHP 8.1+ | Execução da aplicação |
| Framework HTTP | Slim 4 | Roteamento, PSR-7, middleware de erros |
| HTTP | `slim/psr7` | Implementação PSR-7 |
| Persistência | PDO + SQLite | Acesso ao banco e criação do schema |
| Testes | PHPUnit 10.5 | Testes de integração |
| Frontend | HTML, CSS e JavaScript puro | Interface sem build |
| Automação | GitHub Actions | CI e release |
| Distribuição | `install.sh` + `tar.gz` | Instalação via `curl` |

### 2.1 Decisões principais

1. **Slim em vez de framework full-stack**
   O domínio é pequeno e o foco é o contrato REST. O Slim oferece roteamento e PSR-7 sem impor ORM, camada de templates ou estrutura de projeto.

2. **SQLite em vez de banco cliente-servidor**
   Elimina infraestrutura externa, simplifica o instalador e é suficiente para uso local, demonstrações e projetos pequenos.

3. **PDO em vez de ORM**
   Mantém o SQL explícito e o comportamento previsível. O volume de consultas é baixo e o schema é simples.

4. **Frontend sem framework**
   A interface é um consumidor da API. Não há npm, bundler ou etapa de build, o que reduz a complexidade operacional.

5. **Release com dependências embutidas**
   O pacote de distribuição inclui `vendor/`, permitindo que usuários finais precisem apenas de PHP, não de Composer.

## 3. Arquitetura

### 3.1 Visão em camadas

```mermaid
flowchart LR
    B[Browser / curl / Postman]
    W[Servidor HTTP<br/>PHP built-in server]
    S[Slim App<br/>rotas + error middleware]
    H[HomeController]
    C[TaskController]
    V[TaskValidator]
    R[TaskRepository]
    D[(SQLite<br/>tasks.sqlite)]
    T[templates/index.html]
    A[public/assets<br/>app.js + style.css]

    B --> W
    W --> S
    S --> H
    S --> C
    H --> T
    C --> V
    C --> R
    R --> D
    B --> A
```

A aplicação segue uma arquitetura em camadas enxuta:

| Camada | Componentes | Responsabilidade |
|--------|-------------|------------------|
| Entrada | `public/index.php`, `Bootstrap` | Criar PDO, migrar schema, montar o app e registrar rotas |
| Interface HTTP | `TaskController`, `HomeController` | Traduzir HTTP para chamadas internas e produzir respostas |
| Validação | `TaskValidator` | Validar payloads, filtros e normalizar dados |
| Domínio/aplicação | `TaskController` + exceções | Orquestrar operações e regras de existência |
| Persistência | `TaskRepository`, `Database` | SQL, hidratação e conexão |
| Apresentação web | `templates/index.html`, `public/assets/*` | Interface que consome a API |

Não há container de injeção de dependências. A composição é manual e explícita em `Bootstrap::create()`.

### 3.2 Estrutura de diretórios

```text
.
├── .github/
│   └── workflows/
│       ├── ci.yml                 # testes em PHP 8.1–8.5
│       └── release.yml            # empacotamento e GitHub Release
├── database/
│   └── .gitkeep                   # diretório do SQLite; arquivo .sqlite é ignorado
├── docs/
│   └── ARQUITETURA.md             # este documento
├── public/
│   ├── index.php                  # front controller
│   ├── favicon.svg
│   └── assets/
│       ├── app.js                 # cliente da API
│       └── style.css
├── src/
│   ├── Bootstrap.php              # composição, rotas e tratamento de erros
│   ├── Database.php               # conexão e migração
│   ├── HomeController.php         # interface e /health
│   ├── TaskController.php         # handlers REST
│   ├── TaskRepository.php         # acesso a dados
│   ├── TaskValidator.php          # validação
│   └── Exception/
│       ├── TaskNotFoundException.php
│       └── ValidationException.php
├── templates/
│   └── index.html                 # shell HTML da interface
├── tests/
│   ├── TaskApiTest.php            # integração da API
│   └── UiTest.php                 # interface e /health
├── install.sh                     # instalador via curl
├── start.sh                       # inicialização do servidor
├── composer.json
├── composer.lock
├── phpunit.xml
├── README.md
└── LICENSE
```

## 4. Fluxo de uma requisição

### 4.1 Bootstrap

Toda requisição passa por `public/index.php`:

```php
$pdo = Database::connect();
Database::migrate($pdo);

Bootstrap::create($pdo)->run();
```

Sequência:

1. o autoload do Composer é carregado;
2. `Database::connect()` abre o SQLite configurado em `DB_PATH` ou no caminho padrão;
3. `Database::migrate()` garante a tabela e os índices;
4. `Bootstrap::create()` registra rotas e middleware;
5. `run()` processa a requisição.

A migração é idempotente (`CREATE TABLE IF NOT EXISTS` e `CREATE INDEX IF NOT EXISTS`), o que permite executá-la a cada requisição. Para produção, o recomendado é separar migração de inicialização.

### 4.2 Requisição de API

```mermaid
sequenceDiagram
    participant C as Cliente
    participant S as Slim
    participant T as TaskController
    participant V as TaskValidator
    participant R as TaskRepository
    participant D as SQLite

    C->>S: POST /tasks + JSON
    S->>T: store(request, response)
    T->>T: readJson()
    T->>V: forCreate(payload)
    V-->>T: dados validados ou ValidationException
    T->>R: create(dados)
    R->>D: INSERT preparado
    D-->>R: id gerado
    R->>D: SELECT da tarefa criada
    D-->>R: linha
    R-->>T: tarefa hidratada
    T-->>C: 201 + JSON
```

### 4.3 Requisição da interface

```mermaid
sequenceDiagram
    participant B as Browser
    participant S as Slim
    participant H as HomeController
    participant J as app.js
    participant A as API /tasks

    B->>S: GET /
    S->>H: index()
    H-->>B: HTML da interface
    B->>J: carrega /assets/app.js
    J->>A: GET /tasks?limit=100
    A-->>J: JSON
    J->>B: renderiza tarefas no DOM
```

A interface não acessa o banco diretamente. Toda operação passa pela API REST.

## 5. Componentes da aplicação

### 5.1 `public/index.php`

Ponto de entrada da aplicação. Não contém regra de negócio; apenas inicializa infraestrutura e delega ao `Bootstrap`.

### 5.2 `Bootstrap`

Responsável por:

- criar o app Slim;
- instanciar controllers e repositório;
- registrar as rotas;
- adicionar o middleware de roteamento;
- instalar o middleware de erros com handler customizado.

Rotas registradas:

```php
$app->get('/', [$home, 'index']);
$app->get('/health', [$home, 'health']);
$app->get('/tasks', [$controller, 'index']);
$app->get('/tasks/{id:[0-9]+}', [$controller, 'show']);
$app->post('/tasks', [$controller, 'store']);
$app->patch('/tasks/{id:[0-9]+}', [$controller, 'update']);
$app->delete('/tasks/{id:[0-9]+}', [$controller, 'destroy']);
```

O parâmetro `{id:[0-9]+}` restringe IDs a dígitos. Caminhos que não correspondem a nenhuma rota resultam em 404 JSON.

### 5.3 `HomeController`

Serve a interface e o endpoint de saúde.

- `index()`: lê `templates/index.html` e responde como `text/html; charset=utf-8`.
- `health()`: responde `{"status":"ok"}` como `application/json`.

O `/health` é um **liveness check** simples: verifica se o processo HTTP está respondendo. Ele não testa a conexão com o banco nem dependências externas.

### 5.4 `TaskController`

Camada de interface HTTP. Suas responsabilidades:

- ler e interpretar o corpo JSON;
- chamar o validador;
- chamar o repositório;
- converter resultados em respostas JSON;
- lançar `TaskNotFoundException` quando necessário.

Handlers:

| Handler | Operação |
|---------|----------|
| `index` | valida filtros e lista tarefas |
| `show` | busca tarefa por ID |
| `store` | valida e cria tarefa |
| `update` | verifica existência, valida e atualiza |
| `destroy` | verifica existência e remove |

O método `readJson()` garante que:

- o corpo não está vazio;
- o JSON é sintaticamente válido;
- o valor raiz é um objeto JSON, não um array ou escalar.

### 5.5 `TaskValidator`

Centraliza as regras de entrada, evitando validação espalhada.

Responsabilidades:

- rejeitar campos desconhecidos;
- validar tipos, tamanhos e valores permitidos;
- aplicar defaults no `POST`;
- exigir ao menos um campo no `PATCH`;
- validar e normalizar filtros da query string;
- lançar `ValidationException` com lista de erros por campo.

Regras:

| Campo | Regra |
|-------|-------|
| `title` | string, obrigatório no POST, 1–120 caracteres após `trim` |
| `description` | string de até 2000 caracteres ou `null` |
| `status` | `pending`, `in_progress` ou `done` |
| `priority` | `low`, `medium` ou `high` |
| `due_date` | `YYYY-MM-DD` válido ou `null` |

O validador de data usa `DateTimeImmutable::createFromFormat('!Y-m-d', ...)` e compara o resultado formatado com a entrada, evitando aceitar datas normalizadas silenciosamente, como `2026-02-31`.

### 5.6 `TaskRepository`

Concentra o SQL e a hidratação dos dados.

- `all()` monta filtros opcionais e paginação;
- `find()` busca por ID;
- `create()` insere e retorna a tarefa criada;
- `update()` atualiza apenas os campos enviados;
- `delete()` remove por ID;
- `hydrate()` converte `id` para inteiro.

Todas as consultas usam **prepared statements**. No `update()`, os nomes das colunas vêm do conjunto fixo validado por `TaskValidator`, nunca diretamente do usuário.

### 5.7 `Database`

- resolve o caminho do SQLite (`DB_PATH` ou `database/tasks.sqlite`);
- cria o diretório se necessário;
- configura `PDO::ERRMODE_EXCEPTION` e `FETCH_ASSOC`;
- cria a tabela e os índices de forma idempotente.

### 5.8 Exceções

| Exceção | HTTP | Uso |
|---------|------|-----|
| `ValidationException` | 400 | payload, JSON ou filtros inválidos; carrega `details` |
| `TaskNotFoundException` | 404 | tarefa inexistente |

O handler de erros em `Bootstrap` converte exceções conhecidas em JSON padronizado. Qualquer exceção não mapeada resulta em 500 genérico, sem vazar detalhes internos.

## 6. Modelo de dados

### 6.1 Tabela `tasks`

| Coluna | Tipo SQLite | Restrições | Observação |
|--------|-------------|------------|------------|
| `id` | INTEGER | PK, AUTOINCREMENT | Convertido para `int` na hidratação |
| `title` | TEXT | NOT NULL | 1–120 caracteres validados na aplicação |
| `description` | TEXT | NULL | até 2000 caracteres |
| `status` | TEXT | NOT NULL, default `pending` | valores validados na aplicação |
| `priority` | TEXT | NOT NULL, default `medium` | valores validados na aplicação |
| `due_date` | TEXT | NULL | data `YYYY-MM-DD` |
| `created_at` | TEXT | NOT NULL | UTC em formato ISO 8601 |
| `updated_at` | TEXT | NOT NULL | UTC em formato ISO 8601 |

Índices:

- `idx_tasks_status` em `status`;
- `idx_tasks_priority` em `priority`.

Os valores de `status` e `priority` não usam `CHECK` no banco; a fonte de verdade é o `TaskValidator`. Datas são armazenadas como texto para manter compatibilidade e simplicidade com SQLite.

### 6.2 Persistência e caminho do banco

O caminho padrão é:

```text
<raiz-do-projeto>/database/tasks.sqlite
```

Pode ser alterado com:

```bash
DB_PATH=/caminho/tasks.sqlite ./start.sh
```

O arquivo é ignorado pelo Git. O diretório `database/` é mantido no repositório por meio de `.gitkeep`.

## 7. Contrato REST

### 7.1 Endpoints

| Método | Rota | Descrição | Sucesso |
|--------|------|-----------|---------|
| GET | `/` | Interface web | 200 |
| GET | `/health` | Saúde do processo | 200 |
| GET | `/tasks` | Lista com filtros | 200 |
| GET | `/tasks/{id}` | Busca tarefa | 200 |
| POST | `/tasks` | Cria tarefa | 201 |
| PATCH | `/tasks/{id}` | Atualização parcial | 200 |
| DELETE | `/tasks/{id}` | Remove tarefa | 200 |

### 7.2 Filtros

```text
GET /tasks?status=pending&priority=high&limit=20&offset=0
```

| Parâmetro | Regra | Padrão |
|-----------|-------|--------|
| `status` | `pending`, `in_progress`, `done` | sem filtro |
| `priority` | `low`, `medium`, `high` | sem filtro |
| `limit` | inteiro entre 1 e 100 | 50 |
| `offset` | inteiro ≥ 0 | 0 |

### 7.3 Exemplo de criação

```bash
curl -X POST http://localhost:8000/tasks \
  -H "Content-Type: application/json" \
  -d '{"title":"Estudar Slim","priority":"high","due_date":"2026-12-31"}'
```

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

### 7.4 Formato de erro

```json
{
  "error": {
    "status": 400,
    "message": "Payload ou parâmetros inválidos",
    "details": [
      { "field": "title", "message": "Campo obrigatório" }
    ]
  }
}
```

### 7.5 Códigos de status

| Código | Situação |
|--------|----------|
| 200 | leitura, atualização ou remoção com sucesso |
| 201 | tarefa criada |
| 400 | JSON inválido, campo inválido, filtro inválido ou PATCH vazio |
| 404 | tarefa ou rota inexistente |
| 405 | método não permitido para a rota |
| 500 | erro interno não mapeado |

## 8. Interface web

### 8.1 Arquitetura

A interface é composta por:

- `templates/index.html`: estrutura semântica e template de card de tarefa;
- `public/assets/style.css`: layout responsivo e estados visuais;
- `public/assets/app.js`: cliente da API.

Não há engine de templates, framework frontend, npm ou bundler. O HTML é servido pelo `HomeController`; os arquivos estáticos são servidos diretamente pelo servidor web a partir de `public/`.

### 8.2 Comportamento

A interface permite:

- criar tarefas com título, descrição, prioridade e prazo;
- listar tarefas;
- filtrar por status e prioridade;
- alterar o status por um seletor;
- remover tarefas com confirmação;
- exibir erros de validação retornados pela API;
- indicar prazos vencidos;
- abrir o JSON bruto em `/tasks`.

### 8.3 Comunicação com a API

Todas as operações usam `fetch` com caminhos relativos:

| Ação da interface | Requisição |
|-------------------|------------|
| Carregar lista | `GET /tasks?limit=100&...` |
| Criar tarefa | `POST /tasks` |
| Alterar status | `PATCH /tasks/{id}` com `{"status":"..."}` |
| Remover tarefa | `DELETE /tasks/{id}` |

A interface limita a listagem a 100 itens, que é o máximo aceito pelo endpoint. Ela não implementa paginação visual.

### 8.4 Segurança no frontend

- conteúdo dinâmico é inserido com `textContent`, não `innerHTML`;
- erros da API são exibidos como texto;
- não há armazenamento de tokens ou dados sensíveis no navegador;
- as requisições são same-origin, sem necessidade de CORS;
- a API continua sendo a autoridade de validação.

### 8.5 Acessibilidade e UX

- labels associados aos campos;
- `aria-live` para a lista de tarefas;
- feedback de erro com `role="alert"`;
- foco visível para navegação por teclado;
- layout responsivo para telas pequenas;
- estados de carregamento e botões desabilitados durante operações.

## 9. Tratamento de erros e segurança

### 9.1 Mapeamento de erros

| Origem | Tratamento |
|--------|------------|
| `ValidationException` | 400 com `details` por campo |
| `TaskNotFoundException` | 404 com mensagem |
| `HttpMethodNotAllowedException` | 405 |
| `HttpException` 404 | 404 “Rota não encontrada” |
| Outras exceções | 500 genérico |

O middleware é configurado com `displayErrorDetails`, `logErrors` e `logErrorDetails` desativados. Em produção, recomenda-se habilitar logging estruturado sem expor detalhes ao cliente.

### 9.2 Proteções implementadas

- **SQL injection**: prepared statements em todas as consultas;
- **Mass assignment**: lista fixa de campos aceitos;
- **Colunas dinâmicas no UPDATE**: apenas campos previamente validados;
- **XSS na interface**: uso de `textContent`;
- **Vazamento de stack trace**: resposta 500 genérica;
- **Validação de tipos**: strings, datas e inteiros verificados antes da persistência.

### 9.3 Limitações conhecidas

- não há autenticação/autorização;
- não há rate limiting;
- não há CORS configurado, pois a interface é same-origin;
- `/health` não verifica o banco;
- o handler 405 não adiciona o cabeçalho `Allow`;
- não há logs de erro configurados por padrão;
- SQLite não é ideal para alta concorrência de escrita.

## 10. Instalação e distribuição

### 10.1 Desenvolvimento

```bash
git clone https://github.com/Alfos-dev/todo-api.git
cd todo-api
composer install
composer start
```

O script `composer start` executa:

```text
php -S 127.0.0.1:8000 -t public
```

### 10.2 Instalação via release

```bash
curl -fsSL https://github.com/Alfos-dev/todo-api/releases/latest/download/install.sh | bash
```

O instalador:

1. valida `curl`, `tar`, `awk` e PHP;
2. verifica PHP 8.1+ e extensões `pdo_sqlite`, `mbstring` e `json`;
3. resolve a release (`latest` ou tag fixa);
4. baixa `todo-api.tar.gz` e o checksum SHA-256;
5. valida o checksum;
6. verifica se o pacote contém `public/index.php`;
7. extrai em `~/todo-api` ou no diretório informado;
8. preserva um banco existente;
9. inicia o servidor, salvo com `--no-start`.

### 10.3 Variáveis e opções

| Variável/opção | Padrão | Função |
|----------------|--------|--------|
| `TODO_API_VERSION` / `--version` | `latest` | versão da release |
| `TODO_API_DIR` / `--dir` | `~/todo-api` | diretório de instalação |
| `HOST` / `--host` | `127.0.0.1` | interface de escuta |
| `PORT` / `--port` | `8000` | porta HTTP |
| `PHP_BIN` | `php` | executável PHP |
| `DB_PATH` | `database/tasks.sqlite` | caminho do banco |
| `--no-start` | desativado | instala sem iniciar |

### 10.4 Pipeline de release

```mermaid
flowchart LR
    T[Tag v*.*.*] --> CI[GitHub Actions]
    CI --> V[composer validate]
    V --> I[composer install]
    I --> P[composer test]
    P --> D[install --no-dev]
    D --> B[montar dist + vendor]
    B --> A[tar.gz + sha256]
    A --> R[GitHub Release]
```

A release inclui:

- `public/`, `src/`, `templates/`, `docs/` e `vendor/`;
- `composer.json` e `composer.lock`;
- `README.md`, `LICENSE`, `install.sh` e `start.sh`;
- `database/.gitkeep`.

Os testes rodam antes do empacotamento. As dependências de desenvolvimento não são incluídas no artefato final.

## 11. Testes e qualidade

### 11.1 Estratégia

Os testes são de integração: criam o app Slim completo com SQLite em memória e exercitam as rotas HTTP via PSR-7. Isso cobre roteamento, validação, controller, repositório, banco e serialização JSON em conjunto.

`tests/TaskApiTest.php` cobre:

- criação com defaults;
- validação de título, prioridade, data, campos desconhecidos e JSON inválido;
- busca e 404;
- filtros e filtros inválidos;
- PATCH parcial, PATCH vazio e 404;
- DELETE e idempotência de 404;
- rota desconhecida;
- 405;
- paginação;
- limpeza de campos anuláveis.

`tests/UiTest.php` cobre:

- `GET /` com HTML e elementos esperados;
- `GET /health` com JSON.

### 11.2 Execução

```bash
composer test
```

Resultado atual:

```text
OK (19 tests, 47 assertions)
```

### 11.3 CI

`.github/workflows/ci.yml` executa:

1. `composer validate --strict`;
2. `composer install`;
3. `composer test`.

Matriz de PHP: **8.1, 8.2, 8.3, 8.4 e 8.5**.

### 11.4 Limitações dos testes

- não há testes unitários isolados do repositório ou validador;
- não há testes de navegador automatizados para o JavaScript;
- o SQLite em memória não reproduz todos os cenários de concorrência;
- o servidor embutido do PHP não é exercitado no CI; os testes usam o app Slim diretamente.

## 12. Operação

### 12.1 Inicialização

```bash
./start.sh
```

Equivalente a:

```bash
php -S 127.0.0.1:8000 -t public
```

Variáveis:

```bash
HOST=0.0.0.0 PORT=8080 DB_PATH=/var/lib/todo-api/tasks.sqlite ./start.sh
```

### 12.2 Banco

- criado automaticamente na primeira requisição;
- caminho padrão: `database/tasks.sqlite`;
- reset local:

```bash
rm -f database/tasks.sqlite
```

### 12.3 Produção

O servidor embutido do PHP é adequado para desenvolvimento e demonstração. Para produção:

- usar Nginx ou Apache com PHP-FPM;
- apontar o document root para `public/`;
- impedir acesso direto a `src/`, `vendor/`, `database/` e arquivos de configuração;
- executar migrações em etapa própria;
- configurar HTTPS;
- habilitar logs de aplicação e de acesso;
- configurar backup do arquivo SQLite;
- adicionar autenticação e rate limiting se a API for exposta;
- monitorar espaço em disco e locks de escrita do SQLite.

## 13. Decisões e trade-offs

| Decisão | Benefício | Custo |
|---------|-----------|-------|
| SQLite | zero infraestrutura, instalação trivial | concorrência de escrita limitada |
| PDO/SQL explícito | transparência e controle | mais SQL manual que ORM |
| Validação centralizada | consistência e erros previsíveis | validador cresce com o domínio |
| Migração no bootstrap | simplicidade | custo e acoplamento em produção |
| Frontend sem build | simplicidade e deploy estático | sem componentização/type checking |
| Release com `vendor/` | usuário não precisa de Composer | artefato maior |
| Sem autenticação | escopo pequeno e foco didático | não pronto para exposição pública |

## 14. Evoluções recomendadas

1. Adicionar autenticação por token e escopo por usuário.
2. Criar migrações versionadas em vez de migração no bootstrap.
3. Adicionar OpenAPI/Swagger e validar o contrato no CI.
4. Incluir logs estruturados e correlação de requisições.
5. Adicionar `Allow` no 405 e testes de cabeçalhos.
6. Implementar paginação visual na interface.
7. Adicionar Dockerfile e `compose.yaml` como alternativa ao instalador.
8. Adicionar testes de navegador para o fluxo principal da UI.
9. Avaliar PostgreSQL para cenários multiusuário/concorrentes.
10. Adicionar rate limiting e cabeçalhos de segurança.

## 15. Referências

- [Slim Framework 4](https://www.slimframework.com/docs/v4/)
- [PSR-7 — HTTP Message Interfaces](https://www.php-fig.org/psr/psr-7/)
- [PSR-15 — HTTP Server Middleware](https://www.php-fig.org/psr/psr-15/)
- [PHP PDO](https://www.php.net/manual/pt_BR/book.pdo.php)
- [SQLite](https://www.sqlite.org/docs.html)
- [PHPUnit](https://phpunit.de/documentation.html)
- [GitHub Actions](https://docs.github.com/actions)
- [Semantic Versioning](https://semver.org/lang/pt-BR/)
