<?php

declare(strict_types=1);

namespace App\Domain\Domain\Data;

/**
 * Immutable data transfer object representing a domain record.
 */
final readonly class DomainData
{
    public function __construct(
        public ?int $id,
        public string $domain,
        public bool $isDefault,
        public bool $isActive,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {
    }

    /**
     * Create an instance from a database row with snake_case keys.
     *
     * @param array<string, mixed> $row The associative row returned by PDO.
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: isset($row['id']) ? (int) $row['id'] : null,
            domain: (string) $row['domain'],
            isDefault: (bool) ($row['is_default'] ?? false),
            isActive: (bool) ($row['is_active'] ?? true),
            createdAt: $row['created_at'] ?? null,
            updatedAt: $row['updated_at'] ?? null,
        );
    }

    /**
     * Convert to a snake_case associative array for template rendering.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'domain' => $this->domain,
            'is_default' => $this->isDefault,
            'is_active' => $this->isActive,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}
