<?php

declare(strict_types=1);

namespace Tests\TestCase\Action\Api\User;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;
use Tests\Traits\DatabaseTestTrait;

final class ApiProfileUpdateActionTest extends TestCase
{
    use AppTestTrait;
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../../../../config/bootstrap.php';
        $this->setUpDatabase();
    }

    public function testUpdateUsername(): void
    {
        $result = $this->createTestUser(['username' => 'oldname']);
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('PUT', '/api/v1/user/profile', [
            'username' => 'newname',
        ], ['Authorization' => 'Bearer ' . $token]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('newname', $body['username']);
    }

    public function testUpdateEmail(): void
    {
        $result = $this->createTestUser(['email' => 'old@example.com']);
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('PUT', '/api/v1/user/profile', [
            'email' => 'new@example.com',
        ], ['Authorization' => 'Bearer ' . $token]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('new@example.com', $body['email']);
    }

    public function testUpdatePasswordSuccess(): void
    {
        $result = $this->createTestUser(['password' => 'OldPassword123!']);
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('PUT', '/api/v1/user/profile', [
            'current_password' => 'OldPassword123!',
            'new_password' => 'NewPassword456!',
            'new_password_confirmation' => 'NewPassword456!',
        ], ['Authorization' => 'Bearer ' . $token]);

        $response = $this->handleRequest($request);

        $this->assertSame(200, $response->getStatusCode());
    }

    public function testUpdatePasswordWrongCurrent(): void
    {
        $result = $this->createTestUser(['password' => 'CorrectPassword123!']);
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('PUT', '/api/v1/user/profile', [
            'current_password' => 'WrongPassword456!',
            'new_password' => 'NewPassword789!',
            'new_password_confirmation' => 'NewPassword789!',
        ], ['Authorization' => 'Bearer ' . $token]);

        $response = $this->handleRequest($request);

        $this->assertSame(422, $response->getStatusCode());
    }

    public function testUpdateProfileUnauthenticated(): void
    {
        $request = $this->createJsonRequest('PUT', '/api/v1/user/profile', [
            'username' => 'hacker',
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }
}
