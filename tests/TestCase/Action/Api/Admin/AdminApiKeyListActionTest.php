<?php

declare(strict_types=1);

namespace Tests\TestCase\Action\Api\Admin;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;
use Tests\Traits\DatabaseTestTrait;

final class AdminApiKeyListActionTest extends TestCase
{
    use AppTestTrait;
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../../../../config/bootstrap.php';
        $this->setUpDatabase();
    }

    public function testAdminListApiKeysSuccess(): void
    {
        $admin = $this->createAdminUser();
        $user = $this->createTestUser();
        $token = $this->getAuthToken($admin['user']->id, 'admin');

        $this->createTestApiKey($admin['user']->id, ['name' => 'Admin Key']);
        $this->createTestApiKey($user['user']->id, ['name' => 'User Key']);

        $request = $this->createJsonRequest('GET', '/api/v1/admin/api-keys', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('pagination', $body);
        $this->assertCount(2, $body['data']);
        $this->assertArrayHasKey('owner', $body['data'][0]);
        $this->assertArrayHasKey('username', $body['data'][0]['owner']);
    }

    public function testAdminListApiKeysSearch(): void
    {
        $admin = $this->createAdminUser();
        $token = $this->getAuthToken($admin['user']->id, 'admin');

        $this->createTestApiKey($admin['user']->id, ['name' => 'Production Key']);
        $this->createTestApiKey($admin['user']->id, ['name' => 'Staging Key']);

        $request = $this->createJsonRequest('GET', '/api/v1/admin/api-keys?search=Production', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertGreaterThanOrEqual(1, count($body['data']));
    }

    public function testAdminListApiKeysForbiddenForUser(): void
    {
        $user = $this->createTestUser();
        $token = $this->getAuthToken($user['user']->id, 'user');

        $request = $this->createJsonRequest('GET', '/api/v1/admin/api-keys', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(403, $response->getStatusCode());
    }

    public function testAdminListApiKeysUnauthenticated(): void
    {
        $request = $this->createJsonRequest('GET', '/api/v1/admin/api-keys');

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }
}
