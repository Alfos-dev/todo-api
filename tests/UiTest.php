<?php

declare(strict_types=1);

namespace Tests;

use App\Bootstrap;
use App\Database;
use PDO;
use PHPUnit\Framework\TestCase;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;

final class UiTest extends TestCase
{
    private App $app;

    protected function setUp(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        Database::migrate($pdo);

        $this->app = Bootstrap::create($pdo);
    }

    /** @return array{0: int, 1: string, 2: string} [status, content-type, body] */
    private function get(string $uri): array
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', $uri);
        $response = $this->app->handle($request);

        return [
            $response->getStatusCode(),
            $response->getHeaderLine('Content-Type'),
            (string) $response->getBody(),
        ];
    }

    public function testHomePageReturnsTheInterface(): void
    {
        [$status, $contentType, $body] = $this->get('/');

        $this->assertSame(200, $status);
        $this->assertStringStartsWith('text/html', $contentType);
        $this->assertStringContainsString('id="task-form"', $body);
        $this->assertStringContainsString('id="task-list"', $body);
        $this->assertStringContainsString('/assets/app.js', $body);
    }

    public function testHealthEndpointReturnsJson(): void
    {
        [$status, $contentType, $body] = $this->get('/health');

        $this->assertSame(200, $status);
        $this->assertStringStartsWith('application/json', $contentType);
        $this->assertSame(['status' => 'ok'], json_decode($body, true));
    }
}
