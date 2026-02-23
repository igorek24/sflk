<?php

declare(strict_types=1);

namespace Tests\TestCase\Action\Api\Link;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;
use Tests\Traits\DatabaseTestTrait;

final class ApiLinkDeleteActionTest extends TestCase
{
    use AppTestTrait;
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../../../../config/bootstrap.php';
        $this->setUpDatabase();
    }

    public function testDeleteLinkSuccess(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);
        $link = $this->createTestLink($result['user']->id);

        $request = $this->createJsonRequest('DELETE', '/api/v1/links/' . $link->shortCode, [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(204, $response->getStatusCode());
    }

    public function testDeleteLinkNotFound(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('DELETE', '/api/v1/links/nonexistent', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(404, $response->getStatusCode());
    }

    public function testDeleteLinkForbidden(): void
    {
        $owner = $this->createTestUser();
        $other = $this->createTestUser();
        $link = $this->createTestLink($owner['user']->id);

        $token = $this->getAuthToken($other['user']->id, $other['user']->role);

        $request = $this->createJsonRequest('DELETE', '/api/v1/links/' . $link->shortCode, [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(403, $response->getStatusCode());
    }

    public function testDeleteLinkUnauthenticated(): void
    {
        $request = $this->createJsonRequest('DELETE', '/api/v1/links/somecode');

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }
}
