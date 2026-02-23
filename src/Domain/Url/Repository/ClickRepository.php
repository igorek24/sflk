<?php

declare(strict_types=1);

namespace App\Domain\Url\Repository;

use App\Domain\Url\Data\ClickData;
use PDO;

/**
 * Repository for click-tracking CRUD operations and analytics queries.
 *
 * Every query uses PDO prepared statements to prevent SQL injection.
 */
final class ClickRepository
{
    /**
     * @param PDO $pdo The database connection.
     */
    public function __construct(
        private readonly PDO $pdo,
    ) {
    }

    /**
     * Insert a new click event.
     *
     * @param array<string, mixed> $data Column-value pairs to insert.
     *
     * @return int The last inserted ID.
     */
    public function insert(array $data): int
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_map(static fn(string $col): string => ":{$col}", array_keys($data)));

        $sql = "INSERT INTO clicks ({$columns}) VALUES ({$placeholders})";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Find clicks for a specific URL with pagination.
     *
     * @param int $urlId  The URL ID.
     * @param int $limit  Maximum rows to return.
     * @param int $offset Number of rows to skip.
     *
     * @return ClickData[] List of click records ordered by most recent first.
     */
    public function findByUrlId(int $urlId, int $limit = 50, int $offset = 0): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM clicks
             WHERE url_id = :url_id
             ORDER BY clicked_at DESC
             LIMIT :limit OFFSET :offset',
        );
        $stmt->bindValue('url_id', $urlId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(ClickData::fromRow(...), $rows);
    }

    /**
     * Count total clicks for a URL.
     *
     * @param int $urlId The URL ID.
     *
     * @return int Total click count.
     */
    public function countByUrlId(int $urlId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM clicks WHERE url_id = :url_id');
        $stmt->execute(['url_id' => $urlId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Count unique visitors (distinct IP hashes) for a URL.
     *
     * @param int $urlId The URL ID.
     *
     * @return int Unique visitor count.
     */
    public function countUniqueByUrlId(int $urlId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(DISTINCT ip_address) FROM clicks WHERE url_id = :url_id');
        $stmt->execute(['url_id' => $urlId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Get click counts grouped by date within a date range.
     *
     * @param int    $urlId The URL ID.
     * @param string $from  Start date (Y-m-d).
     * @param string $to    End date (Y-m-d).
     *
     * @return array<int, array{date: string, count: int}> Daily click counts.
     */
    public function getClicksByDateRange(int $urlId, string $from, string $to): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT DATE(clicked_at) AS date, COUNT(*) AS count
             FROM clicks
             WHERE url_id = :url_id
               AND clicked_at >= :from
               AND clicked_at < DATE_ADD(:to, INTERVAL 1 DAY)
             GROUP BY DATE(clicked_at)
             ORDER BY date ASC',
        );
        $stmt->execute([
            'url_id' => $urlId,
            'from' => $from,
            'to' => $to,
        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static fn(array $row): array => [
            'date' => $row['date'],
            'count' => (int) $row['count'],
        ], $rows);
    }

    /**
     * Get the most common referrers for a URL.
     *
     * @param int $urlId The URL ID.
     * @param int $limit Maximum number of referrers to return.
     *
     * @return array<int, array{referer: string, count: int}> Referrer counts.
     */
    public function getTopReferrers(int $urlId, int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(referer, \'Direct\') AS referer, COUNT(*) AS count
             FROM clicks
             WHERE url_id = :url_id
             GROUP BY referer
             ORDER BY count DESC
             LIMIT :limit',
        );
        $stmt->bindValue('url_id', $urlId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static fn(array $row): array => [
            'referer' => $row['referer'],
            'count' => (int) $row['count'],
        ], $rows);
    }

    /**
     * Get click counts grouped by country.
     *
     * @param int $urlId The URL ID.
     * @param int $limit Maximum number of countries to return.
     *
     * @return array<int, array{country_code: string|null, country_name: string|null, count: int}> Country breakdown.
     */
    public function getCountryBreakdown(int $urlId, int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT country_code, country_name, COUNT(*) AS count
             FROM clicks
             WHERE url_id = :url_id
             GROUP BY country_code, country_name
             ORDER BY count DESC
             LIMIT :limit',
        );
        $stmt->bindValue('url_id', $urlId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static fn(array $row): array => [
            'country_code' => $row['country_code'],
            'country_name' => $row['country_name'],
            'count' => (int) $row['count'],
        ], $rows);
    }

    /**
     * Get click counts grouped by device type.
     *
     * @param int $urlId The URL ID.
     *
     * @return array<int, array{device_type: string|null, count: int}> Device breakdown.
     */
    public function getDeviceBreakdown(int $urlId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(device_type, \'Unknown\') AS device_type, COUNT(*) AS count
             FROM clicks
             WHERE url_id = :url_id
             GROUP BY device_type
             ORDER BY count DESC',
        );
        $stmt->execute(['url_id' => $urlId]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static fn(array $row): array => [
            'device_type' => $row['device_type'],
            'count' => (int) $row['count'],
        ], $rows);
    }

    /**
     * Get click counts grouped by browser.
     *
     * @param int $urlId The URL ID.
     * @param int $limit Maximum number of browsers to return.
     *
     * @return array<int, array{browser: string|null, count: int}> Browser breakdown.
     */
    public function getBrowserBreakdown(int $urlId, int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(browser, \'Unknown\') AS browser, COUNT(*) AS count
             FROM clicks
             WHERE url_id = :url_id
             GROUP BY browser
             ORDER BY count DESC
             LIMIT :limit',
        );
        $stmt->bindValue('url_id', $urlId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static fn(array $row): array => [
            'browser' => $row['browser'],
            'count' => (int) $row['count'],
        ], $rows);
    }

    /**
     * Get click counts grouped by operating system.
     *
     * @param int $urlId The URL ID.
     * @param int $limit Maximum number of OS entries to return.
     *
     * @return array<int, array{os: string|null, count: int}> OS breakdown.
     */
    public function getOsBreakdown(int $urlId, int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(os, \'Unknown\') AS os, COUNT(*) AS count
             FROM clicks
             WHERE url_id = :url_id
             GROUP BY os
             ORDER BY count DESC
             LIMIT :limit',
        );
        $stmt->bindValue('url_id', $urlId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static fn(array $row): array => [
            'os' => $row['os'],
            'count' => (int) $row['count'],
        ], $rows);
    }

    /**
     * Get total click count across all URLs for a user.
     *
     * @param int $userId The user ID.
     *
     * @return int Total clicks across all user URLs.
     */
    public function getTotalClicksForUser(int $userId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM clicks c
             INNER JOIN urls u ON c.url_id = u.id
             WHERE u.user_id = :user_id
               AND u.deleted_at IS NULL',
        );
        $stmt->execute(['user_id' => $userId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Get daily click counts for a user's URLs over the last N days.
     *
     * @param int $userId The user ID.
     * @param int $days   Number of days to look back.
     *
     * @return array<int, array{date: string, count: int}> Daily click counts.
     */
    public function getClicksForUserInLastDays(int $userId, int $days = 7): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT DATE(c.clicked_at) AS date, COUNT(*) AS count
             FROM clicks c
             INNER JOIN urls u ON c.url_id = u.id
             WHERE u.user_id = :user_id
               AND u.deleted_at IS NULL
               AND c.clicked_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
             GROUP BY DATE(c.clicked_at)
             ORDER BY date ASC',
        );
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue('days', $days, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static fn(array $row): array => [
            'date' => $row['date'],
            'count' => (int) $row['count'],
        ], $rows);
    }

    /**
     * Count unique visitors across all URLs for a user.
     */
    public function getUniqueVisitorsForUser(int $userId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(DISTINCT c.ip_address)
             FROM clicks c
             INNER JOIN urls u ON c.url_id = u.id
             WHERE u.user_id = :user_id
               AND u.deleted_at IS NULL',
        );
        $stmt->execute(['user_id' => $userId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Count clicks for a user's URLs since a given relative date.
     */
    public function countClicksForUserSince(int $userId, string $since): int
    {
        $date = date('Y-m-d H:i:s', strtotime($since));

        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM clicks c
             INNER JOIN urls u ON c.url_id = u.id
             WHERE u.user_id = :user_id
               AND u.deleted_at IS NULL
               AND c.clicked_at >= :since',
        );
        $stmt->execute(['user_id' => $userId, 'since' => $date]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Get top referrers across all URLs for a user.
     *
     * @return list<array{referer: string, count: int}>
     */
    public function getTopReferrersForUser(int $userId, int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(c.referer, 'Direct') AS referer, COUNT(*) AS count
             FROM clicks c
             INNER JOIN urls u ON c.url_id = u.id
             WHERE u.user_id = :user_id
               AND u.deleted_at IS NULL
             GROUP BY c.referer
             ORDER BY count DESC
             LIMIT :lim",
        );
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(static fn(array $row): array => [
            'referer' => $row['referer'],
            'count' => (int) $row['count'],
        ], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Get device breakdown across all URLs for a user.
     *
     * @return list<array{device_type: string, count: int}>
     */
    public function getDeviceBreakdownForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(c.device_type, 'Unknown') AS device_type, COUNT(*) AS count
             FROM clicks c
             INNER JOIN urls u ON c.url_id = u.id
             WHERE u.user_id = :user_id
               AND u.deleted_at IS NULL
             GROUP BY c.device_type
             ORDER BY count DESC",
        );
        $stmt->execute(['user_id' => $userId]);

        return array_map(static fn(array $row): array => [
            'device_type' => $row['device_type'],
            'count' => (int) $row['count'],
        ], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Get browser breakdown across all URLs for a user.
     *
     * @return list<array{browser: string, count: int}>
     */
    public function getBrowserBreakdownForUser(int $userId, int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(c.browser, 'Unknown') AS browser, COUNT(*) AS count
             FROM clicks c
             INNER JOIN urls u ON c.url_id = u.id
             WHERE u.user_id = :user_id
               AND u.deleted_at IS NULL
             GROUP BY c.browser
             ORDER BY count DESC
             LIMIT :lim",
        );
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(static fn(array $row): array => [
            'browser' => $row['browser'],
            'count' => (int) $row['count'],
        ], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Get country breakdown across all URLs for a user.
     *
     * @return list<array{country_code: ?string, country_name: ?string, count: int}>
     */
    public function getCountryBreakdownForUser(int $userId, int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.country_code, c.country_name, COUNT(*) AS count
             FROM clicks c
             INNER JOIN urls u ON c.url_id = u.id
             WHERE u.user_id = :user_id
               AND u.deleted_at IS NULL
             GROUP BY c.country_code, c.country_name
             ORDER BY count DESC
             LIMIT :lim',
        );
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(static fn(array $row): array => [
            'country_code' => $row['country_code'],
            'country_name' => $row['country_name'],
            'count' => (int) $row['count'],
        ], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Get the most recent clicks for a URL.
     *
     * @param int $urlId The URL ID.
     * @param int $limit Maximum number of clicks to return.
     *
     * @return ClickData[] Recent click records.
     */
    public function getRecentClicks(int $urlId, int $limit = 20): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM clicks
             WHERE url_id = :url_id
             ORDER BY clicked_at DESC
             LIMIT :limit',
        );
        $stmt->bindValue('url_id', $urlId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(ClickData::fromRow(...), $rows);
    }
}
