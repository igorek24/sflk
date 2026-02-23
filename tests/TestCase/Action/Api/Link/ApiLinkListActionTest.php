<?php

declare(strict_types=1);

namespace Tests\TestCase\Action\Api\Link;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;
use Tests\Traits\DatabaseTestTrait;

final class ApiLinkListActionTest extends TestCase
{
    use AppTestTrait;
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../../../../config/bootstrap.php';
        $this->setUpDatabase();
    }

    public function testListLinksSuccess(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $this->createTestLink($result['user']->id, ['title' => 'Link 1']);
        $this->createTestLink($result['user']->id, ['title' => 'Link 2']);

        $request = $this->createJsonRequest('GET', '/api/v1/links', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('pagination', $body);
        $this->assertCount(2, $body['data']);
        $this->assertSame(2, $body['pagination']['total']);
    }

    public function testListLinksEmpty(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $request = $this->createJsonRequest('GET', '/api/v1/links', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertEmpty($body['data']);
        $this->assertSame(0, $body['pagination']['total']);
    }

    public function testListLinksPagination(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        for ($i = 0; $i < 5; $i++) {
            $this->createTestLink($result['user']->id);
        }

        $request = $this->createJsonRequest('GET', '/api/v1/links?page=1&per_page=2', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertCount(2, $body['data']);
        $this->assertSame(5, $body['pagination']['total']);
        $this->assertSame(1, $body['pagination']['page']);
        $this->assertSame(2, $body['pagination']['per_page']);
        $this->assertSame(3, $body['pagination']['total_pages']);
    }

    public function testListLinksSearch(): void
    {
        $result = $this->createTestUser();
        $token = $this->getAuthToken($result['user']->id, $result['user']->role);

        $this->createTestLink($result['user']->id, [
            'title' => 'Special Searchable Link',
            'original_url' => 'https://searchable.example.com',
        ]);
        $this->createTestLink($result['user']->id, [
            'title' => 'Other Link',
            'original_url' => 'https://other.example.com',
        ]);

        $request = $this->createJsonRequest('GET', '/api/v1/links?search=searchable', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response = $this->handleRequest($request);
        $body = $this->getJsonBody($response);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertGreaterThanOrEqual(1, count($body['data']));
    }

    public function testListLinksUnauthenticated(): void
    {
        $request = $this->createJsonRequest('GET', '/api/v1/links');

        $response = $this->handleRequest($request);

        $this->assertSame(401, $response->getStatusCode());
    }
}
