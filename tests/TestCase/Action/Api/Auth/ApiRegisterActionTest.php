<?php

declare(strict_types=1);

namespace Tests\TestCase\Action\Api\Auth;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;
use Tests\Traits\DatabaseTestTrait;

final class ApiRegisterActionTest extends TestCase
{
    use AppTestTrait;
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../../../../config/bootstrap.php';
        $this->setUpDatabase();
    }

    public function testRegisterSuccess(): void
    {
        $request = $this->createJsonRequest('POST', '/api/v1/auth/register', [
            'username' => 'newuser',
            'email' => 'newuser@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame('newuser', $body['username']);
        $this->assertSame('newuser@example.com', $body['email']);
        $this->assertSame('user', $body['role']);
        $this->assertTrue($body['is_active']);
        $this->assertArrayHasKey('id', $body);
        $this->assertArrayHasKey('created_at', $body);
        $this->assertArrayNotHasKey('password_hash', $body);
    }

    public function testRegisterMissingFields(): void
    {
        $request = $this->createJsonRequest('POST', '/api/v1/auth/register', []);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertTrue($body['error']);
        $this->assertArrayHasKey('errors', $body);
    }

    public function testRegisterDuplicateEmail(): void
    {
        $existing = $this->createTestUser(['email' => 'taken@example.com']);

        $request = $this->createJsonRequest('POST', '/api/v1/auth/register', [
            'username' => 'anotheruser',
            'email' => 'taken@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertArrayHasKey('errors', $body);
        $this->assertArrayHasKey('email', $body['errors']);
    }

    public function testRegisterDuplicateUsername(): void
    {
        $existing = $this->createTestUser(['username' => 'takenname']);

        $request = $this->createJsonRequest('POST', '/api/v1/auth/register', [
            'username' => 'takenname',
            'email' => 'unique@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertArrayHasKey('errors', $body);
        $this->assertArrayHasKey('username', $body['errors']);
    }

    public function testRegisterPasswordTooShort(): void
    {
        $request = $this->createJsonRequest('POST', '/api/v1/auth/register', [
            'username' => 'shortpw',
            'email' => 'shortpw@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertArrayHasKey('errors', $body);
        $this->assertArrayHasKey('password', $body['errors']);
    }

    public function testRegisterPasswordMismatch(): void
    {
        $request = $this->createJsonRequest('POST', '/api/v1/auth/register', [
            'username' => 'mismatch',
            'email' => 'mismatch@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'DifferentPass456!',
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertArrayHasKey('errors', $body);
        $this->assertArrayHasKey('password_confirmation', $body['errors']);
    }
}
