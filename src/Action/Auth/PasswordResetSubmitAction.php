<?php

/**
 * Password reset submission action.
 *
 * Validates the reset token, updates the user password, and invalidates
 * the token to prevent reuse.
 */

declare(strict_types=1);

namespace App\Action\Auth;

use App\Domain\User\Repository\UserRepository;
use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class PasswordResetSubmitAction
{
    /** @var int Minimum required password length. */
    private const int MIN_PASSWORD_LENGTH = 8;

    /**
     * @param HtmlResponder    $responder      The HTML responder for rendering and redirects.
     * @param UserRepository   $userRepository The user persistence layer.
     * @param PDO              $pdo            The database connection for token operations.
     * @param SessionInterface $session        The session manager.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly UserRepository $userRepository,
        private readonly PDO $pdo,
        private readonly SessionInterface $session,
    ) {}

    /**
     * Handle the password reset form submission.
     *
     * Validates the token, ensures the new password meets requirements and
     * matches the confirmation, updates the user password hash, invalidates
     * the reset token, and redirects to the login page.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     *
     * @return Response A redirect response to the login page or back to the reset form.
     */
    public function __invoke(Request $request, Response $response): Response
    {
        $token = $request->getAttribute('token', '');
        $body = (array) $request->getParsedBody();

        $password = (string) ($body['password'] ?? '');
        $passwordConfirmation = (string) ($body['password_confirmation'] ?? '');

        // Validate the token
        if ($token === '' || !is_string($token)) {
            return $this->responder->redirectWithFlash(
                $response,
                '/password-reset',
                'error',
                'Invalid password reset link.',
            );
        }

        $hashedToken = hash('sha256', $token);

        $stmt = $this->pdo->prepare(
            'SELECT * FROM password_resets WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > NOW()',
        );
        $stmt->execute(['token_hash' => $hashedToken]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return $this->responder->redirectWithFlash(
                $response,
                '/password-reset',
                'error',
                'This password reset link is invalid or has expired.',
            );
        }

        // Validate the new password
        if ($password === '') {
            return $this->responder->redirectWithFlash(
                $response,
                '/password-reset/' . $token,
                'error',
                'Password is required.',
            );
        }

        if (strlen($password) < self::MIN_PASSWORD_LENGTH) {
            return $this->responder->redirectWithFlash(
                $response,
                '/password-reset/' . $token,
                'error',
                sprintf('Password must be at least %d characters.', self::MIN_PASSWORD_LENGTH),
            );
        }

        if ($password !== $passwordConfirmation) {
            return $this->responder->redirectWithFlash(
                $response,
                '/password-reset/' . $token,
                'error',
                'Password confirmation does not match.',
            );
        }

        // Update the user password
        $userId = (int) $row['user_id'];
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        $this->userRepository->update($userId, [
            'password_hash' => $passwordHash,
        ]);

        // Invalidate the token
        $stmt = $this->pdo->prepare(
            'UPDATE password_resets SET used_at = NOW() WHERE token_hash = :token_hash',
        );
        $stmt->execute(['token_hash' => $hashedToken]);

        return $this->responder->redirectWithFlash(
            $response,
            '/login',
            'success',
            'Your password has been reset successfully. Please log in with your new password.',
        );
    }
}
