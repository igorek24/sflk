<?php

declare(strict_types=1);

namespace Tests\TestCase\Action;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;

final class HomeActionTest extends TestCase
{
    use AppTestTrait;

    public function testHomePageRendersSuccessfully(): void
    {
        $request = $this->createRequest('GET', '/');
        $response = $this->handleRequest($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string) $response->getBody();
        $this->assertStringContainsString('Shorten', $body);
    }

    public function testLoginPageRendersSuccessfully(): void
    {
        $request = $this->createRequest('GET', '/login');
        $response = $this->handleRequest($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string) $response->getBody();
        $this->assertStringContainsString('Login', $body);
    }

    public function testRegisterPageRendersSuccessfully(): void
    {
        $request = $this->createRequest('GET', '/register');
        $response = $this->handleRequest($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string) $response->getBody();
        $this->assertStringContainsString('Register', $body);
    }
}
