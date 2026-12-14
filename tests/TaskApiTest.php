<?php

declare(strict_types=1);

namespace Tests;

use App\Bootstrap;
use App\Database;
use PDO;
use PHPUnit\Framework\TestCase;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;

final class TaskApiTest extends TestCase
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

    /** @return array{0: int, 1: mixed} [status, body decodificado] */
    private function call(string $method, string $uri, ?string $rawBody = null): array
    {
        $request = (new ServerRequestFactory())->createServerRequest($method, $uri);
        if ($rawBody !== null) {
            $request = $request->withHeader('Content-Type', 'application/json');
            $request->getBody()->write($rawBody);
            $request->getBody()->rewind();
        }

        $response = $this->app->handle($request);

        return [$response->getStatusCode(), json_decode((string) $response->getBody(), true)];
    }

    private function create(array $payload = []): array
    {
        return $this->call('POST', '/tasks', json_encode($payload + ['title' => 'Estudar Slim']));
    }

    public function testCreateReturns201WithDefaults(): void
    {
        [$status, $body] = $this->create();

        $this->assertSame(201, $status);
        $this->assertSame(1, $body['id']);
        $this->assertSame('pending', $body['status']);
        $this->assertSame('medium', $body['priority']);
    }

    public function testCreateWithoutTitleReturns400(): void
    {
        [$status, $body] = $this->call('POST', '/tasks', json_encode(['priority' => 'high']));

        $this->assertSame(400, $status);
        $this->assertSame(400, $body['error']['status']);
        $this->assertSame('title', $body['error']['details'][0]['field']);
    }

    public function testCreateWithInvalidPriorityReturns400(): void
    {
        [$status] = $this->create(['priority' => 'urgent']);
        $this->assertSame(400, $status);
    }

    public function testCreateWithInvalidDateReturns400(): void
    {
        [$status] = $this->create(['due_date' => '31/12/2026']);
        $this->assertSame(400, $status);
    }

    public function testCreateWithUnknownFieldReturns400(): void
    {
        [$status] = $this->create(['foo' => 'bar']);
        $this->assertSame(400, $status);
    }

    public function testMalformedJsonReturns400(): void
    {
        [$status] = $this->call('POST', '/tasks', '{title:');
        $this->assertSame(400, $status);
    }

    public function testShowAndNotFound(): void
    {
        $this->create();

        [$status, $body] = $this->call('GET', '/tasks/1');
        $this->assertSame(200, $status);
        $this->assertSame('Estudar Slim', $body['title']);

        [$status, $body] = $this->call('GET', '/tasks/999');
        $this->assertSame(404, $status);
        $this->assertSame(404, $body['error']['status']);
    }

    public function testListFilters(): void
    {
        $this->create(['title' => 'A', 'status' => 'pending', 'priority' => 'high']);
        $this->create(['title' => 'B', 'status' => 'done', 'priority' => 'high']);
        $this->create(['title' => 'C', 'status' => 'pending', 'priority' => 'low']);

        [, $all] = $this->call('GET', '/tasks');
        $this->assertCount(3, $all);

        [, $pending] = $this->call('GET', '/tasks?status=pending');
        $this->assertCount(2, $pending);

        [, $high] = $this->call('GET', '/tasks?priority=high');
        $this->assertCount(2, $high);

        [, $both] = $this->call('GET', '/tasks?status=pending&priority=high');
        $this->assertCount(1, $both);
        $this->assertSame('A', $both[0]['title']);
    }

    public function testInvalidFilterReturns400(): void
    {
        [$status] = $this->call('GET', '/tasks?status=banana');
        $this->assertSame(400, $status);
    }

    public function testPatchUpdatesOnlySentFields(): void
    {
        $this->create(['priority' => 'low']);

        [$status, $body] = $this->call('PATCH', '/tasks/1', json_encode(['status' => 'done']));

        $this->assertSame(200, $status);
        $this->assertSame('done', $body['status']);
        $this->assertSame('low', $body['priority']);
    }

    public function testPatchWithEmptyBodyReturns400(): void
    {
        $this->create();
        [$status] = $this->call('PATCH', '/tasks/1', '{}');
        $this->assertSame(400, $status);
    }

    public function testPatchNotFoundReturns404(): void
    {
        [$status] = $this->call('PATCH', '/tasks/42', json_encode(['status' => 'done']));
        $this->assertSame(404, $status);
    }

    public function testDelete(): void
    {
        $this->create();

        [$status] = $this->call('DELETE', '/tasks/1');
        $this->assertSame(200, $status);

        [$status] = $this->call('GET', '/tasks/1');
        $this->assertSame(404, $status);

        [$status] = $this->call('DELETE', '/tasks/1');
        $this->assertSame(404, $status);
    }

    public function testUnknownRouteReturnsJson404(): void
    {
        [$status, $body] = $this->call('GET', '/nada');
        $this->assertSame(404, $status);
        $this->assertSame('Rota não encontrada', $body['error']['message']);
    }

    public function testMethodNotAllowedReturnsJson405(): void
    {
        [$status, $body] = $this->call('PUT', '/tasks/1');
        $this->assertSame(405, $status);
        $this->assertSame(405, $body['error']['status']);
    }

    public function testListPagination(): void
    {
        $this->create(['title' => 'A']);
        $this->create(['title' => 'B']);
        $this->create(['title' => 'C']);

        [$status, $body] = $this->call('GET', '/tasks?limit=1&offset=1');

        $this->assertSame(200, $status);
        $this->assertCount(1, $body);
        $this->assertSame('B', $body[0]['title']);
    }

    public function testPatchCanClearNullableFields(): void
    {
        $this->create(['description' => 'algo', 'due_date' => '2026-12-31']);

        [$status, $body] = $this->call(
            'PATCH',
            '/tasks/1',
            json_encode(['description' => null, 'due_date' => null])
        );

        $this->assertSame(200, $status);
        $this->assertNull($body['description']);
        $this->assertNull($body['due_date']);
    }
}
