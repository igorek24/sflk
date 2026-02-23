<?php

/**
 * Password reset action.
 *
 * Handles both the POST request to send a password reset email and the
 * GET request to display the reset form when a valid token is provided.
 */

declare(strict_types=1);

namespace App\Action\Auth;

use App\Domain\User\Repository\UserRepository;
use App\Responder\HtmlResponder;
use App\Service\SiteSettingsReader;
use App\Support\Mail\MailService;
use Odan\Session\SessionInterface;
use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class PasswordResetAction
{
    /** @var int Token validity duration in hours. */
    private const int TOKEN_EXPIRY_HOURS = 1;

    /**
     * @param HtmlResponder      $responder      The HTML responder for rendering and redirects.
     * @param UserRepository     $userRepository The user persistence layer.
     * @param PDO                $pdo            The database connection for token storage.
     * @param SessionInterface   $session        The session manager.
     * @param MailService        $mailService    The mail sending service.
     * @param SiteSettingsReader $siteSettings   The site settings reader.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly UserRepository $userRepository,
        private readonly PDO $pdo,
        private readonly SessionInterface $session,
        private readonly MailService $mailService,
        private readonly SiteSettingsReader $siteSettings,
    ) {}

    /**
     * Handle password reset request or display the reset form.
     *
     * For POST requests: validates the email, generates a reset token, stores it
     * in the database, and logs the reset link (email sending is not yet implemented).
     *
     * For GET requests with a token: verifies the token is valid and not expired,
     * then renders the password reset form.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     *
     * @return Response The rendered form or redirect response.
     */
    public function __invoke(Request $request, Response $response): Response
    {
        $method = $request->getMethod();

        if ($method === 'POST') {
            return $this->handleEmailSubmission($request, $response);
        }

        // GET /password-reset/{token}
        $token = $request->getAttribute('token', '');

        if ($token === '' || !is_string($token)) {
            return $this->responder->redirectWithFlash(
                $response,
                '/password-reset',
                'error',
                'Invalid password reset link.',
            );
        }

        return $this->handleTokenVerification($response, $token);
    }

    /**
     * Process the email submission and generate a password reset token.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     *
     * @return Response A redirect response with a success flash message.
     */
    private function handleEmailSubmission(Request $request, Response $response): Response
    {
        $body = (array) $request->getParsedBody();
        $email = trim((string) ($body['email'] ?? ''));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->responder->redirectWithFlash(
                $response,
                '/password-reset',
                'error',
                'Please provide a valid email address.',
            );
        }

        $user = $this->userRepository->findByEmail($email);

        // Always show success to prevent email enumeration
        if ($user !== null) {
            $token = bin2hex(random_bytes(32));
            $hashedToken = hash('sha256', $token);
            $expiresAt = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))
                ->modify(sprintf('+%d hours', self::TOKEN_EXPIRY_HOURS))
                ->format('Y-m-d H:i:s');

            $stmt = $this->pdo->prepare(
                'INSERT INTO password_resets (user_id, token_hash, expires_at, created_at) '
                . 'VALUES (:user_id, :token_hash, :expires_at, NOW())',
            );
            $stmt->execute([
                'user_id' => $user->id,
                'token_hash' => $hashedToken,
                'expires_at' => $expiresAt,
            ]);

            $resetUrl = $this->siteSettings->getAppUrl() . '/password-reset/' . $token;

            $this->mailService->send($user->email, 'Reset Your Password', 'emails/password-reset.twig', [
                'username' => $user->username,
                'reset_url' => $resetUrl,
            ]);
        }

        return $this->responder->redirectWithFlash(
            $response,
            '/password-reset',
            'success',
            'If an account with that email exists, a password reset link has been sent.',
        );
    }

    /**
     * Verify the password reset token and render the reset form.
     *
     * @param Response $response The HTTP response.
     * @param string   $token    The raw password reset token from the URL.
     *
     * @return Response The rendered reset form or redirect on invalid token.
     */
    private function handleTokenVerification(Response $response, string $token): Response
    {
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

        return $this->responder->render($response, 'auth/password-reset.twig', [
            'token' => $token,
        ]);
    }
}
