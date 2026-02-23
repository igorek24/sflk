<?php

declare(strict_types=1);

namespace App\Domain\ApiKey\Data;

/**
 * Immutable data transfer object representing an API key record.
 */
final readonly class ApiKeyData
{
    /**
     * @param int|null    $id               The primary key.
     * @param int         $userId           The owning user ID.
     * @param string      $keyHash          SHA-256 hash of the full API key.
     * @param string      $keyPrefix        First characters of the key for identification.
     * @param string      $name             A human-readable label for the key.
     * @param string|null $lastUsedAt       Timestamp of last API request with this key.
     * @param string|null $expiresAt        Optional expiration timestamp.
     * @param bool        $isActive         Whether the key is currently usable.
     * @param string|null $revokedAt        Timestamp when the key was revoked.
     * @param int         $requestsToday    Number of requests made today.
     * @param string|null $requestsTodayDate The date (Y-m-d) the daily counter applies to.
     * @param string|null $createdAt        Row creation timestamp.
     */
    public function __construct(
        public ?int $id,
        public int $userId,
        public string $keyHash,
        public string $keyPrefix,
        public string $name,
        public ?string $lastUsedAt,
        public ?string $expiresAt,
        public bool $isActive,
        public ?string $revokedAt,
        public int $requestsToday,
        public ?string $requestsTodayDate,
        public ?string $createdAt,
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
            'user_id' => $this->userId,
            'key_hash' => $this->keyHash,
            'key_prefix' => $this->keyPrefix,
            'name' => $this->name,
            'last_used_at' => $this->lastUsedAt,
            'expires_at' => $this->expiresAt,
            'is_active' => $this->isActive,
            'revoked_at' => $this->revokedAt,
            'requests_today' => $this->requestsToday,
            'created_at' => $this->createdAt,
        ];
    }

    public static function fromRow(array $row): self
    {
        return new self(
            id: isset($row['id']) ? (int) $row['id'] : null,
            userId: (int) $row['user_id'],
            keyHash: (string) $row['key_hash'],
            keyPrefix: (string) $row['key_prefix'],
            name: (string) $row['name'],
            lastUsedAt: $row['last_used_at'] ?? null,
            expiresAt: $row['expires_at'] ?? null,
            isActive: (bool) ($row['is_active'] ?? true),
            revokedAt: $row['revoked_at'] ?? null,
            requestsToday: (int) ($row['requests_today'] ?? 0),
            requestsTodayDate: $row['requests_today_date'] ?? null,
            createdAt: $row['created_at'] ?? null,
        );
    }
}
