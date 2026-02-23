<?php

/**
 * JSON API responder.
 *
 * Builds standardized JSON responses for the REST API.
 */

declare(strict_types=1);

namespace App\Responder;

use Psr\Http\Message\ResponseInterface;
use Slim\Psr7\Response;

final class JsonResponder
{
    /**
     * Build a success JSON response.
     *
     * @param ResponseInterface $response PSR-7 response
     * @param mixed $data Response payload
     * @param int $status HTTP status code
     * @return ResponseInterface
     */
    public function json(ResponseInterface $response, mixed $data, int $status = 200): ResponseInterface
    {
        $response->getBody()->write(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json');
    }

    /**
     * Build a paginated JSON response.
     *
     * @param ResponseInterface $response PSR-7 response
     * @param array $items The items for the current page
     * @param int $total Total number of items
     * @param int $page Current page number
     * @param int $perPage Items per page
     * @return ResponseInterface
     */
    public function paginated(ResponseInterface $response, array $items, int $total, int $page, int $perPage): ResponseInterface
    {
        return $this->json($response, [
            'data' => $items,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => (int) ceil($total / max($perPage, 1)),
            ],
        ]);
    }

    /**
     * Build an RFC 7807 error response.
     *
     * @param ResponseInterface $response PSR-7 response
     * @param int $status HTTP status code
     * @param string $title Error title
     * @param string $detail Error detail message
     * @param string|null $type Error type URI
     * @param array $extra Additional fields
     * @return ResponseInterface
     */
    public function error(
        ResponseInterface $response,
        int $status,
        string $title,
        string $detail,
        ?string $type = null,
        array $extra = [],
    ): ResponseInterface {
        $body = array_merge([
            'error' => true,
            'type' => $type ?? 'https://shortener.app/errors/' . strtolower(str_replace(' ', '-', $title)),
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
        ], $extra);

        $response->getBody()->write(json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/problem+json');
    }

    /**
     * Build a 201 Created response.
     *
     * @param ResponseInterface $response PSR-7 response
     * @param mixed $data Created resource data
     * @return ResponseInterface
     */
    public function created(ResponseInterface $response, mixed $data): ResponseInterface
    {
        return $this->json($response, $data, 201);
    }

    /**
     * Build a 204 No Content response.
     *
     * @param ResponseInterface $response PSR-7 response
     * @return ResponseInterface
     */
    public function noContent(ResponseInterface $response): ResponseInterface
    {
        return $response->withStatus(204);
    }
}
