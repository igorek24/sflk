<?php

/**
 * Application test trait.
 *
 * Sets up the Slim application for integration testing.
 */

declare(strict_types=1);

namespace Tests\Traits;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;

trait AppTestTrait
{
    protected App $app;

    protected function setUp(): void
    {
        $this->app = require __DIR__ . '/../../config/bootstrap.php';
    }

    /**
     * Create a server request.
     *
     * @param string $method HTTP method
     * @param string $uri Request URI
     * @param array $data Request body data
     * @param array $headers Request headers
     * @return ServerRequestInterface
     */
    protected function createRequest(
        string $method,
        string $uri,
        array $data = [],
        array $headers = [],
    ): ServerRequestInterface {
        $request = (new ServerRequestFactory())->createServerRequest($method, $uri);

        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        if (!empty($data)) {
            $request = $request->withParsedBody($data);

            if (!$request->hasHeader('Content-Type')) {
                $request = $request->withHeader('Content-Type', 'application/json');
            }
        }

        return $request;
    }

    /**
     * Create a JSON request.
     *
     * @param string $method HTTP method
     * @param string $uri Request URI
     * @param array $data JSON body data
     * @param array $headers Additional headers
     * @return ServerRequestInterface
     */
    protected function createJsonRequest(
        string $method,
        string $uri,
        array $data = [],
        array $headers = [],
    ): ServerRequestInterface {
        $request = $this->createRequest($method, $uri, $data, array_merge([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ], $headers));

        if (!empty($data)) {
            $body = $request->getBody();
            $body->write(json_encode($data, JSON_THROW_ON_ERROR));
            $body->rewind();
            $request = $request->withBody($body);
        }

        return $request;
    }

    /**
     * Process a request through the application.
     *
     * @param ServerRequestInterface $request
     * @return ResponseInterface
     */
    protected function handleRequest(ServerRequestInterface $request): ResponseInterface
    {
        return $this->app->handle($request);
    }

    /**
     * Get the response body as JSON array.
     *
     * @param ResponseInterface $response
     * @return array
     */
    protected function getJsonBody(ResponseInterface $response): array
    {
        $body = (string) $response->getBody();
        return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    }
}
