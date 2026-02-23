<?php

/**
 * Dashboard link list action.
 *
 * Displays a paginated, filterable, and sortable list of the
 * authenticated user's shortened URLs.
 */

declare(strict_types=1);

namespace App\Action\Dashboard;

use App\Domain\Url\Repository\UrlRepository;
use App\Responder\HtmlResponder;
use App\Service\SiteSettingsReader;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class LinkListAction
{
    private const int PER_PAGE = 20;

    /**
     * @param HtmlResponder    $responder     The HTML responder for rendering templates.
     * @param SessionInterface $session       The session manager.
     * @param UrlRepository    $urlRepository The URL persistence layer.
     * @param SiteSettingsReader $siteSettings The site settings reader.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
        private readonly UrlRepository $urlRepository,
        private readonly SiteSettingsReader $siteSettings,
    ) {}

    /**
     * Show the paginated list of the user's links.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return Response The rendered link list response.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $userId = (int) $request->getAttribute('uid');
        $queryParams = $request->getQueryParams();

        $page = max(1, (int) ($queryParams['page'] ?? 1));
        $search = $queryParams['search'] ?? null;
        $status = $queryParams['status'] ?? null;
        $sort = $queryParams['sort'] ?? 'created_at';
        $direction = $queryParams['direction'] ?? 'DESC';

        $offset = ($page - 1) * self::PER_PAGE;

        $links = $this->urlRepository->findByUserId(
            userId: $userId,
            limit: self::PER_PAGE,
            offset: $offset,
            search: $search,
            status: $status,
            sort: $sort,
            direction: $direction,
        );

        $totalLinks = $this->urlRepository->countByUserId(
            userId: $userId,
            search: $search,
            status: $status,
        );

        $totalPages = (int) ceil($totalLinks / self::PER_PAGE);

        $linksArray = array_map(function ($link) {
            $data = $link->toArray();
            $code = $link->customAlias ?? $link->shortCode;
            $data['short_url'] = $this->siteSettings->buildShortUrl($code, $link->domainId);

            return $data;
        }, $links);

        return $this->responder->render($response, 'dashboard/links.twig', [
            'links' => $linksArray,
            'pagination' => [
                'currentPage' => $page,
                'per_page' => self::PER_PAGE,
                'total' => $totalLinks,
                'totalPages' => $totalPages,
            ],
            'filters' => [
                'search' => $search,
                'status' => $status,
                'sort' => $sort,
                'direction' => $direction,
            ],
        ]);
    }
}
