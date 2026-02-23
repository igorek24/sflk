<?php

declare(strict_types=1);

namespace App\Domain\Url\Data;

/**
 * Immutable data transfer object representing a shortened URL record.
 */
final readonly class UrlData
{
    /**
     * @param int|null    $id           The primary key.
     * @param int|null    $userId       The owning user ID (null for anonymous links).
     * @param int|null    $domainId     The domain ID for this short link.
     * @param string      $originalUrl  The destination URL.
     * @param string      $shortCode    The generated short code.
     * @param string|null $customAlias  An optional custom alias chosen by the user.
     * @param string|null $title        An optional human-readable title.
     * @param string|null $notes        Internal notes visible only to the link owner.
     * @param string|null $passwordHash A bcrypt hash when the link is password-protected.
     * @param string|null $expiresAt    Expiration timestamp (Y-m-d H:i:s).
     * @param bool        $isActive     Whether the link is currently enabled.
     * @param int|null    $maxClicks    Optional click cap after which the link is disabled.
     * @param int         $clickCount   Total recorded clicks.
     * @param string|null $createdAt    Row creation timestamp.
     * @param string|null $updatedAt    Row last-update timestamp.
     * @param string|null $deletedAt    Soft-delete timestamp.
     */
    public function __construct(
        public ?int $id,
        public ?int $userId,
        public ?int $domainId,
        public string $originalUrl,
        public string $shortCode,
        public ?string $customAlias,
        public ?string $title,
        public ?string $notes,
        public ?string $passwordHash,
        public ?string $expiresAt,
        public bool $isActive,
        public ?int $maxClicks,
        public int $clickCount,
        public ?string $createdAt,
        public ?string $updatedAt,
        public ?string $deletedAt,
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
            'domain_id' => $this->domainId,
            'original_url' => $this->originalUrl,
            'short_code' => $this->shortCode,
            'custom_alias' => $this->customAlias,
            'title' => $this->title,
            'notes' => $this->notes,
            'password_hash' => $this->passwordHash,
            'expires_at' => $this->expiresAt,
            'is_active' => $this->isActive,
            'max_clicks' => $this->maxClicks,
            'click_count' => $this->clickCount,
            'clicks' => $this->clickCount,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'deleted_at' => $this->deletedAt,
        ];
    }

    public static function fromRow(array $row): self
    {
        return new self(
            id: isset($row['id']) ? (int) $row['id'] : null,
            userId: isset($row['user_id']) ? (int) $row['user_id'] : null,
            domainId: isset($row['domain_id']) ? (int) $row['domain_id'] : null,
            originalUrl: (string) $row['original_url'],
            shortCode: (string) $row['short_code'],
            customAlias: $row['custom_alias'] ?? null,
            title: $row['title'] ?? null,
            notes: $row['notes'] ?? null,
            passwordHash: $row['password_hash'] ?? null,
            expiresAt: $row['expires_at'] ?? null,
            isActive: (bool) ($row['is_active'] ?? true),
            maxClicks: isset($row['max_clicks']) ? (int) $row['max_clicks'] : null,
            clickCount: (int) ($row['click_count'] ?? 0),
            createdAt: $row['created_at'] ?? null,
            updatedAt: $row['updated_at'] ?? null,
            deletedAt: $row['deleted_at'] ?? null,
        );
    }
}
