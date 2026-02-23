<?php

/**
 * Password reset request page action.
 *
 * Renders the form where a user enters their email to request a password reset.
 */

declare(strict_types=1);

namespace App\Action\Auth;

use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class PasswordResetRequestAction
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
     * Render the password reset request form.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     *
     * @return Response The rendered password reset request page.
     */
    public function __invoke(Request $request, Response $response): Response
    {
        return $this->responder->render($response, 'auth/password-reset-request.twig', [
            'csrf_name' => $request->getAttribute('csrf_name'),
            'csrf_value' => $request->getAttribute('csrf_value'),
        ]);
    }
}
