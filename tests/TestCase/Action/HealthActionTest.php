<?php

declare(strict_types=1);

namespace Tests\TestCase\Action;

use PHPUnit\Framework\TestCase;
use Tests\Traits\AppTestTrait;

final class HealthActionTest extends TestCase
{
    use AppTestTrait;

    public function testHealthEndpoint(): void
    {
        $request = $this->createJsonRequest('GET', '/api/v1/health');
        $response = $this->handleRequest($request);

        $this->assertSame(200, $response->getStatusCode());

        $body = $this->getJsonBody($response);
        $this->assertSame('ok', $body['status']);
        $this->assertArrayHasKey('php_version', $body);
        $this->assertArrayHasKey('database', $body);
        $this->assertArrayHasKey('timestamp', $body);
    }
}
