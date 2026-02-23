<?php

/**
 * Dashboard link analytics action.
 *
 * Displays detailed click analytics for a specific shortened URL
 * after verifying that the authenticated user owns the link.
 */

declare(strict_types=1);

namespace App\Action\Dashboard;

use App\Domain\Url\Repository\UrlRepository;
use App\Domain\Url\Service\UrlAnalyticsReader;
use App\Responder\HtmlResponder;
use App\Service\SiteSettingsReader;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class LinkAnalyticsAction
{
    /**
     * @param HtmlResponder      $responder          The HTML responder for rendering templates.
     * @param SessionInterface   $session            The session manager.
     * @param UrlRepository      $urlRepository      The URL persistence layer.
     * @param UrlAnalyticsReader $urlAnalyticsReader  The analytics reader service.
     * @param SiteSettingsReader $siteSettings        The site settings reader.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
        private readonly UrlRepository $urlRepository,
        private readonly UrlAnalyticsReader $urlAnalyticsReader,
        private readonly SiteSettingsReader $siteSettings,
    ) {}

    /**
     * Show detailed analytics for a specific link.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     * @param array<string, string> $args Route arguments containing 'code'.
     *
     * @return Response The rendered analytics page or a redirect on error.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $userId = (int) $request->getAttribute('uid');
        $code = $args['code'] ?? '';

        $url = $this->urlRepository->findByShortCode($code);

        if ($url === null || $url->userId !== $userId) {
            return $this->responder->redirectWithFlash(
                $response,
                '/dashboard/links',
                'error',
                'Link not found or access denied.',
            );
        }

        $queryParams = $request->getQueryParams();
        $period = $queryParams['period'] ?? '7d';

        $analytics = $this->urlAnalyticsReader->getAnalytics($url->id, $period);

        $urlArray = $url->toArray();
        $code = $url->customAlias ?? $url->shortCode;
        $urlArray['short_url'] = $this->siteSettings->buildShortUrl($code, $url->domainId);

        return $this->responder->render($response, 'dashboard/analytics.twig', [
            'url' => $urlArray,
            'period' => $period,
            'analytics' => $analytics,
        ]);
    }
}
