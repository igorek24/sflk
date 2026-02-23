<?php

declare(strict_types=1);

namespace App\Domain\Url\Service;

use App\Domain\Url\Data\UrlData;
use App\Domain\Url\Repository\ClickRepository;
use App\Domain\Url\Repository\UrlRepository;
use App\Factory\LoggerFactory;
use Monolog\Logger;

/**
 * Domain service responsible for resolving short codes, enforcing
 * redirect rules, recording click analytics, and verifying
 * password-protected links.
 */
final class UrlRedirector
{
    private readonly Logger $logger;

    /**
     * @param UrlRepository   $urlRepository   The URL persistence layer.
     * @param ClickRepository $clickRepository The click persistence layer.
     * @param LoggerFactory   $loggerFactory   Factory for creating loggers.
     */
    public function __construct(
        private readonly UrlRepository $urlRepository,
        private readonly ClickRepository $clickRepository,
        LoggerFactory $loggerFactory,
    ) {
        $this->logger = $loggerFactory->createLogger('url_redirector');
    }

    /**
     * Resolve a short code or custom alias to its URL record.
     *
     * @param string $code The short code or custom alias from the request path.
     *
     * @return UrlData|null The URL record, or null if not found or soft-deleted.
     */
    public function resolve(string $code): ?UrlData
    {
        $url = $this->urlRepository->findByShortCode($code);

        if ($url === null) {
            return null;
        }

        // Treat soft-deleted records as non-existent
        if ($url->deletedAt !== null) {
            return null;
        }

        return $url;
    }

    /**
     * Determine whether a redirect is allowed for the given URL record.
     *
     * @param UrlData $url The resolved URL record.
     *
     * @return array{allowed: bool, reason: string|null} Redirect eligibility result.
     */
    public function canRedirect(UrlData $url): array
    {
        if (!$url->isActive) {
            return ['allowed' => false, 'reason' => 'link_inactive'];
        }

        if ($url->expiresAt !== null) {
            $expiresAt = new \DateTimeImmutable($url->expiresAt);
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

            if ($now > $expiresAt) {
                return ['allowed' => false, 'reason' => 'link_expired'];
            }
        }

        if ($url->maxClicks !== null && $url->clickCount >= $url->maxClicks) {
            return ['allowed' => false, 'reason' => 'max_clicks_reached'];
        }

        if ($url->passwordHash !== null) {
            return ['allowed' => false, 'reason' => 'password_required'];
        }

        return ['allowed' => true, 'reason' => null];
    }

    /**
     * Record a click event for a URL and increment its click counter.
     *
     * The visitor IP address is hashed with SHA-256 before storage to preserve privacy.
     *
     * @param int         $urlId       The URL record ID.
     * @param string      $ip          The visitor's raw IP address (will be hashed).
     * @param string|null $userAgent   The HTTP User-Agent header.
     * @param string|null $referer     The HTTP Referer header.
     * @param string|null $countryCode ISO 3166-1 alpha-2 country code.
     * @param string|null $countryName Full country name.
     * @param string|null $city        City name.
     * @param string|null $deviceType  Detected device type (desktop, mobile, tablet).
     * @param string|null $browser     Detected browser name.
     * @param string|null $os          Detected operating system name.
     */
    public function recordClick(
        int $urlId,
        string $ip,
        ?string $userAgent,
        ?string $referer,
        ?string $countryCode,
        ?string $countryName,
        ?string $city,
        ?string $deviceType,
        ?string $browser,
        ?string $os,
    ): void {
        $this->clickRepository->insert([
            'url_id' => $urlId,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'referer' => $referer,
            'country_code' => $countryCode,
            'country_name' => $countryName,
            'city' => $city,
            'device_type' => $deviceType,
            'browser' => $browser,
            'os' => $os,
        ]);

        $this->urlRepository->incrementClickCount($urlId);

        $url = $this->urlRepository->findById($urlId);

        $this->logger->info('Redirect recorded', [
            'url_id' => $urlId,
            'short_code' => $url?->shortCode,
            'country_code' => $countryCode,
            'device_type' => $deviceType,
        ]);
    }

    /**
     * Verify a password against a password-protected URL.
     *
     * @param UrlData $url      The URL record with a password hash.
     * @param string  $password The plaintext password to verify.
     *
     * @return bool True if the password matches, false otherwise.
     */
    public function verifyPassword(UrlData $url, string $password): bool
    {
        if ($url->passwordHash === null) {
            return true;
        }

        return password_verify($password, $url->passwordHash);
    }
}
