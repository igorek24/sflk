<?php

declare(strict_types=1);

namespace Tests\TestCase\Action\Api\Auth;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;
use Tests\Traits\DatabaseTestTrait;

final class ApiKeyAuthTest extends TestCase
{
    use AppTestTrait;
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../../../../config/bootstrap.php';
        $this->setUpDatabase();
    }

    public function testAuthenticateWithApiKey(): void
    {
        $result = $this->createTestUser();
        $apiKey = $this->createTestApiKey($result['user']->id);

        $request = $this->createJsonRequest('GET', '/api/v1/links', [], [
            'X-API-Key' => $apiKey['raw_key'],
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(200, $response->getStatusCode());
    }

    public function testExpiredApiKeyRejected(): void
    {
        $result = $this->createTestUser();
        $apiKey = $this->createTestApiKey($result['user']->id, [
            'expires_at' => '2020-01-01 00:00:00',
        ]);

        $request = $this->createJsonRequest('GET', '/api/v1/links', [], [
            'X-API-Key' => $apiKey['raw_key'],
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }

    public function testRevokedApiKeyRejected(): void
    {
        $result = $this->createTestUser();
        $apiKey = $this->createTestApiKey($result['user']->id, [
            'is_active' => 0,
        ]);

        $request = $this->createJsonRequest('GET', '/api/v1/links', [], [
            'X-API-Key' => $apiKey['raw_key'],
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }

    public function testInvalidApiKeyRejected(): void
    {
        $request = $this->createJsonRequest('GET', '/api/v1/links', [], [
            'X-API-Key' => 'completely-invalid-key-value',
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }
}
