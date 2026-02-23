<?php

declare(strict_types=1);

namespace App\Domain\ApiKey\Repository;

use App\Domain\ApiKey\Data\ApiKeyData;
use PDO;

/**
 * Repository for API key CRUD operations and rate-limiting helpers.
 *
 * Every query uses PDO prepared statements to prevent SQL injection.
 */
final class ApiKeyRepository
{
    /**
     * @param PDO $pdo The database connection.
     */
    public function __construct(
        private readonly PDO $pdo,
    ) {
    }

    /**
     * Find an API key by primary key.
     *
     * @param int $id The API key ID.
     *
     * @return ApiKeyData|null The API key data or null if not found.
     */
    public function findById(int $id): ?ApiKeyData
    {
        $stmt = $this->pdo->prepare('SELECT * FROM api_keys WHERE id = :id');
        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? ApiKeyData::fromRow($row) : null;
    }

    /**
     * Find an API key by its SHA-256 hash.
     *
     * @param string $hash The key hash to look up.
     *
     * @return ApiKeyData|null The API key data or null if not found.
     */
    public function findByKeyHash(string $hash): ?ApiKeyData
    {
        $stmt = $this->pdo->prepare('SELECT * FROM api_keys WHERE key_hash = :hash');
        $stmt->execute(['hash' => $hash]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? ApiKeyData::fromRow($row) : null;
    }

    /**
     * Find all API keys belonging to a user.
     *
     * @param int $userId The owning user ID.
     *
     * @return ApiKeyData[] List of API key records.
     */
    public function findByUserId(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM api_keys WHERE user_id = :user_id ORDER BY created_at DESC',
        );
        $stmt->execute(['user_id' => $userId]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(ApiKeyData::fromRow(...), $rows);
    }

    /**
     * Insert a new API key record.
     *
     * @param array<string, mixed> $data Column-value pairs to insert.
     *
     * @return int The last inserted ID.
     */
    public function insert(array $data): int
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_map(static fn(string $col): string => ":{$col}", array_keys($data)));

        $sql = "INSERT INTO api_keys ({$columns}) VALUES ({$placeholders})";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Permanently delete an API key record.
     *
     * @param int $id The API key ID.
     */
    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM api_keys WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * Update the last_used_at timestamp to the current time.
     *
     * @param int $id The API key ID.
     */
    public function updateLastUsed(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE api_keys SET last_used_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * Increment the daily request counter and update the date if it has rolled over.
     *
     * @param int $id The API key ID.
     */
    public function incrementRequestCount(int $id): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE api_keys
             SET requests_today = CASE
                 WHEN requests_today_date = CURDATE() THEN requests_today + 1
                 ELSE 1
             END,
             requests_today_date = CURDATE()
             WHERE id = :id',
        );
        $stmt->execute(['id' => $id]);
    }

    /**
     * Reset all daily request counters (intended to run via a scheduled task).
     */
    public function resetDailyCounters(): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE api_keys SET requests_today = 0, requests_today_date = NULL WHERE requests_today > 0',
        );
        $stmt->execute();
    }

    /**
     * Deactivate an API key (set is_active = 0).
     *
     * @param int $id The API key ID.
     */
    public function deactivate(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE api_keys SET is_active = 0, revoked_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * Find all API keys with optional search and user filter, joined with users for owner info.
     *
     * @param int         $limit  Max rows to return.
     * @param int         $offset Row offset for pagination.
     * @param string|null $search Search term matched against key name or username.
     * @param int|null    $userId Filter by specific user.
     *
     * @return array<int, array<string, mixed>> Rows with owner_username included.
     */
    public function findAll(int $limit, int $offset, ?string $search = null, ?int $userId = null): array
    {
        $sql = 'SELECT ak.*, u.username AS owner_username
                FROM api_keys ak
                JOIN users u ON ak.user_id = u.id';

        $conditions = [];
        $params = [];

        if ($search !== null && $search !== '') {
            $conditions[] = '(ak.name LIKE :search_name OR u.username LIKE :search_user)';
            $params['search_name'] = '%' . $search . '%';
            $params['search_user'] = '%' . $search . '%';
        }

        if ($userId !== null) {
            $conditions[] = 'ak.user_id = :user_id';
            $params['user_id'] = $userId;
        }

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY ak.created_at DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Count all API keys with optional search and user filter.
     *
     * @param string|null $search Search term matched against key name or username.
     * @param int|null    $userId Filter by specific user.
     *
     * @return int The total count.
     */
    public function countAll(?string $search = null, ?int $userId = null): int
    {
        $sql = 'SELECT COUNT(*)
                FROM api_keys ak
                JOIN users u ON ak.user_id = u.id';

        $conditions = [];
        $params = [];

        if ($search !== null && $search !== '') {
            $conditions[] = '(ak.name LIKE :search_name OR u.username LIKE :search_user)';
            $params['search_name'] = '%' . $search . '%';
            $params['search_user'] = '%' . $search . '%';
        }

        if ($userId !== null) {
            $conditions[] = 'ak.user_id = :user_id';
            $params['user_id'] = $userId;
        }

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Count total active API keys platform-wide.
     *
     * @return int The active key count.
     */
    public function countActiveKeys(): int
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) FROM api_keys WHERE is_active = 1');

        return (int) $stmt->fetchColumn();
    }

    /**
     * Sum all requests_today across keys where the date matches today.
     *
     * @return int Total requests today.
     */
    public function getTotalRequestsToday(): int
    {
        $stmt = $this->pdo->query(
            'SELECT COALESCE(SUM(requests_today), 0) FROM api_keys WHERE requests_today_date = CURDATE()',
        );

        return (int) $stmt->fetchColumn();
    }

    /**
     * Count active API keys for a specific user.
     *
     * @param int $userId The user ID.
     *
     * @return int The active key count for the user.
     */
    public function countActiveKeysByUser(int $userId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM api_keys WHERE user_id = :user_id AND is_active = 1',
        );
        $stmt->execute(['user_id' => $userId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Sum today's requests for a specific user's keys.
     *
     * @param int $userId The user ID.
     *
     * @return int Total requests today for the user.
     */
    public function getUserRequestsToday(int $userId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(SUM(requests_today), 0) FROM api_keys WHERE user_id = :user_id AND requests_today_date = CURDATE()',
        );
        $stmt->execute(['user_id' => $userId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Delete revoked API keys older than the given number of days.
     *
     * @param int $days Number of days after revocation to purge.
     *
     * @return int The number of keys deleted.
     */
    public function purgeRevokedOlderThan(int $days): int
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM api_keys
             WHERE is_active = 0
             AND revoked_at IS NOT NULL
             AND revoked_at < DATE_SUB(NOW(), INTERVAL :days DAY)',
        );
        $stmt->execute(['days' => $days]);

        return $stmt->rowCount();
    }
}
