<?php

declare(strict_types=1);

namespace Tests\TestCase\Action\Api\User;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;
use Tests\Traits\DatabaseTestTrait;

final class ApiProfileActionTest extends TestCase
{
    use AppTestTrait;
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../../../../config/bootstrap.php';
        $this->setUpDatabase();
    }

    public function testGetProfileSuccess(): void
    {
        $result = $this->createTestUser([
            'username' => 'profileuser',
            'email' => 'profile@example.com',
        ]);
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('GET', '/api/v1/user/profile', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($result['user']->id, $body['id']);
        $this->assertSame('profileuser', $body['username']);
        $this->assertSame('profile@example.com', $body['email']);
        $this->assertSame('user', $body['role']);
        $this->assertTrue($body['is_active']);
        $this->assertArrayHasKey('created_at', $body);
        $this->assertArrayHasKey('updated_at', $body);
        $this->assertArrayNotHasKey('password_hash', $body);
    }

    public function testGetProfileUnauthenticated(): void
    {
        $request = $this->createJsonRequest('GET', '/api/v1/user/profile');

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }
}
