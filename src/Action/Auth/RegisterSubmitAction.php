<?php

/**
 * Registration submission action.
 *
 * Handles the registration form, creates the user account, and auto-logs in.
 */

declare(strict_types=1);

namespace App\Action\Auth;

use App\Domain\User\Service\UserRegistrar;
use App\Responder\HtmlResponder;
use App\Support\ValidationException;
use Odan\Session\SessionInterface;
use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class RegisterSubmitAction
{
    /**
     * @param HtmlResponder    $responder The HTML responder for rendering and redirects.
     * @param UserRegistrar    $registrar The user registration service.
     * @param SessionInterface $session   The session manager.
     * @param PDO              $pdo       Database connection.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly UserRegistrar $registrar,
        private readonly SessionInterface $session,
        private readonly PDO $pdo,
    ) {}

    /**
     * Handle registration form submission.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     *
     * @return Response A redirect response to the dashboard.
     *
     * @throws ValidationException When input validation fails (handled by middleware).
     */
    public function __invoke(Request $request, Response $response): Response
    {
        $body = (array) $request->getParsedBody();

        $data = [
            'username' => trim((string) ($body['username'] ?? '')),
            'email' => trim((string) ($body['email'] ?? '')),
            'password' => (string) ($body['password'] ?? ''),
            'password_confirmation' => (string) ($body['password_confirmation'] ?? ''),
        ];

        $user = $this->registrar->register($data);

        $requireVerify = $this->getRequireEmailVerify();

        if ($requireVerify) {
            return $this->responder->redirectWithFlash(
                $response,
                '/login',
                'success',
                'Your account has been created. Please check your email to verify your address before logging in.',
            );
        }

        // Auto-login: set session data for the newly registered user
        $this->session->regenerateId();
        $this->session->set('user_id', $user->id);
        $this->session->set('username', $user->username);
        $this->session->set('user_email', $user->email);
        $this->session->set('user_role', $user->role);
        $this->session->set('avatar_path', $user->avatarPath);
        $this->session->set('disable_gravatar', $user->disableGravatar);

        return $this->responder->redirectWithFlash(
            $response,
            '/dashboard',
            'success',
            'Your account has been created successfully. Welcome!',
        );
    }

    private function getRequireEmailVerify(): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT `value` FROM site_settings WHERE `key` = 'require_email_verify'",
        );
        $stmt->execute();
        $value = $stmt->fetchColumn();

        return $value !== false && filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
