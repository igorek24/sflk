<?php

/**
 * Dashboard link edit form action.
 *
 * Renders the edit form for an existing shortened URL after
 * verifying that the authenticated user owns the link.
 */

declare(strict_types=1);

namespace App\Action\Dashboard;

use App\Domain\Domain\Repository\DomainRepository;
use App\Domain\Url\Repository\UrlRepository;
use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class LinkEditAction
{
    /**
     * @param HtmlResponder    $responder        The HTML responder for rendering templates.
     * @param SessionInterface $session          The session manager.
     * @param UrlRepository    $urlRepository    The URL persistence layer.
     * @param DomainRepository $domainRepository The domain persistence layer.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
        private readonly UrlRepository $urlRepository,
        private readonly DomainRepository $domainRepository,
    ) {}

    /**
     * Show the link edit form.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     * @param array<string, string> $args Route arguments containing 'code'.
     *
     * @return Response The rendered link edit form or a redirect on error.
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

        $domains = array_map(
            fn($d) => $d->toArray(),
            $this->domainRepository->findAllActive(),
        );

        return $this->responder->render($response, 'dashboard/link-form.twig', [
            'mode' => 'edit',
            'url' => $url->toArray(),
            'domains' => $domains,
        ]);
    }
}
