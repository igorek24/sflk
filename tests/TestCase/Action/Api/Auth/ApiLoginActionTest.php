<?php

declare(strict_types=1);

namespace Tests\TestCase\Action\Api\Auth;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;
use Tests\Traits\DatabaseTestTrait;

final class ApiLoginActionTest extends TestCase
{
    use AppTestTrait;
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../../../../config/bootstrap.php';
        $this->setUpDatabase();
    }

    public function testLoginWithEmailSuccess(): void
    {
        $result = $this->createTestUser([
            'email' => 'login@example.com',
            'password' => 'MyPassword123!',
        ]);

        $request = $this->createJsonRequest('POST', '/api/v1/auth/login', [
            'login' => 'login@example.com',
            'password' => 'MyPassword123!',
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertArrayHasKey('access_token', $body);
        $this->assertArrayHasKey('refresh_token', $body);
        $this->assertSame('Bearer', $body['token_type']);
        $this->assertArrayHasKey('expires_in', $body);
        $this->assertArrayHasKey('user', $body);
        $this->assertSame($result['user']->id, $body['user']['id']);
        $this->assertSame('login@example.com', $body['user']['email']);
    }

    public function testLoginWithUsernameSuccess(): void
    {
        $this->createTestUser([
            'username' => 'loginuser',
            'password' => 'MyPassword123!',
        ]);

        $request = $this->createJsonRequest('POST', '/api/v1/auth/login', [
            'login' => 'loginuser',
            'password' => 'MyPassword123!',
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertArrayHasKey('access_token', $body);
        $this->assertSame('loginuser', $body['user']['username']);
    }

    public function testLoginWrongPassword(): void
    {
        $this->createTestUser([
            'email' => 'wrong@example.com',
            'password' => 'CorrectPassword123!',
        ]);

        $request = $this->createJsonRequest('POST', '/api/v1/auth/login', [
            'login' => 'wrong@example.com',
            'password' => 'WrongPassword456!',
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }

    public function testLoginNonexistentUser(): void
    {
        $request = $this->createJsonRequest('POST', '/api/v1/auth/login', [
            'login' => 'nobody@example.com',
            'password' => 'SomePassword123!',
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }

    public function testLoginMissingFields(): void
    {
        $request = $this->createJsonRequest('POST', '/api/v1/auth/login', []);

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }
}
