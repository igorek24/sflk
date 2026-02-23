<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Domain\Repository\DomainRepository;
use PDO;

/**
 * Reads site settings from the database with env-based fallback.
 */
final class SiteSettingsReader
{
    /** @var array<string, string|null>|null Cached DB settings (loaded once per request). */
    private ?array $cache = null;

    /** @var array<int, string> Cached domain URLs keyed by ID. */
    private array $domainCache = [];

    /**
     * @param PDO                  $pdo              The database connection.
     * @param array<string, mixed> $settings         Application settings from config.
     * @param DomainRepository     $domainRepository The domain persistence layer.
     */
    public function __construct(
        private readonly PDO $pdo,
        private readonly array $settings,
        private readonly DomainRepository $domainRepository,
    ) {}

    /**
     * Get a single value from the site_settings table.
     */
    public function get(string $dbKey): ?string
    {
        $all = $this->loadAll();

        return $all[$dbKey] ?? null;
    }

    public function getAppName(): string
    {
        return $this->get('site_name') ?? ($this->settings['app']['name'] ?? 'Snip');
    }

    public function getAppUrl(): string
    {
        return rtrim(
            $this->get('app_url') ?? ($this->settings['app']['url'] ?? ''),
            '/',
        );
    }

    public function getUrlMode(): string
    {
        return $this->get('app_url_mode') ?? ($this->settings['app']['url_mode'] ?? 'ROOT');
    }

    public function getShortPrefix(): string
    {
        return $this->get('app_short_prefix') ?? ($this->settings['app']['short_prefix'] ?? '/s');
    }

    /**
     * Build the full short URL for a given code, respecting url_mode.
     *
     * If a domainId is provided, the domain URL from that record is used.
     * Otherwise falls back to the default domain, then to getAppUrl().
     */
    public function buildShortUrl(string $code, ?int $domainId = null): string
    {
        $baseUrl = $this->resolveDomainBaseUrl($domainId);

        if ($this->getUrlMode() === 'PREFIX') {
            return $baseUrl . $this->getShortPrefix() . '/' . $code;
        }

        return $baseUrl . '/' . $code;
    }

    /**
     * Resolve the base URL for a given domain ID.
     *
     * Priority: specific domain > default domain > app_url setting.
     */
    private function resolveDomainBaseUrl(?int $domainId): string
    {
        // Try specific domain
        if ($domainId !== null) {
            if (isset($this->domainCache[$domainId])) {
                return $this->domainCache[$domainId];
            }

            $domain = $this->domainRepository->findById($domainId);

            if ($domain !== null) {
                $url = rtrim($domain->domain, '/');
                $this->domainCache[$domainId] = $url;

                return $url;
            }
        }

        // Try default domain
        $default = $this->domainRepository->findDefault();

        if ($default !== null) {
            return rtrim($default->domain, '/');
        }

        // Final fallback
        return $this->getAppUrl();
    }

    /**
     * Load all site_settings rows into a key-value cache.
     *
     * @return array<string, string>
     */
    private function loadAll(): array
    {
        if ($this->cache === null) {
            $stmt = $this->pdo->query('SELECT `key`, `value` FROM site_settings');
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $this->cache = [];
            foreach ($rows as $row) {
                $this->cache[$row['key']] = $row['value'];
            }
        }

        return $this->cache;
    }
}
