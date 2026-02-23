<?php

declare(strict_types=1);

namespace App\Domain\Url\Service;

use App\Domain\Url\Data\UrlData;
use App\Domain\Url\Repository\UrlRepository;
use App\Factory\LoggerFactory;
use App\Support\ValidationException;
use Cake\Validation\Validator;
use Monolog\Logger;
use PDO;

/**
 * Domain service responsible for creating shortened URLs.
 *
 * Handles validation of the original URL, optional custom alias,
 * short-code generation with collision avoidance, and optional
 * password protection.
 */
final class UrlShortener
{
    private readonly Logger $logger;

    /** @var array<string, mixed> */
    private readonly array $appSettings;

    /** @var list<string> */
    private readonly array $reservedCodes;

    /**
     * @param UrlRepository  $urlRepository The URL persistence layer.
     * @param PDO            $pdo           The database connection.
     * @param LoggerFactory  $loggerFactory Factory for creating loggers.
     * @param array<string, mixed> $settings      Full application settings.
     */
    public function __construct(
        private readonly UrlRepository $urlRepository,
        private readonly PDO $pdo,
        LoggerFactory $loggerFactory,
        array $settings,
    ) {
        $this->logger = $loggerFactory->createLogger('url_shortener');
        $this->appSettings = $settings['app'] ?? [];
        $this->reservedCodes = $settings['reserved_codes'] ?? [];
    }

