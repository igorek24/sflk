<?php

/**
 * Link password entry form action.
 *
 * Renders a password prompt page for password-protected short URLs.
 */

declare(strict_types=1);

namespace App\Action\Link;

use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class LinkPasswordAction
{
    /**
     * @param HtmlResponder    $responder The HTML responder for rendering templates.
     * @param SessionInterface $session   The session manager.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
    ) {}

    /**
     * Show the password entry form for a protected link.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     * @param array<string, string> $args Route arguments containing 'code'.
     *
     * @return Response The rendered password entry form response.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $code = $args['code'] ?? '';

        return $this->responder->render($response, 'link/password.twig', [
            'code' => $code,
        ]);
    }
}
