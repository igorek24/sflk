<?php

/**
 * Link analytics action.
 *
 * Returns detailed click analytics for a shortened URL over a given period.
 */

declare(strict_types=1);

namespace App\Action\Api\Analytics;

use App\Domain\Url\Repository\UrlRepository;
use App\Domain\Url\Service\UrlAnalyticsReader;
use App\Responder\JsonResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class LinkStatsAction
{
    /**
     * @param JsonResponder      $responder        The JSON API responder.
     * @param UrlRepository      $urlRepository    The URL persistence layer.
     * @param UrlAnalyticsReader $analyticsReader  The analytics reading service.
     */
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly UrlRepository $urlRepository,
        private readonly UrlAnalyticsReader $analyticsReader,
    ) {
    }

    /**
     * Return analytics data for a shortened URL.
     *
     * Accepts a "period" query parameter (default "7d") to control the date
     * range. Verifies link ownership before returning data.
     *
     * @param Request           $request  The incoming HTTP request.
     * @param ResponseInterface $response The HTTP response.
     * @param array<string, string> $args Route arguments containing "code".
     *
     * @return ResponseInterface JSON response with analytics data or error.
     */
    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $userId = (int) $request->getAttribute('uid');
        $code = (string) ($args['code'] ?? '');
        $params = $request->getQueryParams();
        $period = (string) ($params['period'] ?? '7d');

        $link = $this->urlRepository->findByShortCode($code);

        if ($link === null) {
            return $this->responder->error(
                $response,
                404,
                'Not Found',
                'The requested link was not found.',
            );
        }

        if ($link->userId !== $userId) {
            return $this->responder->error(
                $response,
                403,
                'Forbidden',
                'You do not have permission to view analytics for this link.',
            );
        }

        $analytics = $this->analyticsReader->getAnalytics($link->id, $period);

        return $this->responder->json($response, $analytics);
    }
}
