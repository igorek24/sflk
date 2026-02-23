<?php

declare(strict_types=1);

namespace App\Domain\Url\Service;

use App\Domain\Url\Data\UrlData;
use App\Domain\Url\Repository\UrlRepository;
use App\Factory\LoggerFactory;
use App\Support\ValidationException;
use Cake\Validation\Validator;
use Monolog\Logger;

/**
 * Domain service responsible for updating existing shortened URLs.
 *
 * Enforces ownership checks and validates changed fields before
 * persisting the update.
 */
final class UrlUpdater
{
    private readonly Logger $logger;

    /**
     * @param UrlRepository $urlRepository The URL persistence layer.
     * @param LoggerFactory $loggerFactory Factory for creating loggers.
     */
    public function __construct(
        private readonly UrlRepository $urlRepository,
        LoggerFactory $loggerFactory,
    ) {
        $this->logger = $loggerFactory->createLogger('url_updater');
    }

    /**
     * Update a shortened URL record.
     *
     * Verifies that the URL belongs to the given user (or that the user is
     * an admin) before applying changes. Validates mutable fields and
     * re-hashes the password if a new one is provided.
     *
     * @param int                  $urlId  The URL record ID to update.
     * @param array<string, mixed> $data   The fields to update.
     * @param int                  $userId The authenticated user performing the update.
     *
     * @return UrlData The updated URL record.
     *
     * @throws ValidationException  When input validation fails.
     * @throws \RuntimeException    When the URL is not found or access is denied.
     */
    public function update(int $urlId, array $data, int $userId): UrlData
    {
        $url = $this->urlRepository->findById($urlId);

        if ($url === null) {
            throw new \RuntimeException('URL not found', 404);
        }

        // Verify ownership: the URL must belong to the user, unless the user is an admin.
        // Admin role check is delegated to the caller via user role; here we check user_id.
        if ($url->userId !== $userId) {
            throw new \RuntimeException('Access denied: you do not own this URL', 403);
        }

        $this->validateUpdateData($data);

        $changedFields = [];
        $updateRow = [];

        if (array_key_exists('original_url', $data) && $data['original_url'] !== $url->originalUrl) {
            $this->validateUrl($data['original_url']);
            $updateRow['original_url'] = $data['original_url'];
            $changedFields[] = 'original_url';
        }

        if (array_key_exists('title', $data)) {
            $updateRow['title'] = ($data['title'] ?? '') !== '' ? $data['title'] : null;
            $changedFields[] = 'title';
        }

        if (array_key_exists('is_active', $data)) {
            $updateRow['is_active'] = (int) (bool) $data['is_active'];
            $changedFields[] = 'is_active';
        }

        if (array_key_exists('expires_at', $data)) {
            $updateRow['expires_at'] = ($data['expires_at'] ?? '') !== '' ? $data['expires_at'] : null;
            $changedFields[] = 'expires_at';
        }

        if (array_key_exists('max_clicks', $data)) {
            $maxClicks = $data['max_clicks'] ?? null;
            $updateRow['max_clicks'] = ($maxClicks !== '' && $maxClicks !== null) ? (int) $maxClicks : null;
            $changedFields[] = 'max_clicks';
        }

        if (array_key_exists('password', $data) && $data['password'] !== '' && $data['password'] !== null) {
            $updateRow['password_hash'] = password_hash(
                $data['password'],
                PASSWORD_BCRYPT,
                ['cost' => 12],
            );
            $changedFields[] = 'password';
        }

        if (array_key_exists('notes', $data)) {
            $updateRow['notes'] = ($data['notes'] ?? '') !== '' ? $data['notes'] : null;
            $changedFields[] = 'notes';
        }

        if (empty($updateRow)) {
            return $url;
        }

        $this->urlRepository->update($urlId, $updateRow);

        $this->logger->info('Short link updated', [
            'url_id' => $urlId,
            'changed_fields' => $changedFields,
        ]);

        return $this->urlRepository->findById($urlId);
    }

    /**
     * Validate the mutable fields provided for an update.
     *
     * @param array<string, mixed> $data The update data.
     *
     * @throws ValidationException When validation fails.
     */
    private function validateUpdateData(array $data): void
    {
        $validator = new Validator();

        if (array_key_exists('original_url', $data)) {
            $validator->notEmptyString('original_url', 'The URL must not be empty.');
        }

        $errors = $validator->validate($data);

        if (!empty($errors)) {
            throw new ValidationException('Validation failed', $errors);
        }
    }

    /**
     * Validate that a URL uses http or https scheme and is not a dangerous URI.
     *
     * @param string $url The URL to validate.
     *
     * @throws ValidationException When the URL is invalid.
     */
    private function validateUrl(string $url): void
    {
        $parsed = parse_url($url);
        $scheme = strtolower($parsed['scheme'] ?? '');

        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new ValidationException('Validation failed', [
                'original_url' => ['Only http and https URLs are allowed.'],
            ]);
        }

        $lowered = strtolower($url);
        if (str_starts_with($lowered, 'javascript:') || str_starts_with($lowered, 'data:')) {
            throw new ValidationException('Validation failed', [
                'original_url' => ['Potentially dangerous URL scheme detected.'],
            ]);
        }
    }
}
