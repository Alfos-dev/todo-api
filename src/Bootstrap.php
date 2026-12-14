<?php

declare(strict_types=1);

namespace App;

use App\Exception\TaskNotFoundException;
use App\Exception\ValidationException;
use PDO;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpException;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Factory\AppFactory;
use Slim\App;
use Throwable;

final class Bootstrap
{
    public static function create(PDO $pdo): App
    {
        $app = AppFactory::create();
        $controller = new TaskController(new TaskRepository($pdo));
        $home = new HomeController(__DIR__ . '/../templates/index.html');

        $app->get('/', [$home, 'index']);
        $app->get('/health', [$home, 'health']);
        $app->get('/tasks', [$controller, 'index']);
        $app->get('/tasks/{id:[0-9]+}', [$controller, 'show']);
        $app->post('/tasks', [$controller, 'store']);
        $app->patch('/tasks/{id:[0-9]+}', [$controller, 'update']);
        $app->delete('/tasks/{id:[0-9]+}', [$controller, 'destroy']);

        $app->addRoutingMiddleware();
        $errors = $app->addErrorMiddleware(false, false, false);
        $errors->setDefaultErrorHandler(self::errorHandler($app));

        return $app;
    }

    /** Converte qualquer exceção em uma resposta de erro JSON padronizada. */
    private static function errorHandler(App $app): callable
    {
        return function (ServerRequestInterface $request, Throwable $e) use ($app): ResponseInterface {
            $details = null;

            if ($e instanceof ValidationException) {
                $status = 400;
                $message = $e->getMessage();
                $details = $e->errors();
            } elseif ($e instanceof TaskNotFoundException) {
                $status = 404;
                $message = $e->getMessage();
            } elseif ($e instanceof HttpMethodNotAllowedException) {
                $status = 405;
                $message = 'Método não permitido para esta rota';
            } elseif ($e instanceof HttpException && $e->getCode() === 404) {
                $status = 404;
                $message = 'Rota não encontrada';
            } else {
                $status = 500;
                $message = 'Erro interno do servidor';
            }

            $body = ['error' => ['status' => $status, 'message' => $message]];
            if ($details) {
                $body['error']['details'] = $details;
            }

            $response = $app->getResponseFactory()->createResponse($status);
            $response->getBody()->write(json_encode($body, JSON_UNESCAPED_UNICODE));

            return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
        };
    }
}
