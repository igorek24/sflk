<?php

/**
 * Registration page action.
 *
 * Renders the registration form or redirects authenticated users to the dashboard.
 */

declare(strict_types=1);

namespace App\Action\Auth;

use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class RegisterAction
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
     * Render the registration form.
     *
     * If the user is already authenticated, redirect to the dashboard.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     *
     * @return Response The rendered registration page or redirect to dashboard.
     */
    public function __invoke(Request $request, Response $response): Response
    {
        if ($this->session->has('user_id')) {
            return $this->responder->redirect($response, '/dashboard');
        }

        return $this->responder->render($response, 'auth/register.twig', [
            'csrf_name' => $request->getAttribute('csrf_name'),
            'csrf_value' => $request->getAttribute('csrf_value'),
        ]);
    }
}
