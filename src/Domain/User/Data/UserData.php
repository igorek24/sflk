<?php

declare(strict_types=1);

namespace App\Domain\User\Data;

/**
 * Immutable data transfer object representing an application user.
 */
final readonly class UserData
{
    /**
     * @param int|null    $id                  The primary key.
     * @param string      $username            Unique username.
     * @param string      $email               Unique email address.
     * @param string|null $avatarPath          Relative path to uploaded avatar image.
     * @param bool        $disableGravatar     Whether Gravatar fallback is disabled.
     * @param string      $passwordHash        Bcrypt password hash.
     * @param string      $role                User role (e.g. "user", "admin").
     * @param bool        $isActive            Whether the account is enabled.
     * @param string|null $emailVerifiedAt     Timestamp when email was verified.
     * @param string|null $rememberToken       Token for "remember me" sessions.
     * @param int         $failedLoginAttempts      Consecutive failed login attempts.
     * @param string|null $lockedUntil              Timestamp until which the account is locked.
     * @param bool        $customAliasExpiryExempt  Whether user is exempt from forced custom alias expiry.
     * @param bool        $rateLimitExempt          Whether user is exempt from API rate limiting.
     * @param string|null $createdAt                Row creation timestamp.
     * @param string|null $updatedAt                Row last-update timestamp.
     */
    public function __construct(
        public ?int $id,
        public string $username,
        public string $email,
        public ?string $avatarPath,
        public bool $disableGravatar,
        public string $passwordHash,
        public string $role,
        public bool $isActive,
        public ?string $emailVerifiedAt,
        public ?string $rememberToken,
        public int $failedLoginAttempts,
        public ?string $lockedUntil,
        public bool $customAliasExpiryExempt,
        public bool $rateLimitExempt,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {
    }

    /**
     * Create an instance from a database row with snake_case keys.
     *
     * @param array<string, mixed> $row The associative row returned by PDO.
     *
     * @return self
     */
    /**
     * Convert to a snake_case associative array for template rendering.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'email' => $this->email,
            'avatar_path' => $this->avatarPath,
            'disable_gravatar' => $this->disableGravatar,
            'role' => $this->role,
            'is_active' => $this->isActive,
            'email_verified_at' => $this->emailVerifiedAt,
            'failed_login_attempts' => $this->failedLoginAttempts,
            'locked_until' => $this->lockedUntil,
            'custom_alias_expiry_exempt' => $this->customAliasExpiryExempt,
            'rate_limit_exempt' => $this->rateLimitExempt,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    public static function fromRow(array $row): self
    {
        return new self(
            id: isset($row['id']) ? (int) $row['id'] : null,
            username: (string) $row['username'],
            email: (string) $row['email'],
            avatarPath: $row['avatar_path'] ?? null,
            disableGravatar: (bool) ($row['disable_gravatar'] ?? false),
            passwordHash: (string) $row['password_hash'],
            role: (string) ($row['role'] ?? 'user'),
            isActive: (bool) ($row['is_active'] ?? true),
            emailVerifiedAt: $row['email_verified_at'] ?? null,
            rememberToken: $row['remember_token'] ?? null,
            failedLoginAttempts: (int) ($row['failed_login_attempts'] ?? 0),
            lockedUntil: $row['locked_until'] ?? null,
            customAliasExpiryExempt: (bool) ($row['custom_alias_expiry_exempt'] ?? false),
            rateLimitExempt: (bool) ($row['rate_limit_exempt'] ?? false),
            createdAt: $row['created_at'] ?? null,
            updatedAt: $row['updated_at'] ?? null,
        );
    }
}
