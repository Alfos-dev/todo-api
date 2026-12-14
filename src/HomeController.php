<?php

declare(strict_types=1);

namespace App;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use RuntimeException;

final class HomeController
{
    public function __construct(private readonly string $templatePath)
    {
    }

    public function index(Request $request, Response $response): Response
    {
        $html = @file_get_contents($this->templatePath);
        if ($html === false) {
            throw new RuntimeException('Template da interface não encontrado');
        }

        $response->getBody()->write($html);

        return $response->withHeader('Content-Type', 'text/html; charset=utf-8');
    }

    public function health(Request $request, Response $response): Response
    {
        $response->getBody()->write(json_encode(['status' => 'ok'], JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }
}
