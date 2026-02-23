<?php

declare(strict_types=1);

namespace App\Domain\User\Service;

use App\Domain\User\Data\UserData;
use App\Domain\User\Repository\UserRepository;
use App\Factory\LoggerFactory;
use App\Support\AuthenticationException;
use Monolog\Logger;

/**
 * Domain service responsible for authenticating users, managing
 * failed-login lockout, and handling "remember me" tokens.
 */
final class UserAuthenticator
{
    private readonly Logger $logger;

    /** @var array<string, mixed> */
    private readonly array $settings;

    /** Maximum consecutive failed attempts before account lockout. */
    private const int MAX_FAILED_ATTEMPTS = 10;

    /** Account lockout duration in minutes. */
    private const int LOCKOUT_MINUTES = 15;

    /**
     * @param UserRepository       $userRepository The user persistence layer.
     * @param LoggerFactory        $loggerFactory  Factory for creating loggers.
     * @param array<string, mixed> $settings       Full application settings.
     */
    public function __construct(
        private readonly UserRepository $userRepository,
        LoggerFactory $loggerFactory,
        array $settings,
    ) {
        $this->logger = $loggerFactory->createLogger('user_authenticator');
        $this->settings = $settings;
    }

    /**
     * Authenticate a user by email/username and password.
     *
     * On failure the failed-login counter is incremented. After reaching
     * the maximum allowed attempts the account is locked for a configured
     * duration. On success the counter is reset.
     *
     * @param string $login    The email address or username.
     * @param string $password The plaintext password.
     *
     * @return UserData The authenticated user record.
     *
     * @throws AuthenticationException When credentials are invalid or the account is locked.
     */
    public function authenticate(string $login, string $password): UserData
    {
        $user = $this->userRepository->findByEmailOrUsername($login);

        if ($user === null) {
            $this->logger->warning('Authentication failed: user not found', [
                'login' => $login,
            ]);

            throw new AuthenticationException('Invalid credentials.');
        }

        // Check account lockout
        if ($user->lockedUntil !== null) {
            $lockedUntil = new \DateTimeImmutable($user->lockedUntil);
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

            if ($now < $lockedUntil) {
                $this->logger->warning('Authentication failed: account locked', [
                    'user_id' => $user->id,
                    'locked_until' => $user->lockedUntil,
                ]);

                throw new AuthenticationException(
                    'Account is temporarily locked due to too many failed login attempts. Please try again later.',
                );
            }
        }

        // Verify password
        if (!password_verify($password, $user->passwordHash)) {
            $failedAttempts = $user->failedLoginAttempts + 1;

            $lockUntil = null;
            if ($failedAttempts >= self::MAX_FAILED_ATTEMPTS) {
                $lockUntil = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))
                    ->modify(sprintf('+%d minutes', self::LOCKOUT_MINUTES))
                    ->format('Y-m-d H:i:s');
            }

            $this->userRepository->incrementFailedLogin($user->id);
            if ($lockUntil !== null) {
                $this->userRepository->lockAccount($user->id, $lockUntil);
            }

            $this->logger->warning('Authentication failed: invalid password', [
                'user_id' => $user->id,
                'failed_attempts' => $failedAttempts,
                'locked' => $lockUntil !== null,
            ]);

            throw new AuthenticationException('Invalid credentials.');
        }

        // Reset failed login counter on success
        $this->userRepository->resetFailedLogin($user->id);

        $this->logger->info('User authenticated successfully', [
            'user_id' => $user->id,
        ]);

        // Return a fresh copy with reset counters
        return $this->userRepository->findById($user->id) ?? $user;
    }

    /**
     * Create a "remember me" token for the given user.
     *
     * A random token is generated and its SHA-256 hash is stored in the
     * database. The raw token is returned to be set as a cookie.
     *
     * @param int $userId The user ID.
     *
     * @return string The raw remember-me token (to be stored in a cookie).
     */
    public function createRememberToken(int $userId): string
    {
        $rawToken = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $rawToken);

        $this->userRepository->updateRememberToken($userId, $hashedToken);

        $this->logger->info('Remember token created', [
            'user_id' => $userId,
        ]);

        return $rawToken;
    }

    /**
     * Validate a "remember me" token and return the associated user.
     *
     * @param string $token The raw remember-me token from the cookie.
     *
     * @return UserData|null The user if the token is valid, or null.
     */
    public function validateRememberToken(string $token): ?UserData
    {
        $hashedToken = hash('sha256', $token);

        return $this->userRepository->findByRememberToken($hashedToken);
    }
}
