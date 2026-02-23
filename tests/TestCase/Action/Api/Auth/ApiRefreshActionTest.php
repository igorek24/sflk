<?php

declare(strict_types=1);

namespace Tests\TestCase\Action\Api\Auth;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;
use Tests\Traits\DatabaseTestTrait;

final class ApiRefreshActionTest extends TestCase
{
    use AppTestTrait;
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../../../../config/bootstrap.php';
        $this->setUpDatabase();
    }

    public function testRefreshSuccess(): void
    {
        $result = $this->createTestUser();
        $refreshToken = $this->getRefreshToken($result['user']->id);

        $request = $this->createJsonRequest('POST', '/api/v1/auth/refresh', [
            'refresh_token' => $refreshToken,
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertArrayHasKey('access_token', $body);
        $this->assertArrayHasKey('refresh_token', $body);
        $this->assertSame('Bearer', $body['token_type']);
        $this->assertArrayHasKey('user', $body);
        $this->assertSame($result['user']->id, $body['user']['id']);
    }

    public function testRefreshMissingToken(): void
    {
        $request = $this->createJsonRequest('POST', '/api/v1/auth/refresh', []);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertTrue($body['error']);
    }

    public function testRefreshInvalidToken(): void
    {
        $request = $this->createJsonRequest('POST', '/api/v1/auth/refresh', [
            'refresh_token' => 'invalid.token.string',
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }

    public function testRefreshWithAccessToken(): void
    {
        $result = $this->createTestUser();
        $accessToken = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('POST', '/api/v1/auth/refresh', [
            'refresh_token' => $accessToken,
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }
}
