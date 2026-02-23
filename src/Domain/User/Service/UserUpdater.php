<?php

declare(strict_types=1);

namespace App\Domain\User\Service;

use App\Domain\User\Data\UserData;
use App\Domain\User\Repository\UserRepository;
use App\Factory\LoggerFactory;
use App\Support\ValidationException;
use Cake\Validation\Validator;
use Monolog\Logger;

/**
 * Domain service responsible for updating user profiles and
 * deleting user accounts.
 */
final class UserUpdater
{
    private readonly Logger $logger;

    /**
     * @param UserRepository $userRepository The user persistence layer.
     * @param LoggerFactory  $loggerFactory  Factory for creating loggers.
     */
    public function __construct(
        private readonly UserRepository $userRepository,
        LoggerFactory $loggerFactory,
    ) {
        $this->logger = $loggerFactory->createLogger('user_updater');
    }

    /**
     * Update a user's profile (username, email, and optionally password).
     *
     * When changing the password the user must supply a valid current
     * password together with a new password and its confirmation.
     *
     * @param int                  $userId The user ID to update.
     * @param array<string, mixed> $data   The profile fields to update.
     *
     * @return UserData The updated user record.
     *
     * @throws ValidationException When input validation fails.
     * @throws \RuntimeException   When the user is not found or the current password is wrong.
     */
    public function updateProfile(int $userId, array $data): UserData
    {
        $user = $this->userRepository->findById($userId);

        if ($user === null) {
            throw new \RuntimeException('User not found', 404);
        }

        $this->validateProfileData($data, $user);

        $updateRow = [];
        $changedFields = [];

        if (array_key_exists('username', $data) && $data['username'] !== $user->username) {
            if ($this->userRepository->existsByUsername($data['username'])) {
                throw new ValidationException('Validation failed', [
                    'username' => ['This username is already taken.'],
                ]);
            }
            $updateRow['username'] = $data['username'];
            $changedFields[] = 'username';
        }

        if (array_key_exists('email', $data) && $data['email'] !== $user->email) {
            if ($this->userRepository->existsByEmail($data['email'])) {
                throw new ValidationException('Validation failed', [
                    'email' => ['This email address is already registered.'],
                ]);
            }
            $updateRow['email'] = $data['email'];
            $changedFields[] = 'email';
        }

        if (array_key_exists('avatar_path', $data)) {
            $updateRow['avatar_path'] = $data['avatar_path'];
            $changedFields[] = 'avatar_path';
        }

        if (array_key_exists('disable_gravatar', $data)) {
            $updateRow['disable_gravatar'] = (int) $data['disable_gravatar'];
            $changedFields[] = 'disable_gravatar';
        }

        // Password change requires current_password, new_password, and new_password_confirmation
        if (isset($data['new_password']) && $data['new_password'] !== '') {
            if (!isset($data['current_password']) || !password_verify($data['current_password'], $user->passwordHash)) {
                throw new ValidationException('Validation failed', [
                    'current_password' => ['Current password is incorrect.'],
                ]);
            }

            if (
                isset($data['new_password_confirmation'])
                && $data['new_password'] !== $data['new_password_confirmation']
            ) {
                throw new ValidationException('Validation failed', [
                    'new_password_confirmation' => ['Password confirmation does not match.'],
                ]);
            }

            $updateRow['password_hash'] = password_hash(
                $data['new_password'],
                PASSWORD_BCRYPT,
                ['cost' => 12],
            );
            $changedFields[] = 'password';
        }

        if (empty($updateRow)) {
            return $user;
        }

        $this->userRepository->update($userId, $updateRow);

        $this->logger->info('User profile updated', [
            'user_id' => $userId,
            'changed_fields' => $changedFields,
        ]);

        return $this->userRepository->findById($userId);
    }

    /**
     * Delete a user account.
     *
     * @param int $userId The user ID to delete.
     */
    public function deleteAccount(int $userId): void
    {
        $this->userRepository->delete($userId);

        $this->logger->info('User account deleted', [
            'user_id' => $userId,
        ]);
    }

    /**
     * Validate mutable profile fields.
     *
     * @param array<string, mixed> $data The update data.
     * @param UserData             $user The current user record.
     *
     * @throws ValidationException When validation fails.
     */
    private function validateProfileData(array $data, UserData $user): void
    {
        $validator = new Validator();

        if (array_key_exists('username', $data)) {
            $validator
                ->notEmptyString('username', 'Username is required.')
                ->minLength('username', 3, 'Username must be at least 3 characters.')
                ->maxLength('username', 50, 'Username must not exceed 50 characters.')
                ->regex('username', '/^[a-zA-Z0-9_]+$/', 'Username may only contain letters, numbers, and underscores.');
        }

        if (array_key_exists('email', $data)) {
            $validator->notEmptyString('email', 'Email is required.');
        }

        if (isset($data['new_password']) && $data['new_password'] !== '') {
            $validator->minLength('new_password', 8, 'New password must be at least 8 characters.');
        }

        $errors = $validator->validate($data);

        // Validate email format
        if (array_key_exists('email', $data) && $data['email'] !== '') {
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'][] = 'Please provide a valid email address.';
            }
        }

        if (!empty($errors)) {
            throw new ValidationException('Validation failed', $errors);
        }
    }
}
