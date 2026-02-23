<?php

/**
 * Admin API key list endpoint.
 *
 * Returns a paginated JSON list of all API keys across all users.
 * Requires JWT authentication and admin role.
 */

declare(strict_types=1);

namespace App\Action\Api\Admin;

use App\Domain\ApiKey\Repository\ApiKeyRepository;
use App\Responder\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminApiKeyListAction
{
    private const int PER_PAGE = 20;

    /**
     * @param JsonResponder    $responder        The JSON API responder.
     * @param ApiKeyRepository $apiKeyRepository The API key persistence layer.
     */
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly ApiKeyRepository $apiKeyRepository,
    ) {}

    /**
     * List all API keys with owner information.
     *
     * Supports query parameters:
     * - page:     The current page number (default: 1).
     * - per_page: Items per page (default: 20, max: 100).
     * - search:   Search term matched against key name or owner username.
     * - user_id:  Filter by specific user ID.
     *
     * @param Request           $request  The incoming HTTP request.
     * @param ResponseInterface $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return ResponseInterface JSON response with paginated API key list.
     */
    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $queryParams = $request->getQueryParams();

        $page = max(1, (int) ($queryParams['page'] ?? 1));
        $perPage = min(100, max(1, (int) ($queryParams['per_page'] ?? self::PER_PAGE)));
        $search = $queryParams['search'] ?? null;
        $userId = isset($queryParams['user_id']) ? (int) $queryParams['user_id'] : null;

        $offset = ($page - 1) * $perPage;

        $keys = $this->apiKeyRepository->findAll(
            limit: $perPage,
            offset: $offset,
            search: $search,
            userId: $userId,
        );

        $total = $this->apiKeyRepository->countAll(
            search: $search,
            userId: $userId,
        );

        $items = array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'name' => $row['name'],
                'key_prefix' => $row['key_prefix'],
                'owner' => [
                    'id' => (int) $row['user_id'],
                    'username' => $row['owner_username'],
                ],
                'is_active' => (bool) $row['is_active'],
                'last_used_at' => $row['last_used_at'],
                'expires_at' => $row['expires_at'],
                'requests_today' => (int) ($row['requests_today'] ?? 0),
                'created_at' => $row['created_at'],
            ];
        }, $keys);

        return $this->responder->paginated($response, $items, $total, $page, $perPage);
    }
}