    /**
     * Create a new shortened URL.
     *
     * @param array<string, mixed> $data           Input data containing at minimum 'original_url'.
     * @param int|null             $userId         The authenticated user ID, or null for anonymous.
     * @param string|null          $userRole       The user's role (e.g. 'admin', 'user'), or null for anonymous.
     * @param bool                 $expiryExempt   Whether the user is exempt from forced custom alias expiry.
     *
     * @return UrlData The persisted URL record.
     *
     * @throws ValidationException  When input validation fails.
     * @throws \RuntimeException    When short-code generation is exhausted.
     */
    public function createShortUrl(array $data, ?int $userId = null, ?string $userRole = null, bool $expiryExempt = false): UrlData
    {
        $this->validateCreateData($data);

        $shortCode = $this->generateShortCode();

        $customAlias = isset($data['custom_alias']) && $data['custom_alias'] !== ''
            ? $data['custom_alias']
            : null;

        if ($customAlias !== null) {
            $this->validateCustomAlias($customAlias);
        }

        $passwordHash = null;
        if (isset($data['password']) && $data['password'] !== '') {
            $passwordHash = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        }

        $expiresAt = $data['expires_at'] ?? null;
        if ($expiresAt === '') {
            $expiresAt = null;
        }

        // Anonymous links: enforce automatic expiry from admin settings
        if ($userId === null && $expiresAt === null) {
            $expiryDays = $this->getAnonymousLinkExpiryDays();
            $expiresAt = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))
                ->modify("+{$expiryDays} days")
                ->format('Y-m-d H:i:s');
        }

        // Custom alias links: enforce expiry if admin setting is enabled (skip for admins and exempt users)
        $isExemptFromAliasExpiry = $userRole === 'admin' || $expiryExempt;
        if ($customAlias !== null && $expiresAt === null && !$isExemptFromAliasExpiry) {
            $aliasExpiry = $this->getCustomAliasExpiryDays();
            if ($aliasExpiry !== null) {
                $expiresAt = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))
                    ->modify("+{$aliasExpiry} days")
                    ->format('Y-m-d H:i:s');
            }
        }

        $maxClicks = $data['max_clicks'] ?? null;
        if ($maxClicks === '' || $maxClicks === null) {
            $maxClicks = null;
        } else {
            $maxClicks = (int) $maxClicks;
        }

        $domainId = isset($data['domain_id']) && $data['domain_id'] !== '' && $data['domain_id'] !== null
            ? (int) $data['domain_id']
            : null;

        $row = [
            'user_id' => $userId,
            'domain_id' => $domainId,
            'original_url' => $data['original_url'],
            'short_code' => $shortCode,
            'custom_alias' => $customAlias,
            'title' => ($data['title'] ?? '') !== '' ? $data['title'] : null,
            'notes' => ($data['notes'] ?? '') !== '' ? $data['notes'] : null,
            'password_hash' => $passwordHash,
            'expires_at' => $expiresAt,
            'is_active' => 1,
            'max_clicks' => $maxClicks,
        ];

        $urlId = $this->urlRepository->insert($row);
        $urlData = $this->urlRepository->findById($urlId);

        $this->logger->info('Short link created', [
            'url_id' => $urlData->id,
            'short_code' => $urlData->shortCode,
            'user_id' => $userId,
            'has_expiry' => $urlData->expiresAt !== null,
            'has_password' => $urlData->passwordHash !== null,
            'has_custom_alias' => $urlData->customAlias !== null,
        ]);

        return $urlData;
    }

    /**
     * Generate a unique, URL-safe short code using Base62 encoding.
     *
     * Retries up to 5 times on collision before throwing an exception.
     *
     * @param int $length Desired code length; 0 means use the configured default.
     *
     * @return string The unique short code.
     *
     * @throws \RuntimeException When a unique code cannot be generated after retries.
     */
    public function generateShortCode(int $length = 0): string
    {
        if ($length === 0) {
            $length = (int) ($this->appSettings['short_code_length'] ?? 6);
        }

        $maxAttempts = 5;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $bytes = random_bytes(32);
            $encoded = base62_encode($bytes);
            $code = substr($encoded, 0, $length);

            if (in_array($code, $this->reservedCodes, true)) {
                $this->logger->warning('Generated short code collided with reserved code', [
                    'code' => $code,
                    'attempt' => $attempt,
                ]);
                continue;
            }

            if (!$this->urlRepository->shortCodeExists($code)) {
                return $code;
            }

            $this->logger->warning('Short code collision detected, retrying', [
                'code' => $code,
                'attempt' => $attempt,
            ]);
        }

        throw new \RuntimeException(
            sprintf('Unable to generate a unique short code after %d attempts', $maxAttempts),
        );
    }

    /**
     * Validate the input data for URL creation.
     *
     * @param array<string, mixed> $data The input data.
     *
     * @throws ValidationException When validation fails.
     */
    private function validateCreateData(array $data): void
    {
        $validator = new Validator();

        $validator
            ->requirePresence('original_url')
            ->notEmptyString('original_url', 'The URL is required.');

        $errors = $validator->validate($data);

        if (!empty($errors)) {
            throw new ValidationException('Validation failed', $errors);
        }

        $url = $data['original_url'];
        $parsed = parse_url($url);
        $scheme = strtolower($parsed['scheme'] ?? '');

        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new ValidationException('Validation failed', [
                'original_url' => ['Only http and https URLs are allowed.'],
            ]);
        }

        // Block dangerous URI schemes that may appear as part of the URL value
        $lowered = strtolower($url);
        if (str_starts_with($lowered, 'javascript:') || str_starts_with($lowered, 'data:')) {
            throw new ValidationException('Validation failed', [
                'original_url' => ['Potentially dangerous URL scheme detected.'],
            ]);
        }
    }

    /**
     * Validate a user-provided custom alias.
     *
     * @param string $alias The custom alias to validate.
     *
     * @throws ValidationException When the alias is invalid or already taken.
     */
    private function validateCustomAlias(string $alias): void
    {
        $length = strlen($alias);

        if ($length < 3 || $length > 50) {
            throw new ValidationException('Validation failed', [
                'custom_alias' => ['Custom alias must be between 3 and 50 characters.'],
            ]);
        }

        if (!preg_match('/^[a-zA-Z0-9\-]+$/', $alias)) {
            throw new ValidationException('Validation failed', [
                'custom_alias' => ['Custom alias may only contain letters, numbers, and hyphens.'],
            ]);
        }

        if (in_array($alias, $this->reservedCodes, true)) {
            throw new ValidationException('Validation failed', [
                'custom_alias' => ['This alias is reserved and cannot be used.'],
            ]);
        }

        if ($this->urlRepository->customAliasExists($alias)) {
            throw new ValidationException('Validation failed', [
                'custom_alias' => ['This custom alias is already in use.'],
            ]);
        }
    }

    /**
     * Read the anonymous link expiry days from site_settings, falling back to 30.
     */
    private function getAnonymousLinkExpiryDays(): int
    {
        $stmt = $this->pdo->prepare('SELECT `value` FROM site_settings WHERE `key` = :k');
        $stmt->execute(['k' => 'anonymous_link_expiry_days']);
        $value = $stmt->fetchColumn();

        return $value !== false && $value !== '' ? max(1, (int) $value) : 30;
    }

    /**
     * Read custom alias expiry days from site_settings if forced expiry is enabled.
     *
     * @return int|null Days until expiry, or null if forced expiry is disabled.
     */
    private function getCustomAliasExpiryDays(): ?int
    {
        $stmt = $this->pdo->prepare('SELECT `value` FROM site_settings WHERE `key` = :k');

        $stmt->execute(['k' => 'force_custom_alias_expiry']);
        $enabled = $stmt->fetchColumn();

        if ($enabled !== '1') {
            return null;
        }

        $stmt->execute(['k' => 'custom_alias_expiry_days']);
        $days = $stmt->fetchColumn();

        return $days !== false && $days !== '' ? max(1, (int) $days) : 90;
    }
}
