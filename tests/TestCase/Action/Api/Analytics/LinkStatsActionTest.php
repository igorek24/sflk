<?php

declare(strict_types=1);

namespace Tests\TestCase\Action\Api\Analytics;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;
use Tests\Traits\DatabaseTestTrait;

final class LinkStatsActionTest extends TestCase
{
    use AppTestTrait;
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../../../../config/bootstrap.php';
        $this->setUpDatabase();
    }

    public function testGetStatsSuccess(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);
        $link = $this->createTestLink($result['user']->id);

        $request = $this->createJsonRequest('GET', '/api/v1/links/' . $link->shortCode . '/stats', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertArrayHasKey('totalClicks', $body);
        $this->assertArrayHasKey('uniqueClicks', $body);
        $this->assertArrayHasKey('clicksByDate', $body);
        $this->assertArrayHasKey('topReferrers', $body);
        $this->assertArrayHasKey('countryBreakdown', $body);
        $this->assertArrayHasKey('deviceBreakdown', $body);
        $this->assertArrayHasKey('browserBreakdown', $body);
        $this->assertArrayHasKey('osBreakdown', $body);
        $this->assertArrayHasKey('recentClicks', $body);
    }

    public function testGetStatsNotFound(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('GET', '/api/v1/links/nonexistent/stats', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(404, $response->getStatusCode());
    }

    public function testGetStatsForbidden(): void
    {
        $owner = $this->createTestUser();
        $other = $this->createTestUser();
        $link = $this->createTestLink($owner['user']->id);

        $token = $this->getAuthToken($other['user']->id, $other['user']->role);

        $request = $this->createJsonRequest('GET', '/api/v1/links/' . $link->shortCode . '/stats', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);

        $this->assertSame(403, $response->getStatusCode());
    }

    public function testGetStatsUnauthenticated(): void
    {
        $request = $this->createJsonRequest('GET', '/api/v1/links/somecode/stats');

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }
}
