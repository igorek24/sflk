<?php

declare(strict_types=1);

namespace Tests\TestCase\Action\Api\Link;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;
use Tests\Traits\DatabaseTestTrait;

final class ApiLinkCreateActionTest extends TestCase
{
    use AppTestTrait;
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../../../../config/bootstrap.php';
        $this->setUpDatabase();
    }

    public function testCreateLinkSuccess(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('POST', '/api/v1/links', [
            'original_url' => 'https://example.com/long-url',
        ], ['Authorization' => 'Bearer ' . $token]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame('https://example.com/long-url', $body['original_url']);
        $this->assertArrayHasKey('short_code', $body);
        $this->assertArrayHasKey('short_url', $body);
        $this->assertSame($result['user']->id, $body['user_id']);
        $this->assertTrue($body['is_active']);
    }

    public function testCreateLinkWithCustomAlias(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('POST', '/api/v1/links', [
            'original_url' => 'https://example.com/custom',
            'custom_alias' => 'my-custom-link',
        ], ['Authorization' => 'Bearer ' . $token]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame('my-custom-link', $body['custom_alias']);
        $this->assertStringContainsString('my-custom-link', $body['short_url']);
    }

    public function testCreateLinkWithAllOptions(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $expiresAt = (new \DateTimeImmutable('+30 days'))->format('Y-m-d H:i:s');

        $request = $this->createJsonRequest('POST', '/api/v1/links', [
            'original_url' => 'https://example.com/full-options',
            'title' => 'My Test Link',
            'expires_at' => $expiresAt,
            'password' => 'linkpass123',
            'max_clicks' => 100,
        ], ['Authorization' => 'Bearer ' . $token]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame('My Test Link', $body['title']);
        $this->assertSame(100, $body['max_clicks']);
        $this->assertNotNull($body['expires_at']);
    }

    public function testCreateLinkMissingUrl(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('POST', '/api/v1/links', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(422, $response->getStatusCode());
    }

    public function testCreateLinkInvalidUrl(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('POST', '/api/v1/links', [
            'original_url' => 'not-a-valid-url',
        ], ['Authorization' => 'Bearer ' . $token]);

        $response = $this->handleRequest($request);

        $this->assertSame(422, $response->getStatusCode());
    }

    public function testCreateLinkUnauthenticated(): void
    {
        $request = $this->createJsonRequest('POST', '/api/v1/links', [
            'original_url' => 'https://example.com',
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }
}
