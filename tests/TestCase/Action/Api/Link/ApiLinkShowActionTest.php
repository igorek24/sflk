<?php

declare(strict_types=1);

namespace Tests\TestCase\Action\Api\Link;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;
use Tests\Traits\DatabaseTestTrait;

final class ApiLinkShowActionTest extends TestCase
{
    use AppTestTrait;
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../../../../config/bootstrap.php';
        $this->setUpDatabase();
    }

    public function testShowLinkSuccess(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);
        $link = $this->createTestLink($result['user']->id, [
            'title' => 'My Link',
            'original_url' => 'https://example.com/show',
        ]);

        $request = $this->createJsonRequest('GET', '/api/v1/links/' . $link->shortCode, [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($link->id, $body['id']);
        $this->assertSame('https://example.com/show', $body['original_url']);
        $this->assertSame('My Link', $body['title']);
        $this->assertSame($link->shortCode, $body['short_code']);
    }

    public function testShowLinkNotFound(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('GET', '/api/v1/links/nonexistent', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(404, $response->getStatusCode());
    }

    public function testShowLinkForbidden(): void
    {
        $owner = $this->createTestUser();
        $other = $this->createTestUser();
        $link = $this->createTestLink($owner['user']->id);

        $token = $this->getAuthToken($other['user']->id, $other['user']->role);

        $request = $this->createJsonRequest('GET', '/api/v1/links/' . $link->shortCode, [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(403, $response->getStatusCode());
    }

    public function testShowLinkUnauthenticated(): void
    {
        $request = $this->createJsonRequest('GET', '/api/v1/links/somecode');

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }
}
