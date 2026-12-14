<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

/** Lançada quando a tarefa não existe (HTTP 404). */
final class TaskNotFoundException extends RuntimeException
{
    public function __construct(int $id)
    {
        parent::__construct("Tarefa {$id} não encontrada", 404);
    }
}
