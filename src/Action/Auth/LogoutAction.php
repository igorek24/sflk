<?php

/**
 * Logout action.
 *
 * Destroys the current session and redirects to the homepage.
 */

declare(strict_types=1);

namespace App\Action\Auth;

use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class LogoutAction
{
    /**
     * @param HtmlResponder    $responder The HTML responder for redirects.
     * @param SessionInterface $session   The session manager.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
    ) {}

    /**
     * Destroy the session and redirect to the homepage.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     *
     * @return Response A redirect response to the homepage.
     */
    public function __invoke(Request $request, Response $response): Response
    {
        $this->session->destroy();

        return $this->responder->redirect($response, '/');
    }
}
