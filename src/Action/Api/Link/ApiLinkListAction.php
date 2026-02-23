<?php

/**
 * API link list action.
 *
 * Returns a paginated list of shortened URLs belonging to the authenticated user.
 */

declare(strict_types=1);

namespace App\Action\Api\Link;

use App\Domain\Url\Data\UrlData;
use App\Domain\Url\Repository\UrlRepository;
use App\Responder\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiLinkListAction
{
    /**
     * @param JsonResponder $responder     The JSON API responder.
     * @param UrlRepository $urlRepository The URL persistence layer.
     */
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly UrlRepository $urlRepository,
    ) {
    }

    /**
     * List the authenticated user's shortened URLs with pagination and filtering.
     *
     * Supports query parameters: page, per_page (max 100), search, status,
     * sort, and direction.
     *
     * @param Request           $request  The incoming HTTP request.
     * @param ResponseInterface $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return ResponseInterface Paginated JSON response with link data.
     */
    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $userId = (int) $request->getAttribute('uid');
        $params = $request->getQueryParams();

        $page = max(1, (int) ($params['page'] ?? 1));
        $perPage = min(100, max(1, (int) ($params['per_page'] ?? 20)));
        $search = isset($params['search']) && $params['search'] !== '' ? (string) $params['search'] : null;
        $status = isset($params['status']) && $params['status'] !== '' ? (string) $params['status'] : null;
        $sort = isset($params['sort']) && $params['sort'] !== '' ? (string) $params['sort'] : 'created_at';
        $direction = isset($params['direction']) && $params['direction'] !== '' ? (string) $params['direction'] : 'DESC';

        $offset = ($page - 1) * $perPage;

        $links = $this->urlRepository->findByUserId(
            userId: $userId,
            limit: $perPage,
            offset: $offset,
            search: $search,
            status: $status,
            sort: $sort,
            direction: $direction,
        );

        $total = $this->urlRepository->countByUserId(
            userId: $userId,
            search: $search,
            status: $status,
        );

        $items = array_map($this->linkToArray(...), $links);

        return $this->responder->paginated($response, $items, $total, $page, $perPage);
    }

    /**
     * Convert a UrlData object to an array, excluding the password hash.
     *
     * @param UrlData $link The URL data transfer object.
     *
     * @return array<string, mixed> The link data as an associative array.
     */
    private function linkToArray(UrlData $link): array
    {
        return [
            'id' => $link->id,
            'user_id' => $link->userId,
            'original_url' => $link->originalUrl,
            'short_code' => $link->shortCode,
            'custom_alias' => $link->customAlias,
            'title' => $link->title,
            'expires_at' => $link->expiresAt,
            'is_active' => $link->isActive,
            'max_clicks' => $link->maxClicks,
            'click_count' => $link->clickCount,
            'created_at' => $link->createdAt,
            'updated_at' => $link->updatedAt,
        ];
    }
}
