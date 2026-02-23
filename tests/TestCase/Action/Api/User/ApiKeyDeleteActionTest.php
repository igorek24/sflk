<?php

declare(strict_types=1);

namespace Tests\TestCase\Action\Api\User;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;
use Tests\Traits\DatabaseTestTrait;

final class ApiKeyDeleteActionTest extends TestCase
{
    use AppTestTrait;
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../../../../config/bootstrap.php';
        $this->setUpDatabase();
    }

    public function testRevokeApiKeySuccess(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);
        $apiKey = $this->createTestApiKey($result['user']->id);

        $request = $this->createJsonRequest('DELETE', '/api/v1/user/api-keys/' . $apiKey['data']->id, [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(204, $response->getStatusCode());
    }

    public function testRevokeApiKeyNotFound(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('DELETE', '/api/v1/user/api-keys/99999', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(404, $response->getStatusCode());
    }

    public function testRevokeApiKeyForbidden(): void
    {
        $owner = $this->createTestUser();
        $other = $this->createTestUser();
        $apiKey = $this->createTestApiKey($owner['user']->id);

        $token = $this->getAuthToken($other['user']->id, $other['user']->role);

        $request = $this->createJsonRequest('DELETE', '/api/v1/user/api-keys/' . $apiKey['data']->id, [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(403, $response->getStatusCode());
    }

    public function testRevokeApiKeyUnauthenticated(): void
    {
        $request = $this->createJsonRequest('DELETE', '/api/v1/user/api-keys/1');

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }
}
