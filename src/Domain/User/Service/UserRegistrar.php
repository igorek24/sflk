<?php

declare(strict_types=1);

namespace App\Domain\User\Service;

use App\Domain\User\Data\UserData;
use App\Domain\User\Repository\UserRepository;
use App\Domain\User\Service\EmailVerificationService;
use App\Factory\LoggerFactory;
use App\Support\ValidationException;
use Cake\Validation\Validator;
use Monolog\Logger;
use PDO;

/**
 * Domain service responsible for registering new user accounts.
 *
 * Validates input data, enforces uniqueness constraints, hashes
 * passwords, and persists the new user record.
 */
final class UserRegistrar
{
    private readonly Logger $logger;

    /**
     * @param UserRepository       $userRepository The user persistence layer.
     * @param LoggerFactory        $loggerFactory  Factory for creating loggers.
     * @param PDO                  $pdo            Database connection.
     */
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EmailVerificationService $emailVerificationService,
        private readonly PDO $pdo,
        LoggerFactory $loggerFactory,
    ) {
        $this->logger = $loggerFactory->createLogger('user_registrar');
    }

    /**
     * Register a new user account.
     *
     * @param array<string, mixed> $data Registration data containing username, email,
     *                                   password, and password_confirmation.
     *
     * @return UserData The persisted user record.
     *
     * @throws ValidationException When input validation fails.
     */
    public function register(array $data): UserData
    {
        $this->validate($data);
        $this->checkUniqueness($data);

        $passwordHash = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        $requireVerify = $this->getRequireEmailVerify();

        $userId = $this->userRepository->insert([
            'username' => $data['username'],
            'email' => $data['email'],
            'password_hash' => $passwordHash,
            'role' => 'user',
            'is_active' => $requireVerify ? 0 : 1,
        ]);

        if ($requireVerify) {
            $this->emailVerificationService->sendVerificationEmail(
                $userId,
                $data['email'],
                $data['username'],
            );
        }

        $userData = $this->userRepository->findById($userId);

        $this->logger->info('User registered', [
            'user_id' => $userId,
            'email_hash' => hash_email($data['email']),
            'requires_verification' => $requireVerify,
        ]);

        return $userData;
    }

    /**
     * Validate registration input data.
     *
     * @param array<string, mixed> $data The registration data.
     *
     * @throws ValidationException When validation fails.
     */
    private function validate(array $data): void
    {
        $validator = new Validator();

        $validator
            ->requirePresence('username')
            ->notEmptyString('username', 'Username is required.')
            ->minLength('username', 3, 'Username must be at least 3 characters.')
            ->maxLength('username', 50, 'Username must not exceed 50 characters.')
            ->regex('username', '/^[a-zA-Z0-9_]+$/', 'Username may only contain letters, numbers, and underscores.');

        $validator
            ->requirePresence('email')
            ->notEmptyString('email', 'Email is required.');

        $validator
            ->requirePresence('password')
            ->notEmptyString('password', 'Password is required.')
            ->minLength('password', 8, 'Password must be at least 8 characters.');

        $validator
            ->requirePresence('password_confirmation')
            ->notEmptyString('password_confirmation', 'Password confirmation is required.');

        $errors = $validator->validate($data);

        // Additional email validation via filter_var
        if (isset($data['email']) && $data['email'] !== '') {
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'][] = 'Please provide a valid email address.';
            }
        }

        // Password confirmation match
        if (
            isset($data['password'], $data['password_confirmation'])
            && $data['password'] !== $data['password_confirmation']
        ) {
            $errors['password_confirmation'][] = 'Password confirmation does not match.';
        }

        if (!empty($errors)) {
            throw new ValidationException('Validation failed', $errors);
        }
    }

    /**
     * Check that the username and email are not already taken.
     *
     * @param array<string, mixed> $data The registration data.
     *
     * @throws ValidationException When a uniqueness constraint is violated.
     */
    /**
     * Read require_email_verify from site_settings DB table.
     */
    private function getRequireEmailVerify(): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT `value` FROM site_settings WHERE `key` = 'require_email_verify'",
        );
        $stmt->execute();
        $value = $stmt->fetchColumn();

        return $value !== false && filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    private function checkUniqueness(array $data): void
    {
        $errors = [];

        if ($this->userRepository->findByUsername($data['username']) !== null) {
            $errors['username'][] = 'This username is already taken.';
        }

        if ($this->userRepository->findByEmail($data['email']) !== null) {
            $errors['email'][] = 'This email address is already registered.';
        }

        if (!empty($errors)) {
            throw new ValidationException('Validation failed', $errors);
        }
    }
}
