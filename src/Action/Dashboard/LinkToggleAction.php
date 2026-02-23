<?php

/**
 * Dashboard link toggle action.
 *
 * Toggles the active/inactive status of a shortened URL
 * after verifying ownership.
 */

declare(strict_types=1);

namespace App\Action\Dashboard;

use App\Domain\Url\Repository\UrlRepository;
use App\Domain\Url\Service\UrlUpdater;
use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class LinkToggleAction
{
    /**
     * @param HtmlResponder $responder     The HTML responder for redirecting.
     * @param SessionInterface $session    The session manager.
     * @param UrlRepository $urlRepository The URL persistence layer.
     * @param UrlUpdater    $urlUpdater    The URL update service.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
        private readonly UrlRepository $urlRepository,
        private readonly UrlUpdater $urlUpdater,
    ) {}

    /**
     * Toggle the active status of a shortened URL.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     * @param array<string, string> $args Route arguments containing 'code'.
     *
     * @return Response A redirect response back to the referring page.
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

        $this->urlUpdater->update($url->id, ['is_active' => !$url->isActive], $userId);

        $status = $url->isActive ? 'disabled' : 'enabled';
        $referer = $request->getHeaderLine('Referer') ?: '/dashboard/links';

        return $this->responder->redirectWithFlash(
            $response,
            $referer,
            'success',
            sprintf('Link %s successfully.', $status),
        );
    }
}
