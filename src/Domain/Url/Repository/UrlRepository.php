<?php

declare(strict_types=1);

namespace App\Domain\Url\Repository;

use App\Domain\Url\Data\UrlData;
use PDO;

/**
 * Repository for URL CRUD operations and aggregate queries.
 *
 * Every query uses PDO prepared statements to prevent SQL injection.
 */
final class UrlRepository
{
    /**
     * @param PDO $pdo The database connection.
     */
    public function __construct(
        private readonly PDO $pdo,
    ) {
    }

    /**
     * Find a URL record by its primary key.
     *
     * @param int $id The URL ID.
     *
     * @return UrlData|null The URL data or null if not found.
     */
    public function findById(int $id): ?UrlData
    {
        $stmt = $this->pdo->prepare('SELECT * FROM urls WHERE id = :id');
        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? UrlData::fromRow($row) : null;
    }

    /**
     * Find a URL by its short code or custom alias (excluding soft-deleted records).
     *
     * @param string $code The short code or custom alias to look up.
     *
     * @return UrlData|null The URL data or null if not found.
     */
    public function findByShortCode(string $code): ?UrlData
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM urls
             WHERE (short_code = :code1 OR custom_alias = :code2)
               AND deleted_at IS NULL
             LIMIT 1',
        );
        $stmt->execute(['code1' => $code, 'code2' => $code]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? UrlData::fromRow($row) : null;
    }

    /**
     * List URLs belonging to a user with optional filtering, searching and sorting.
     *
     * @param int         $userId    The owning user ID.
     * @param int         $limit     Maximum rows to return.
     * @param int         $offset    Number of rows to skip.
     * @param string|null $search    Optional search term matched against original_url, short_code, custom_alias and title.
     * @param string|null $status    Optional status filter: "active", "expired", or "disabled".
     * @param string|null $sort      Column to sort by (created_at, click_count, original_url, title).
     * @param string      $direction Sort direction (ASC or DESC).
     *
     * @return UrlData[] List of matching URL records.
     */
    public function findByUserId(
        int $userId,
        int $limit = 20,
        int $offset = 0,
        ?string $search = null,
        ?string $status = null,
        ?string $sort = 'created_at',
        string $direction = 'DESC',
    ): array {
        $where = 'WHERE user_id = :user_id AND deleted_at IS NULL';
        $params = ['user_id' => $userId];

        $where = $this->applySearchCondition($where, $params, $search);
        $where = $this->applyStatusCondition($where, $params, $status);

        $orderBy = $this->buildOrderBy($sort, $direction);

        $sql = "SELECT * FROM urls {$where} {$orderBy} LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(UrlData::fromRow(...), $rows);
    }

    /**
     * Count URLs belonging to a user with optional filtering.
     *
     * @param int         $userId The owning user ID.
     * @param string|null $search Optional search term.
     * @param string|null $status Optional status filter.
     *
     * @return int The total count.
     */
    public function countByUserId(int $userId, ?string $search = null, ?string $status = null): int
    {
        $where = 'WHERE user_id = :user_id AND deleted_at IS NULL';
        $params = ['user_id' => $userId];

        $where = $this->applySearchCondition($where, $params, $search);
        $where = $this->applyStatusCondition($where, $params, $status);

        $sql = "SELECT COUNT(*) FROM urls {$where}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Insert a new URL record.
     *
     * @param array<string, mixed> $data Column-value pairs to insert.
     *
     * @return int The last inserted ID.
     */
    public function insert(array $data): int
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_map(static fn(string $col): string => ":{$col}", array_keys($data)));

        $sql = "INSERT INTO urls ({$columns}) VALUES ({$placeholders})";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update an existing URL record.
     *
     * @param int                  $id   The URL ID.
     * @param array<string, mixed> $data Column-value pairs to update.
     */
    public function update(int $id, array $data): void
    {
        $sets = implode(', ', array_map(static fn(string $col): string => "{$col} = :{$col}", array_keys($data)));

        $sql = "UPDATE urls SET {$sets} WHERE id = :id";

        $data['id'] = $id;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($data);
    }

    /**
     * Soft-delete a URL record by setting its deleted_at timestamp.
     *
     * @param int $id The URL ID.
     */
    public function softDelete(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE urls SET deleted_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * Check whether a short code or custom alias already exists (excluding soft-deleted).
     *
     * @param string $code The short code to check.
     *
     * @return bool True if the code is already in use.
     */
    /**
     * Check whether a custom alias already exists (excluding soft-deleted).
     *
     * @param string $alias The custom alias to check.
     *
     * @return bool True if the alias is already in use.
     */
    public function customAliasExists(string $alias): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM urls WHERE custom_alias = :alias',
        );
        $stmt->execute(['alias' => $alias]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function shortCodeExists(string $code): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM urls
             WHERE (short_code = :code1 OR custom_alias = :code2)',
        );
        $stmt->execute(['code1' => $code, 'code2' => $code]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Increment the click counter for a URL by one.
     *
     * @param int $id The URL ID.
     */
    public function incrementClickCount(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE urls SET click_count = click_count + 1 WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * Get the top-performing links for a user ordered by click count.
     *
     * @param int $userId The owning user ID.
     * @param int $limit  Maximum number of links to return.
     *
     * @return array<int, array<string, mixed>> Top links sorted by click_count descending, with domain_name.
     */
    public function getTopLinks(int $userId, int $limit = 5): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.*, d.domain AS domain_name
             FROM urls u
             LEFT JOIN domains d ON u.domain_id = d.id
             WHERE u.user_id = :user_id AND u.deleted_at IS NULL
             ORDER BY u.click_count DESC
             LIMIT :limit',
        );
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get URL counts grouped by status (active, expired, disabled) for a user.
     *
     * @param int $userId The owning user ID.
     *
     * @return array{active: int, expired: int, disabled: int} Counts by status.
     */
    public function countByUserGroupedByStatus(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                SUM(CASE WHEN is_active = 1 AND (expires_at IS NULL OR expires_at > NOW()) THEN 1 ELSE 0 END) AS active,
                SUM(CASE WHEN expires_at IS NOT NULL AND expires_at <= NOW() THEN 1 ELSE 0 END) AS expired,
                SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) AS disabled
             FROM urls
             WHERE user_id = :user_id AND deleted_at IS NULL',
        );
        $stmt->execute(['user_id' => $userId]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'active' => (int) ($row['active'] ?? 0),
            'expired' => (int) ($row['expired'] ?? 0),
            'disabled' => (int) ($row['disabled'] ?? 0),
        ];
    }

    /**
     * Get all links that are marked active but have passed their expiration date.
     *
     * @return UrlData[] Expired but still-active URL records.
     */
    public function getExpiredActiveLinks(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM urls
             WHERE is_active = 1
               AND expires_at IS NOT NULL
               AND expires_at < NOW()
               AND deleted_at IS NULL',
        );
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(UrlData::fromRow(...), $rows);
    }

    /**
     * Get IDs of soft-deleted records older than the specified number of days.
     *
     * @param int $days Number of days after which soft-deleted records are considered old.
     *
     * @return int[] List of URL IDs eligible for permanent deletion.
     */
    public function getOldSoftDeletedIds(int $days = 30): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id FROM urls
             WHERE deleted_at IS NOT NULL
               AND deleted_at < DATE_SUB(NOW(), INTERVAL :days DAY)',
        );
        $stmt->bindValue('days', $days, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Append a LIKE-based search condition to the WHERE clause.
     *
     * @param string               $where  Current WHERE clause.
     * @param array<string, mixed> $params Current bound parameters (modified by reference).
     * @param string|null          $search The search term.
     *
     * @return string The updated WHERE clause.
     */
    private function applySearchCondition(string $where, array &$params, ?string $search): string
    {
        if ($search !== null && $search !== '') {
            $where .= ' AND (original_url LIKE :search1 OR short_code LIKE :search2 OR custom_alias LIKE :search3 OR title LIKE :search4)';
            $params['search1'] = "%{$search}%";
            $params['search2'] = "%{$search}%";
            $params['search3'] = "%{$search}%";
            $params['search4'] = "%{$search}%";
        }

        return $where;
    }

    /**
     * Append a status-based condition to the WHERE clause.
     *
     * @param string               $where  Current WHERE clause.
     * @param array<string, mixed> $params Current bound parameters (modified by reference).
     * @param string|null          $status The status filter (active, expired, disabled).
     *
     * @return string The updated WHERE clause.
     */
    private function applyStatusCondition(string $where, array &$params, ?string $status): string
    {
        return match ($status) {
            'active' => $where . ' AND is_active = 1 AND (expires_at IS NULL OR expires_at > NOW())',
            'expired' => $where . ' AND expires_at IS NOT NULL AND expires_at <= NOW()',
            'disabled' => $where . ' AND is_active = 0',
            default => $where,
        };
    }

    /**
     * Build a safe ORDER BY clause.
     *
     * @param string|null $sort      Column name.
     * @param string      $direction ASC or DESC.
     *
     * @return string The ORDER BY clause.
     */
    private function buildOrderBy(?string $sort, string $direction): string
    {
        $allowedColumns = ['created_at', 'click_count', 'original_url', 'title', 'short_code'];
        $column = in_array($sort, $allowedColumns, true) ? $sort : 'created_at';
        $dir = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';

        return "ORDER BY {$column} {$dir}";
    }
}
