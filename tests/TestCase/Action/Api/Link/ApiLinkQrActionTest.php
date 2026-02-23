<?php

declare(strict_types=1);

namespace Tests\TestCase\Action\Api\Link;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;
use Tests\Traits\DatabaseTestTrait;

final class ApiLinkQrActionTest extends TestCase
{
    use AppTestTrait;
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../../../../config/bootstrap.php';
        $this->setUpDatabase();
    }

    public function testQrCodeJsonResponse(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);
        $link = $this->createTestLink($result['user']->id);

        $request = $this->createJsonRequest('GET', '/api/v1/links/' . $link->shortCode . '/qr', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertArrayHasKey('qr_code', $body);
        $this->assertArrayHasKey('format', $body);
        $this->assertArrayHasKey('size', $body);
        $this->assertStringStartsWith('data:', $body['qr_code']);
    }

    public function testQrCodeImageResponse(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);
        $link = $this->createTestLink($result['user']->id);

        $request = $this->createRequest('GET', '/api/v1/links/' . $link->shortCode . '/qr', [], [
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'image/png',
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('image/png', $response->getHeaderLine('Content-Type'));
    }

    public function testQrCodeNotFound(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('GET', '/api/v1/links/nonexistent/qr', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(404, $response->getStatusCode());
    }

    public function testQrCodeUnauthenticated(): void
    {
        $request = $this->createJsonRequest('GET', '/api/v1/links/somecode/qr');

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }
}
