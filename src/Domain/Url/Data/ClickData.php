<?php

declare(strict_types=1);

namespace App\Domain\Url\Data;

/**
 * Immutable data transfer object representing a single click event.
 */
final readonly class ClickData
{
    /**
     * @param int|null    $id          The primary key.
     * @param int         $urlId       The related URL record ID.
     * @param string      $ipAddress   The visitor's IP address.
     * @param string|null $userAgent   The raw User-Agent header.
     * @param string|null $referer     The HTTP Referer header.
     * @param string|null $countryCode ISO 3166-1 alpha-2 country code from GeoIP.
     * @param string|null $countryName Full country name from GeoIP.
     * @param string|null $city        City name from GeoIP.
     * @param string|null $deviceType  Detected device type (desktop, mobile, tablet).
     * @param string|null $browser     Detected browser name.
     * @param string|null $os          Detected operating system.
     * @param string|null $clickedAt   Timestamp when the click occurred.
     */
    public function __construct(
        public ?int $id,
        public int $urlId,
        public string $ipAddress,
        public ?string $userAgent,
        public ?string $referer,
        public ?string $countryCode,
        public ?string $countryName,
        public ?string $city,
        public ?string $deviceType,
        public ?string $browser,
        public ?string $os,
        public ?string $clickedAt,
    ) {
    }

    /**
     * Create an instance from a database row with snake_case keys.
     *
     * @param array<string, mixed> $row The associative row returned by PDO.
     *
     * @return self
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: isset($row['id']) ? (int) $row['id'] : null,
            urlId: (int) $row['url_id'],
            ipAddress: (string) $row['ip_address'],
            userAgent: $row['user_agent'] ?? null,
            referer: $row['referer'] ?? null,
            countryCode: $row['country_code'] ?? null,
            countryName: $row['country_name'] ?? null,
            city: $row['city'] ?? null,
            deviceType: $row['device_type'] ?? null,
            browser: $row['browser'] ?? null,
            os: $row['os'] ?? null,
            clickedAt: $row['clicked_at'] ?? null,
        );
    }
}
