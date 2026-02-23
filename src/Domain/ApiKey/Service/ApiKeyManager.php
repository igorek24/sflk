<?php

declare(strict_types=1);

namespace App\Domain\ApiKey\Service;

use App\Domain\ApiKey\Data\ApiKeyData;
use App\Domain\ApiKey\Repository\ApiKeyRepository;
use App\Domain\User\Repository\UserRepository;
use App\Factory\LoggerFactory;
use Monolog\Logger;

/**
 * Domain service responsible for creating, authenticating, revoking,
 * and listing API keys.
 *
 * Raw API key values are shown only at creation time. Only their
 * SHA-256 hashes are persisted; a human-readable prefix is stored
 * for identification purposes.
 */
final class ApiKeyManager
{
    private readonly Logger $logger;

    /**
     * @param ApiKeyRepository $apiKeyRepository The API key persistence layer.
     * @param UserRepository   $userRepository   The user persistence layer.
     * @param LoggerFactory    $loggerFactory    Factory for creating loggers.
     */
    public function __construct(
        private readonly ApiKeyRepository $apiKeyRepository,
        private readonly UserRepository $userRepository,
        LoggerFactory $loggerFactory,
    ) {
        $this->logger = $loggerFactory->createLogger('api_key_manager');
    }

    /**
     * Create a new API key for the given user.
     *
     * The raw key is returned in the response array and is only available
     * at creation time; it is never stored in plaintext.
     *
     * @param int         $userId    The owning user ID.
     * @param string      $name      A human-readable label for the key.
     * @param string|null $expiresAt Optional expiration timestamp (Y-m-d H:i:s).
     *
     * @return array{key: string, data: ApiKeyData} The raw key and the persisted record.
     */
    public function create(int $userId, string $name, ?string $expiresAt = null): array
    {
        $user = $this->userRepository->findById($userId);

        if ($user === null) {
            throw new \RuntimeException('User not found', 404);
        }

        $rawKey = bin2hex(random_bytes(32));
        $keyHash = hash('sha256', $rawKey);
        $keyPrefix = substr($rawKey, 0, 8);

        $id = $this->apiKeyRepository->insert([
            'user_id' => $userId,
            'key_hash' => $keyHash,
            'key_prefix' => $keyPrefix,
            'name' => $name,
            'expires_at' => $expiresAt,
            'is_active' => 1,
        ]);

        $apiKeyData = $this->apiKeyRepository->findById($id);

        $this->logger->info('API key created', [
            'user_id' => $userId,
            'key_prefix' => $keyPrefix,
        ]);

        return [
            'key' => $rawKey,
            'data' => $apiKeyData,
        ];
    }

    /**
     * Authenticate a request by raw API key.
     *
     * Hashes the provided key and looks it up in the database. Returns
     * the key record if it is active and not expired, or null otherwise.
     * Updates usage tracking on successful authentication.
     *
     * @param string $rawKey The raw API key from the request header.
     *
     * @return ApiKeyData|null The API key record, or null if authentication fails.
     */
    public function authenticate(string $rawKey): ?ApiKeyData
    {
        $keyHash = hash('sha256', $rawKey);

        $apiKey = $this->apiKeyRepository->findByKeyHash($keyHash);

        if ($apiKey === null) {
            return null;
        }

        if (!$apiKey->isActive) {
            return null;
        }

        if ($apiKey->expiresAt !== null) {
            $expiresAt = new \DateTimeImmutable($apiKey->expiresAt);
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

            if ($now > $expiresAt) {
                return null;
            }
        }

        $this->apiKeyRepository->updateLastUsed($apiKey->id);
        $this->apiKeyRepository->incrementRequestCount($apiKey->id);

        return $apiKey;
    }

    /**
     * Revoke (deactivate) an API key.
     *
     * Verifies that the key belongs to the specified user before
     * deactivating it.
     *
     * @param int $keyId  The API key record ID.
     * @param int $userId The user who owns the key.
     *
     * @throws \RuntimeException When the key is not found or does not belong to the user.
     */
    public function revoke(int $keyId, int $userId): void
    {
        $apiKey = $this->apiKeyRepository->findById($keyId);

        if ($apiKey === null) {
            throw new \RuntimeException('API key not found', 404);
        }

        if ($apiKey->userId !== $userId) {
            throw new \RuntimeException('Access denied: you do not own this API key', 403);
        }

        $this->apiKeyRepository->deactivate($keyId);

        $this->logger->info('API key revoked', [
            'key_id' => $keyId,
            'user_id' => $userId,
            'key_prefix' => $apiKey->keyPrefix,
        ]);
    }

    /**
     * Permanently delete a revoked API key.
     *
     * Only revoked (inactive) keys can be deleted. Verifies ownership.
     *
     * @param int $keyId  The API key record ID.
     * @param int $userId The user who owns the key.
     *
     * @throws \RuntimeException When the key is not found, not owned, or still active.
     */
    public function delete(int $keyId, int $userId): void
    {
        $apiKey = $this->apiKeyRepository->findById($keyId);

        if ($apiKey === null) {
            throw new \RuntimeException('API key not found', 404);
        }

        if ($apiKey->userId !== $userId) {
            throw new \RuntimeException('Access denied: you do not own this API key', 403);
        }

        if ($apiKey->isActive) {
            throw new \RuntimeException('Cannot delete an active API key. Revoke it first.', 400);
        }

        $this->apiKeyRepository->delete($keyId);

        $this->logger->info('API key deleted', [
            'key_id' => $keyId,
            'user_id' => $userId,
            'key_prefix' => $apiKey->keyPrefix,
        ]);
    }

    /**
     * List all API keys belonging to a user.
     *
     * @param int $userId The user ID.
     *
     * @return list<ApiKeyData> The user's API keys.
     */
    public function listForUser(int $userId): array
    {
        return $this->apiKeyRepository->findByUserId($userId);
    }
}
