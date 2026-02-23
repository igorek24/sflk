<?php

/**
 * Dashboard overview action.
 *
 * Displays the main dashboard page with aggregated statistics
 * for the authenticated user.
 */

declare(strict_types=1);

namespace App\Action\Dashboard;

use App\Domain\ApiKey\Repository\ApiKeyRepository;
use App\Domain\Url\Service\UrlAnalyticsReader;
use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class OverviewAction
{
    /**
     * @param HtmlResponder      $responder          The HTML responder for rendering templates.
     * @param SessionInterface   $session            The session manager.
     * @param UrlAnalyticsReader $urlAnalyticsReader The analytics reader service.
     * @param ApiKeyRepository   $apiKeyRepository   The API key persistence layer.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
        private readonly UrlAnalyticsReader $urlAnalyticsReader,
        private readonly ApiKeyRepository $apiKeyRepository,
    ) {}

    /**
     * Show the dashboard overview with aggregated user statistics.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return Response The rendered dashboard overview response.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $userId = (int) $request->getAttribute('uid');

        $stats = $this->urlAnalyticsReader->getDashboardStats($userId);
        $stats['activeApiKeys'] = $this->apiKeyRepository->countActiveKeysByUser($userId);

        return $this->responder->render($response, 'dashboard/overview.twig', [
            'stats' => $stats,
        ]);
    }
}
