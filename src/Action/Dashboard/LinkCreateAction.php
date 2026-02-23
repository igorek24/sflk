<?php

/**
 * Dashboard link creation form action.
 *
 * Renders the form for creating a new shortened URL.
 */

declare(strict_types=1);

namespace App\Action\Dashboard;

use App\Domain\Domain\Repository\DomainRepository;
use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class LinkCreateAction
{
    /**
     * @param HtmlResponder    $responder        The HTML responder for rendering templates.
     * @param SessionInterface $session          The session manager.
     * @param DomainRepository $domainRepository The domain persistence layer.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
        private readonly DomainRepository $domainRepository,
    ) {}

    /**
     * Show the link creation form.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return Response The rendered link creation form response.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $domains = array_map(
            fn($d) => $d->toArray(),
            $this->domainRepository->findAllActive(),
        );

        return $this->responder->render($response, 'dashboard/link-form.twig', [
            'mode' => 'create',
            'domains' => $domains,
        ]);
    }
}
