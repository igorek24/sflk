<?php

/**
 * Admin dashboard action.
 *
 * Displays the main admin panel with aggregated platform-wide statistics
 * including total users, total URLs, click counts, and API key stats.
 */

declare(strict_types=1);

namespace App\Action\Admin;

use App\Domain\ApiKey\Repository\ApiKeyRepository;
use App\Domain\Domain\Repository\DomainRepository;
use App\Domain\User\Repository\UserRepository;
use App\Responder\HtmlResponder;
use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminDashboardAction
{
    /**
     * @param HtmlResponder    $responder        The HTML responder for rendering templates.
     * @param UserRepository   $userRepository   The user persistence layer.
     * @param ApiKeyRepository $apiKeyRepository The API key persistence layer.
     * @param PDO              $pdo              The database connection for direct queries.
     * @param DomainRepository $domainRepository The domain persistence layer.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly UserRepository $userRepository,
        private readonly ApiKeyRepository $apiKeyRepository,
        private readonly PDO $pdo,
        private readonly DomainRepository $domainRepository,
    ) {}

    /**
     * Show the admin dashboard with platform-wide statistics.
     *
     * @param Request               $request  The incoming HTTP request.
     * @param Response              $response The HTTP response.
     * @param array<string, string> $args     Route arguments.
     *
     * @return Response The rendered admin dashboard response.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $totalUsers = $this->userRepository->countAll();
        $totalUrls = $this->countTotalUrls();
        $clicksToday = $this->countClicksSince('today');
        $clicksWeek = $this->countClicksSince('-7 days');
        $clicksMonth = $this->countClicksSince('-30 days');
        $newSignupsWeek = $this->countNewUsersSince('-7 days');
        $totalApiKeys = $this->apiKeyRepository->countActiveKeys();
        $apiRequestsToday = $this->apiKeyRepository->getTotalRequestsToday();

        $domains = $this->domainRepository->findAll();
        $domainStats = $this->buildDomainStats($domains);
        $topUsers = $this->getTopUsers(10);
        $totalClicks = $this->countTotalClicks();
        $urlBreakdown = $this->getUrlStatusBreakdown();
        $bannedUsers = $this->countBannedUsers();

        return $this->responder->render($response, 'admin/dashboard.twig', [
            'stats' => [
                'total_users' => $totalUsers,
                'total_urls' => $totalUrls,
                'total_clicks' => $totalClicks,
                'clicks_today' => $clicksToday,
                'clicks_week' => $clicksWeek,
                'clicks_month' => $clicksMonth,
                'new_signups_week' => $newSignupsWeek,
                'total_api_keys' => $totalApiKeys,
                'api_requests_today' => $apiRequestsToday,
                'total_domains' => count($domains),
                'active_domains' => count(array_filter($domains, fn($d) => $d->isActive)),
                'active_urls' => $urlBreakdown['active'],
                'expired_urls' => $urlBreakdown['expired'],
                'disabled_urls' => $urlBreakdown['disabled'],
                'banned_users' => $bannedUsers,
                'usersGrowth' => $this->getUsersGrowth(30),
                'clicksGrowth' => $this->getClicksGrowth(30),
                'visitorsGrowth' => $this->getUniqueVisitorsGrowth(30),
                'apiRequestsGrowth' => $this->getApiRequestsGrowth(30),
                'linksGrowth' => $this->getLinksGrowth(30),
            ],
            'domain_stats' => $domainStats,
            'top_users' => $topUsers,
            'top_api_users' => $this->getTopApiUsers(50),
            'recent_clicks' => $this->getRecentClicks(20),
            'top_referrers' => $this->getTopReferrersPlatform(10),
            'device_breakdown' => $this->getDeviceBreakdownPlatform(),
            'browser_breakdown' => $this->getBrowserBreakdownPlatform(8),
            'country_breakdown' => $this->getCountryBreakdownPlatform(10),
        ]);
    }

    private function countTotalClicks(): int
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) FROM clicks');

        return (int) $stmt->fetchColumn();
    }

    private function getUrlStatusBreakdown(): array
    {
        $stmt = $this->pdo->query(
            'SELECT
                SUM(CASE WHEN is_active = 1 AND (expires_at IS NULL OR expires_at > NOW()) AND deleted_at IS NULL THEN 1 ELSE 0 END) AS active,
                SUM(CASE WHEN expires_at IS NOT NULL AND expires_at <= NOW() AND deleted_at IS NULL THEN 1 ELSE 0 END) AS expired,
                SUM(CASE WHEN is_active = 0 AND deleted_at IS NULL THEN 1 ELSE 0 END) AS disabled
             FROM urls',
        );
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'active' => (int) ($row['active'] ?? 0),
            'expired' => (int) ($row['expired'] ?? 0),
            'disabled' => (int) ($row['disabled'] ?? 0),
        ];
    }

    private function countBannedUsers(): int
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) FROM users WHERE is_active = 0');

        return (int) $stmt->fetchColumn();
    }

    /**
     * Get daily link creation counts for the last N days.
     *
     * @return list<array{date: string, count: int}>
     */
    private function getLinksGrowth(int $days): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DATE(created_at) AS date, COUNT(*) AS count
             FROM urls
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
               AND deleted_at IS NULL
             GROUP BY DATE(created_at)
             ORDER BY date ASC",
        );
        $stmt->execute(['days' => $days]);

        return array_map(static fn(array $row) => [
            'date' => $row['date'],
            'count' => (int) $row['count'],
        ], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Get top referrers platform-wide.
     *
     * @return list<array{referer: string, count: int}>
     */
    private function getTopReferrersPlatform(int $limit): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(referer, 'Direct') AS referer, COUNT(*) AS count
             FROM clicks
             GROUP BY referer
             ORDER BY count DESC
             LIMIT :lim",
        );
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(static fn(array $row) => [
            'referer' => $row['referer'],
            'count' => (int) $row['count'],
        ], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Get device breakdown platform-wide.
     *
     * @return list<array{device_type: string, count: int}>
     */
    private function getDeviceBreakdownPlatform(): array
    {
        $stmt = $this->pdo->query(
            "SELECT COALESCE(device_type, 'Unknown') AS device_type, COUNT(*) AS count
             FROM clicks
             GROUP BY device_type
             ORDER BY count DESC",
        );

        return array_map(static fn(array $row) => [
            'device_type' => $row['device_type'],
            'count' => (int) $row['count'],
        ], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Get browser breakdown platform-wide.
     *
     * @return list<array{browser: string, count: int}>
     */
    private function getBrowserBreakdownPlatform(int $limit): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(browser, 'Unknown') AS browser, COUNT(*) AS count
             FROM clicks
             GROUP BY browser
             ORDER BY count DESC
             LIMIT :lim",
        );
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(static fn(array $row) => [
            'browser' => $row['browser'],
            'count' => (int) $row['count'],
        ], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Get country breakdown platform-wide.
     *
     * @return list<array{country_code: ?string, country_name: ?string, count: int}>
     */
    private function getCountryBreakdownPlatform(int $limit): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT country_code, country_name, COUNT(*) AS count
             FROM clicks
             GROUP BY country_code, country_name
             ORDER BY count DESC
             LIMIT :lim',
        );
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(static fn(array $row) => [
            'country_code' => $row['country_code'],
            'country_name' => $row['country_name'],
            'count' => (int) $row['count'],
        ], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Count the total number of shortened URLs across all users.
     */
    private function countTotalUrls(): int
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) FROM urls');

        return (int) $stmt->fetchColumn();
    }

    /**
     * Count clicks recorded since a given relative date expression.
     */
    private function countClicksSince(string $since): int
    {
        $date = date('Y-m-d H:i:s', strtotime($since));

        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM clicks WHERE clicked_at >= :since');
        $stmt->execute(['since' => $date]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Count new users registered since a given relative date expression.
     */
    private function countNewUsersSince(string $since): int
    {
        $date = date('Y-m-d H:i:s', strtotime($since));

        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM users WHERE created_at >= :since');
        $stmt->execute(['since' => $date]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Get daily new user counts for the last N days.
     *
     * @return list<array{date: string, count: int}>
     */
    private function getUsersGrowth(int $days): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DATE(created_at) AS date, COUNT(*) AS count
             FROM users
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
             GROUP BY DATE(created_at)
             ORDER BY date ASC",
        );
        $stmt->execute(['days' => $days]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static fn(array $row) => [
            'date' => $row['date'],
            'count' => (int) $row['count'],
        ], $rows);
    }

    /**
     * Get top users ranked by total clicks across all their links.
     *
     * @return list<array{username: string, role: string, link_count: int, total_clicks: int, joined: string}>
     */
    private function getTopUsers(int $limit): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT u.id, u.username, u.role, u.created_at AS joined,
                    COUNT(l.id) AS link_count,
                    COALESCE(SUM(l.click_count), 0) AS total_clicks
             FROM users u
             LEFT JOIN urls l ON l.user_id = u.id AND l.deleted_at IS NULL
             GROUP BY u.id, u.username, u.role, u.created_at
             ORDER BY total_clicks DESC, link_count DESC
             LIMIT :lim",
        );
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(static fn(array $row) => [
            'username' => $row['username'],
            'role' => $row['role'],
            'link_count' => (int) $row['link_count'],
            'total_clicks' => (int) $row['total_clicks'],
            'joined' => $row['joined'],
        ], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Build per-domain usage stats (link count and click count).
     *
     * @param \App\Domain\Domain\Data\DomainData[] $domains
     *
     * @return list<array{domain: string, is_default: bool, is_active: bool, link_count: int, click_count: int}>
     */
    private function buildDomainStats(array $domains): array
    {
        if (empty($domains)) {
            return [];
        }

        // Fetch link counts and click sums grouped by domain_id in a single query
        $stmt = $this->pdo->query(
            'SELECT domain_id, COUNT(*) AS link_count, COALESCE(SUM(click_count), 0) AS click_count
             FROM urls
             WHERE domain_id IS NOT NULL AND deleted_at IS NULL
             GROUP BY domain_id',
        );

        $byDomain = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $byDomain[(int) $row['domain_id']] = [
                'link_count' => (int) $row['link_count'],
                'click_count' => (int) $row['click_count'],
            ];
        }

        $result = [];
        foreach ($domains as $domain) {
            $counts = $byDomain[$domain->id] ?? ['link_count' => 0, 'click_count' => 0];
            $result[] = [
                'domain' => $domain->domain,
                'is_default' => $domain->isDefault,
                'is_active' => $domain->isActive,
                'link_count' => $counts['link_count'],
                'click_count' => $counts['click_count'],
            ];
        }

        return $result;
    }

    /**
     * Get daily unique visitors and total clicks for the last N days.
     *
     * @return list<array{date: string, total_clicks: int, unique_visitors: int}>
     */
    private function getUniqueVisitorsGrowth(int $days): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DATE(clicked_at) AS date,
                    COUNT(*) AS total_clicks,
                    COUNT(DISTINCT ip_address) AS unique_visitors
             FROM clicks
             WHERE clicked_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
             GROUP BY DATE(clicked_at)
             ORDER BY date ASC",
        );
        $stmt->execute(['days' => $days]);

        return array_map(static fn(array $row) => [
            'date' => $row['date'],
            'total_clicks' => (int) $row['total_clicks'],
            'unique_visitors' => (int) $row['unique_visitors'],
        ], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Get the most recent clicks across all URLs.
     *
     * @return list<array{ip_address: string, country_code: ?string, country_name: ?string, city: ?string, device_type: ?string, browser: ?string, os: ?string, referer: ?string, clicked_at: string, short_code: ?string, custom_alias: ?string}>
     */
    private function getRecentClicks(int $limit): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.ip_address, c.country_code, c.country_name, c.city,
                    c.device_type, c.browser, c.os, c.referer, c.clicked_at,
                    u.short_code, u.custom_alias
             FROM clicks c
             LEFT JOIN urls u ON c.url_id = u.id
             ORDER BY c.clicked_at DESC
             LIMIT :lim",
        );
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get daily click counts for the last N days.
     *
     * @return list<array{date: string, count: int}>
     */
    private function getClicksGrowth(int $days): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DATE(clicked_at) AS date, COUNT(*) AS count
             FROM clicks
             WHERE clicked_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
             GROUP BY DATE(clicked_at)
             ORDER BY date ASC",
        );
        $stmt->execute(['days' => $days]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static fn(array $row) => [
            'date' => $row['date'],
            'count' => (int) $row['count'],
        ], $rows);
    }

    /**
     * Get daily API request counts for the last N days.
     *
     * Uses rate_limits for historical data and supplements with
     * today's live counters from api_keys.
     *
     * @return list<array{date: string, count: int}>
     */
    private function getApiRequestsGrowth(int $days): array
    {
        // Historical data from rate_limits
        $stmt = $this->pdo->prepare(
            "SELECT DATE(window_start) AS date, SUM(requests) AS count
             FROM rate_limits
             WHERE type = 'api_request'
               AND window_start >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
             GROUP BY DATE(window_start)
             ORDER BY date ASC",
        );
        $stmt->execute(['days' => $days]);

        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $result[$row['date']] = (int) $row['count'];
        }

        // Add/merge today's live count from api_keys
        $today = date('Y-m-d');
        $todayStmt = $this->pdo->query(
            "SELECT COALESCE(SUM(requests_today), 0) FROM api_keys WHERE requests_today_date = CURDATE()",
        );
        $todayCount = (int) $todayStmt->fetchColumn();
        if ($todayCount > 0) {
            $result[$today] = max($result[$today] ?? 0, $todayCount);
        }

        ksort($result);

        return array_map(static fn(string $date, int $count) => [
            'date' => $date,
            'count' => $count,
        ], array_keys($result), array_values($result));
    }

    /**
     * Get top users by API requests from api_keys table.
     *
     * @return list<array{username: string, role: string, avatar_url: ?string, total_requests: int, keys_count: int}>
     */
    private function getTopApiUsers(int $limit): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT u.username, u.role, u.avatar_path, u.disable_gravatar, u.email,
                    SUM(ak.requests_today) AS total_requests,
                    COUNT(ak.id) AS keys_count
             FROM api_keys ak
             JOIN users u ON ak.user_id = u.id
             WHERE ak.is_active = 1
             GROUP BY u.id, u.username, u.role, u.avatar_path, u.disable_gravatar, u.email
             HAVING total_requests > 0
             ORDER BY total_requests DESC
             LIMIT :lim",
        );
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(static function (array $row) {
            if ($row['avatar_path']) {
                $avatarUrl = '/' . $row['avatar_path'];
            } elseif (!((bool) $row['disable_gravatar'])) {
                $avatarUrl = 'https://www.gravatar.com/avatar/' . md5(strtolower(trim($row['email']))) . '?s=28&d=mp';
            } else {
                $avatarUrl = null;
            }

            return [
                'username' => $row['username'],
                'role' => $row['role'],
                'avatar_url' => $avatarUrl,
                'total_requests' => (int) $row['total_requests'],
                'keys_count' => (int) $row['keys_count'],
            ];
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }
}
