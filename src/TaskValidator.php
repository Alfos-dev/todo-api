<?php

declare(strict_types=1);

namespace App;

use App\Exception\ValidationException;
use DateTimeImmutable;

final class TaskValidator
{
    public const STATUSES = ['pending', 'in_progress', 'done'];
    public const PRIORITIES = ['low', 'medium', 'high'];

    private const FIELDS = ['title', 'description', 'status', 'priority', 'due_date'];

    /** Valida o corpo do POST (title obrigatório; aplica valores padrão). */
    public static function forCreate(array $input): array
    {
        $data = self::validate($input, true);

        return $data + [
            'description' => null,
            'status' => 'pending',
            'priority' => 'medium',
            'due_date' => null,
        ];
    }

    /** Valida o corpo do PATCH (todos os campos opcionais, mas ao menos um). */
    public static function forUpdate(array $input): array
    {
        if ($input === []) {
            throw new ValidationException([
                ['field' => 'body', 'message' => 'Envie ao menos um campo para atualizar'],
            ]);
        }

        return self::validate($input, false);
    }

    /** Valida os filtros da query string do GET /tasks. */
    public static function forFilters(array $query): array
    {
        $errors = [];
        $filters = ['limit' => 50, 'offset' => 0];

        foreach (['status' => self::STATUSES, 'priority' => self::PRIORITIES] as $field => $allowed) {
            if (isset($query[$field]) && $query[$field] !== '') {
                if (!is_string($query[$field]) || !in_array($query[$field], $allowed, true)) {
                    $errors[] = ['field' => $field, 'message' => 'Valores aceitos: ' . implode(', ', $allowed)];
                } else {
                    $filters[$field] = $query[$field];
                }
            }
        }

        if (isset($query['limit'])) {
            $limit = filter_var($query['limit'], FILTER_VALIDATE_INT);
            if ($limit === false || $limit < 1 || $limit > 100) {
                $errors[] = ['field' => 'limit', 'message' => 'Deve ser um inteiro entre 1 e 100'];
            } else {
                $filters['limit'] = $limit;
            }
        }

        if (isset($query['offset'])) {
            $offset = filter_var($query['offset'], FILTER_VALIDATE_INT);
            if ($offset === false || $offset < 0) {
                $errors[] = ['field' => 'offset', 'message' => 'Deve ser um inteiro maior ou igual a 0'];
            } else {
                $filters['offset'] = $offset;
            }
        }

        if ($errors) {
            throw new ValidationException($errors);
        }

        return $filters;
    }

    private static function validate(array $input, bool $isCreate): array
    {
        $errors = [];
        $data = [];

        foreach (array_diff(array_map('strval', array_keys($input)), self::FIELDS) as $unknown) {
            $errors[] = ['field' => $unknown, 'message' => 'Campo desconhecido'];
        }

        if (array_key_exists('title', $input)) {
            $title = $input['title'];
            if (!is_string($title) || trim($title) === '') {
                $errors[] = ['field' => 'title', 'message' => 'Deve ser um texto não vazio'];
            } elseif (mb_strlen(trim($title)) > 120) {
                $errors[] = ['field' => 'title', 'message' => 'Máximo de 120 caracteres'];
            } else {
                $data['title'] = trim($title);
            }
        } elseif ($isCreate) {
            $errors[] = ['field' => 'title', 'message' => 'Campo obrigatório'];
        }

        if (array_key_exists('description', $input)) {
            $desc = $input['description'];
            if ($desc !== null && (!is_string($desc) || mb_strlen($desc) > 2000)) {
                $errors[] = ['field' => 'description', 'message' => 'Deve ser texto com até 2000 caracteres ou null'];
            } else {
                $data['description'] = $desc;
            }
        }

        foreach (['status' => self::STATUSES, 'priority' => self::PRIORITIES] as $field => $allowed) {
            if (array_key_exists($field, $input)) {
                if (!is_string($input[$field]) || !in_array($input[$field], $allowed, true)) {
                    $errors[] = ['field' => $field, 'message' => 'Valores aceitos: ' . implode(', ', $allowed)];
                } else {
                    $data[$field] = $input[$field];
                }
            }
        }

        if (array_key_exists('due_date', $input)) {
            $date = $input['due_date'];
            if ($date !== null && !self::isValidDate($date)) {
                $errors[] = ['field' => 'due_date', 'message' => 'Use o formato YYYY-MM-DD (ou null)'];
            } else {
                $data['due_date'] = $date;
            }
        }

        if ($errors) {
            throw new ValidationException($errors);
        }

        return $data;
    }

    private static function isValidDate(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
