<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

/** Lançada quando o payload ou a query string é inválido (HTTP 400). */
final class ValidationException extends RuntimeException
{
    /** @param list<array{field: string, message: string}> $errors */
    public function __construct(private readonly array $errors, string $message = 'Payload ou parâmetros inválidos')
    {
        parent::__construct($message, 400);
    }

    /** @return list<array{field: string, message: string}> */
    public function errors(): array
    {
        return $this->errors;
    }
}
