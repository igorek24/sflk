<?php

/**
 * Login submission action.
 *
 * Authenticates the user and establishes a session on success.
 */

declare(strict_types=1);

namespace App\Action\Auth;

use App\Domain\User\Service\UserAuthenticator;
use App\Responder\HtmlResponder;
use App\Support\AuthenticationException;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class LoginSubmitAction
{
    /**
     * @param HtmlResponder     $responder     The HTML responder for rendering and redirects.
     * @param UserAuthenticator $authenticator The user authentication service.
     * @param SessionInterface  $session       The session manager.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly UserAuthenticator $authenticator,
        private readonly SessionInterface $session,
    ) {}

    /**
     * Handle login form submission.
     *
     * Validates credentials, sets session data on success, and optionally
     * creates a "remember me" token. Redirects to the intended destination
     * or the dashboard.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     *
     * @return Response A redirect response to the dashboard or login page.
     */
    public function __invoke(Request $request, Response $response): Response
    {
        $body = (array) $request->getParsedBody();

        $login = trim((string) ($body['identity'] ?? $body['login'] ?? $body['email'] ?? ''));
        $password = (string) ($body['password'] ?? '');
        $rememberMe = !empty($body['remember'] ?? $body['remember_me'] ?? false);

        try {
            $user = $this->authenticator->authenticate($login, $password);
        } catch (AuthenticationException $e) {
            return $this->responder->redirectWithFlash(
                $response,
                '/login',
                'error',
                $e->getMessage(),
            );
        }

        // Regenerate session ID to prevent session fixation
        $this->session->regenerateId();

        // Set session data
        $this->session->set('user_id', $user->id);
        $this->session->set('username', $user->username);
        $this->session->set('user_email', $user->email);
        $this->session->set('user_role', $user->role);
        $this->session->set('avatar_path', $user->avatarPath);
        $this->session->set('disable_gravatar', $user->disableGravatar);

        // Handle "remember me" token
        if ($rememberMe) {
            $this->authenticator->createRememberToken($user->id);
        }

        // Redirect to the originally requested page or the dashboard
        $redirectUrl = $this->session->get('redirect_after_login', '/dashboard');
        $this->session->delete('redirect_after_login');

        return $this->responder->redirect($response, (string) $redirectUrl);
    }
}
