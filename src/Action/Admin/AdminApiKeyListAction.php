<?php

/**
 * Admin API key list action.
 *
 * Displays a paginated, searchable list of all API keys
 * across all users for administrative management.
 */

declare(strict_types=1);

namespace App\Action\Admin;

use App\Domain\ApiKey\Repository\ApiKeyRepository;
use App\Responder\HtmlResponder;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminApiKeyListAction
{
    private const int PER_PAGE = 20;

    /**
     * @param HtmlResponder    $responder        The HTML responder for rendering templates.
     * @param ApiKeyRepository $apiKeyRepository The API key persistence layer.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly ApiKeyRepository $apiKeyRepository,
    ) {}

    /**
     * Show the paginated list of all API keys.
     *
     * Supports query parameters:
     * - page:    The current page number (default: 1).
     * - search:  A search term matched against key name or owner username.
     * - user_id: Filter by specific user ID.
     *
     * @param Request               $request  The incoming HTTP request.
     * @param Response              $response The HTTP response.
     * @param array<string, string> $args     Route arguments.
     *
     * @return Response The rendered API key list response.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $queryParams = $request->getQueryParams();

        $page = max(1, (int) ($queryParams['page'] ?? 1));
        $search = $queryParams['search'] ?? null;
        $userId = isset($queryParams['user_id']) ? (int) $queryParams['user_id'] : null;

        $offset = ($page - 1) * self::PER_PAGE;

        $keys = $this->apiKeyRepository->findAll(
            limit: self::PER_PAGE,
            offset: $offset,
            search: $search,
            userId: $userId,
        );

        $totalKeys = $this->apiKeyRepository->countAll(
            search: $search,
            userId: $userId,
        );

        $totalPages = (int) ceil($totalKeys / self::PER_PAGE);

        return $this->responder->render($response, 'admin/api-keys.twig', [
            'keys' => $keys,
            'pagination' => [
                'currentPage' => $page,
                'per_page' => self::PER_PAGE,
                'total' => $totalKeys,
                'totalPages' => $totalPages,
            ],
            'filters' => [
                'search' => $search,
                'user_id' => $userId,
            ],
        ]);
    }
}
