<?php

declare(strict_types=1);

namespace Tests\TestCase\Action\Api\User;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;
use Tests\Traits\DatabaseTestTrait;

final class ApiKeyCreateActionTest extends TestCase
{
    use AppTestTrait;
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../../../../config/bootstrap.php';
        $this->setUpDatabase();
    }

    public function testCreateApiKeySuccess(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('POST', '/api/v1/user/api-keys', [
            'name' => 'My API Key',
        ], ['Authorization' => 'Bearer ' . $token]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame('My API Key', $body['name']);
        $this->assertArrayHasKey('key', $body);
        $this->assertArrayHasKey('key_prefix', $body);
        $this->assertArrayHasKey('id', $body);
        $this->assertTrue($body['is_active']);
        $this->assertNotEmpty($body['key']);
    }

    public function testCreateApiKeyWithExpiry(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $expiresAt = (new \DateTimeImmutable('+90 days'))->format('Y-m-d H:i:s');

        $request = $this->createJsonRequest('POST', '/api/v1/user/api-keys', [
            'name' => 'Expiring Key',
            'expires_at' => $expiresAt,
        ], ['Authorization' => 'Bearer ' . $token]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame('Expiring Key', $body['name']);
        $this->assertNotNull($body['expires_at']);
    }

    public function testCreateApiKeyMissingName(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('POST', '/api/v1/user/api-keys', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(422, $response->getStatusCode());
    }

    public function testCreateApiKeyUnauthenticated(): void
    {
        $request = $this->createJsonRequest('POST', '/api/v1/user/api-keys', [
            'name' => 'Unauthorized Key',
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }
}
