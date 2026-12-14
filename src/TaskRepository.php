<?php

declare(strict_types=1);

namespace App;

use PDO;

final class TaskRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @param array{status?: string, priority?: string, limit: int, offset: int} $filters */
    public function all(array $filters): array
    {
        $where = [];
        $params = [];
        foreach (['status', 'priority'] as $field) {
            if (isset($filters[$field])) {
                $where[] = "{$field} = :{$field}";
                $params[$field] = $filters[$field];
            }
        }

        $sql = 'SELECT * FROM tasks'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY id LIMIT :limit OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue(':' . $name, $value);
        }
        $stmt->bindValue(':limit', $filters['limit'], PDO::PARAM_INT);
        $stmt->bindValue(':offset', $filters['offset'], PDO::PARAM_INT);
        $stmt->execute();

        return array_map([$this, 'hydrate'], $stmt->fetchAll());
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM tasks WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function create(array $data): array
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');
        $stmt = $this->pdo->prepare(
            'INSERT INTO tasks (title, description, status, priority, due_date, created_at, updated_at)
             VALUES (:title, :description, :status, :priority, :due_date, :now, :now2)'
        );
        $stmt->execute($data + ['now' => $now, 'now2' => $now]);

        return $this->find((int) $this->pdo->lastInsertId());
    }

    /** Os nomes das colunas vêm do TaskValidator (lista fixa), nunca direto do usuário. */
    public function update(int $id, array $data): array
    {
        $sets = [];
        foreach (array_keys($data) as $field) {
            $sets[] = "{$field} = :{$field}";
        }
        $sets[] = 'updated_at = :updated_at';

        $stmt = $this->pdo->prepare('UPDATE tasks SET ' . implode(', ', $sets) . ' WHERE id = :id');
        $stmt->execute($data + ['updated_at' => gmdate('Y-m-d\TH:i:s\Z'), 'id' => $id]);

        return $this->find($id);
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM tasks WHERE id = :id')->execute(['id' => $id]);
    }

    private function hydrate(array $row): array
    {
        $row['id'] = (int) $row['id'];

        return $row;
    }
}
