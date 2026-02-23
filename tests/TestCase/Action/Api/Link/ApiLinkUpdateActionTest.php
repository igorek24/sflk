<?php

declare(strict_types=1);

namespace Tests\TestCase\Action\Api\Link;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;
use Tests\Traits\DatabaseTestTrait;

final class ApiLinkUpdateActionTest extends TestCase
{
    use AppTestTrait;
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../../../../config/bootstrap.php';
        $this->setUpDatabase();
    }

    public function testUpdateLinkTitle(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);
        $link = $this->createTestLink($result['user']->id, ['title' => 'Old Title']);

        $request = $this->createJsonRequest('PUT', '/api/v1/links/' . $link->shortCode, [
            'title' => 'New Title',
        ], ['Authorization' => 'Bearer ' . $token]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('New Title', $body['title']);
    }

    public function testUpdateLinkNotFound(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('PUT', '/api/v1/links/nonexistent', [
            'title' => 'Updated',
        ], ['Authorization' => 'Bearer ' . $token]);

        $response = $this->handleRequest($request);

        $this->assertSame(404, $response->getStatusCode());
    }

    public function testUpdateLinkForbidden(): void
    {
        $owner = $this->createTestUser();
        $other = $this->createTestUser();
        $link = $this->createTestLink($owner['user']->id);

        $token = $this->getAuthToken($other['user']->id, $other['user']->role);

        $request = $this->createJsonRequest('PUT', '/api/v1/links/' . $link->shortCode, [
            'title' => 'Hacked',
        ], ['Authorization' => 'Bearer ' . $token]);

        $response = $this->handleRequest($request);

        $this->assertSame(403, $response->getStatusCode());
    }

    public function testUpdateLinkUnauthenticated(): void
    {
        $request = $this->createJsonRequest('PUT', '/api/v1/links/somecode', [
            'title' => 'Updated',
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }
}
