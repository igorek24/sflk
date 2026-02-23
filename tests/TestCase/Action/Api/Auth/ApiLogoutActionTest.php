<?php

declare(strict_types=1);

namespace Tests\TestCase\Action\Api\Auth;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;
use Tests\Traits\DatabaseTestTrait;

final class ApiLogoutActionTest extends TestCase
{
    use AppTestTrait;
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../../../../config/bootstrap.php';
        $this->setUpDatabase();
    }

    public function testLogoutSuccess(): void
    {
        $request = $this->createJsonRequest('POST', '/api/v1/auth/logout');

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('Logged out successfully', $body['message']);
    }

    public function testLogoutUnauthenticated(): void
    {
        // Logout endpoint is public (no JwtAuthMiddleware), so it always returns 200
        $request = $this->createJsonRequest('POST', '/api/v1/auth/logout');

        $response = $this->handleRequest($request);

        $this->assertSame(200, $response->getStatusCode());
    }
}
