<?php

declare(strict_types=1);

namespace App;

use App\Exception\TaskNotFoundException;
use App\Exception\ValidationException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use stdClass;

final class TaskController
{
    public function __construct(private readonly TaskRepository $tasks)
    {
    }

    public function index(Request $request, Response $response): Response
    {
        parse_str($request->getUri()->getQuery(), $query);
        $filters = TaskValidator::forFilters($query);

        return $this->json($response, $this->tasks->all($filters));
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        return $this->json($response, $this->findOrFail((int) $args['id']));
    }

    public function store(Request $request, Response $response): Response
    {
        $data = TaskValidator::forCreate($this->readJson($request));

        return $this->json($response, $this->tasks->create($data), 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $this->findOrFail($id);
        $data = TaskValidator::forUpdate($this->readJson($request));

        return $this->json($response, $this->tasks->update($id, $data));
    }

    public function destroy(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $this->findOrFail($id);
        $this->tasks->delete($id);

        return $this->json($response, ['message' => 'Tarefa removida com sucesso', 'id' => $id]);
    }

    private function findOrFail(int $id): array
    {
        return $this->tasks->find($id) ?? throw new TaskNotFoundException($id);
    }

    /** Lê o corpo da requisição e garante que é um objeto JSON válido. */
    private function readJson(Request $request): array
    {
        $raw = (string) $request->getBody();
        $decoded = json_decode($raw);

        if ($raw === '' || json_last_error() !== JSON_ERROR_NONE) {
            throw new ValidationException([['field' => 'body', 'message' => 'JSON inválido ou ausente']]);
        }
        if (!$decoded instanceof stdClass) {
            throw new ValidationException([['field' => 'body', 'message' => 'O corpo deve ser um objeto JSON']]);
        }

        return (array) $decoded;
    }

    private function json(Response $response, mixed $data, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
