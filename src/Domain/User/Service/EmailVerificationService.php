<?php

declare(strict_types=1);

namespace App\Domain\User\Service;

use App\Domain\User\Repository\UserRepository;
use App\Factory\LoggerFactory;
use App\Service\SiteSettingsReader;
use App\Support\Mail\MailService;
use Monolog\Logger;
use PDO;

/**
 * Handles email verification token generation, storage, and validation.
 */
final class EmailVerificationService
{
    private readonly Logger $logger;

    public function __construct(
        private readonly PDO $pdo,
        private readonly UserRepository $userRepository,
        private readonly MailService $mailService,
        LoggerFactory $loggerFactory,
        private readonly SiteSettingsReader $siteSettings,
    ) {
        $this->logger = $loggerFactory->createLogger('email_verification');
    }

    /**
     * Generate a verification token, store its hash, and send the verification email.
     *
     * @param int    $userId   The user's ID.
     * @param string $email    The user's email address.
     * @param string $username The user's username.
     */
    public function sendVerificationEmail(int $userId, string $email, string $username): void
    {
        $token = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $token);
        $expiresAt = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))
            ->modify('+24 hours')
            ->format('Y-m-d H:i:s');

        // Delete any existing tokens for this user
        $stmt = $this->pdo->prepare('DELETE FROM email_verifications WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);

        $stmt = $this->pdo->prepare(
            'INSERT INTO email_verifications (user_id, token_hash, expires_at, created_at) '
            . 'VALUES (:user_id, :token_hash, :expires_at, NOW())',
        );
        $stmt->execute([
            'user_id' => $userId,
            'token_hash' => $hashedToken,
            'expires_at' => $expiresAt,
        ]);

        $verificationUrl = $this->siteSettings->getAppUrl() . '/verify-email/' . $token;

        $this->mailService->send($email, 'Verify Your Email Address', 'emails/verify.twig', [
            'username' => $username,
            'verification_url' => $verificationUrl,
        ]);

        $this->logger->info('Verification email sent', [
            'user_id' => $userId,
        ]);
    }

    /**
     * Validate a verification token and mark the user's email as verified.
     *
     * @param string $token The raw token from the URL.
     *
     * @return int|null The user ID if verification succeeded, null otherwise.
     */
    public function verify(string $token): ?int
    {
        $hashedToken = hash('sha256', $token);

        $stmt = $this->pdo->prepare(
            'SELECT * FROM email_verifications WHERE token_hash = :token_hash AND expires_at > NOW()',
        );
        $stmt->execute(['token_hash' => $hashedToken]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        $userId = (int) $row['user_id'];

        // Mark email as verified and activate user
        $this->userRepository->verifyEmail($userId);
        $this->userRepository->update($userId, ['is_active' => 1]);

        // Delete the used token
        $stmt = $this->pdo->prepare('DELETE FROM email_verifications WHERE id = :id');
        $stmt->execute(['id' => $row['id']]);

        $this->logger->info('Email verified', ['user_id' => $userId]);

        return $userId;
    }
}
