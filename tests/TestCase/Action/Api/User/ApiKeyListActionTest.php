<?php

declare(strict_types=1);

namespace Tests\TestCase\Action\Api\User;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;
use Tests\Traits\DatabaseTestTrait;

final class ApiKeyListActionTest extends TestCase
{
    use AppTestTrait;
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../../../../config/bootstrap.php';
        $this->setUpDatabase();
    }

    public function testListApiKeysSuccess(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $this->createTestApiKey($result['user']->id, ['name' => 'Key One']);
        $this->createTestApiKey($result['user']->id, ['name' => 'Key Two']);

        $request = $this->createJsonRequest('GET', '/api/v1/user/api-keys', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertCount(2, $body);
        $this->assertArrayHasKey('id', $body[0]);
        $this->assertArrayHasKey('name', $body[0]);
        $this->assertArrayHasKey('key_prefix', $body[0]);
        $this->assertArrayHasKey('is_active', $body[0]);
    }

    public function testListApiKeysEmpty(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('GET', '/api/v1/user/api-keys', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertEmpty($body);
    }

    public function testListApiKeysUnauthenticated(): void
    {
        $request = $this->createJsonRequest('GET', '/api/v1/user/api-keys');

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }
}
