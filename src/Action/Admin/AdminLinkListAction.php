<?php

/**
 * Admin link list action.
 *
 * Displays a paginated, searchable list of all shortened URLs across
 * all users, with the owning username joined from the users table.
 */

declare(strict_types=1);

namespace App\Action\Admin;

use App\Responder\HtmlResponder;
use App\Service\SiteSettingsReader;
use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminLinkListAction
{
    private const int PER_PAGE = 20;

    /**
     * @param HtmlResponder      $responder    The HTML responder for rendering templates.
     * @param PDO                $pdo          The database connection for direct queries.
     * @param SiteSettingsReader $siteSettings The site settings reader.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly PDO $pdo,
        private readonly SiteSettingsReader $siteSettings,
    ) {}

    /**
     * Show the paginated list of all links across all users.
     *
     * Supports query parameters:
     * - page:   The current page number (default: 1).
     * - search: A search term matched against short code, original URL, or username.
     * - status: Filter by link status (e.g. 'active', 'inactive').
     *
     * @param Request               $request  The incoming HTTP request.
     * @param Response              $response The HTTP response.
     * @param array<string, string> $args     Route arguments.
     *
     * @return Response The rendered link list response.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $queryParams = $request->getQueryParams();

        $page = max(1, (int) ($queryParams['page'] ?? 1));
        $search = $queryParams['search'] ?? null;
        $status = $queryParams['status'] ?? null;

        $offset = ($page - 1) * self::PER_PAGE;

        $links = $this->fetchLinks($search, $status, self::PER_PAGE, $offset);
        $totalLinks = $this->countLinks($search, $status);
        $totalPages = (int) ceil($totalLinks / self::PER_PAGE);

        // Compute short_url for each link
        foreach ($links as &$link) {
            $code = $link['custom_alias'] ?? $link['short_code'];
            $domainId = isset($link['domain_id']) ? (int) $link['domain_id'] : null;
            $link['short_url'] = $this->siteSettings->buildShortUrl($code, $domainId);
        }
        unset($link);

        return $this->responder->render($response, 'admin/links.twig', [
            'links' => $links,
            'pagination' => [
                'currentPage' => $page,
                'per_page' => self::PER_PAGE,
                'total' => $totalLinks,
                'totalPages' => $totalPages,
            ],
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    /**
     * Fetch a page of links joined with the owning user's username.
     *
     * @param string|null $search Search term to filter by.
     * @param string|null $status Status filter ('active' or 'inactive').
     * @param int         $limit  Maximum rows to return.
     * @param int         $offset Number of rows to skip.
     *
     * @return array<int, array<string, mixed>> The matching link rows.
     */
    private function fetchLinks(?string $search, ?string $status, int $limit, int $offset): array
    {
        $where = 'WHERE 1=1';
        $params = [];

        if ($search !== null && $search !== '') {
            $where .= ' AND (u.short_code LIKE :search OR u.original_url LIKE :search OR us.username LIKE :search)';
            $params['search'] = "%{$search}%";
        }

        if ($status !== null && $status !== '') {
            $where .= ' AND u.is_active = :status';
            $params['status'] = $status === 'active' ? 1 : 0;
        }

        $sql = <<<SQL
            SELECT u.*, us.username AS owner_username
            FROM urls u
            LEFT JOIN users us ON u.user_id = us.id
            {$where}
            ORDER BY u.created_at DESC
            LIMIT :limit OFFSET :offset
            SQL;

        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Count the total number of links matching the given filters.
     *
     * @param string|null $search Search term to filter by.
     * @param string|null $status Status filter ('active' or 'inactive').
     *
     * @return int The total count.
     */
    private function countLinks(?string $search, ?string $status): int
    {
        $where = 'WHERE 1=1';
        $params = [];

        if ($search !== null && $search !== '') {
            $where .= ' AND (u.short_code LIKE :search OR u.original_url LIKE :search OR us.username LIKE :search)';
            $params['search'] = "%{$search}%";
        }

        if ($status !== null && $status !== '') {
            $where .= ' AND u.is_active = :status';
            $params['status'] = $status === 'active' ? 1 : 0;
        }

        $sql = <<<SQL
            SELECT COUNT(*)
            FROM urls u
            LEFT JOIN users us ON u.user_id = us.id
            {$where}
            SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }
}
