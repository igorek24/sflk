<?php

declare(strict_types=1);

namespace App\Domain\Url\Service;

use App\Domain\Url\Repository\ClickRepository;
use App\Domain\Url\Repository\UrlRepository;
use App\Factory\LoggerFactory;
use Monolog\Logger;

/**
 * Domain service responsible for reading click analytics and
 * dashboard statistics for shortened URLs.
 */
final class UrlAnalyticsReader
{
    private readonly Logger $logger;

    /**
     * @param ClickRepository $clickRepository The click persistence layer.
     * @param UrlRepository   $urlRepository   The URL persistence layer.
     * @param LoggerFactory   $loggerFactory   Factory for creating loggers.
     */
    public function __construct(
        private readonly ClickRepository $clickRepository,
        private readonly UrlRepository $urlRepository,
        LoggerFactory $loggerFactory,
    ) {
        $this->logger = $loggerFactory->createLogger('url_analytics');
    }

    /**
     * Retrieve detailed analytics for a single URL over a given period.
     *
     * @param int    $urlId  The URL record ID.
     * @param string $period The time period: '7d', '30d', '90d', or 'all'.
     *
     * @return array{
     *     totalClicks: int,
     *     uniqueClicks: int,
     *     clicksByDate: array<string, int>,
     *     topReferrers: array<string, int>,
     *     countryBreakdown: array<string, int>,
     *     deviceBreakdown: array<string, int>,
     *     browserBreakdown: array<string, int>,
     *     osBreakdown: array<string, int>,
     *     recentClicks: list<array<string, mixed>>,
     * }
     */
    public function getAnalytics(int $urlId, string $period = '7d'): array
    {
        $dateRange = $this->calculateDateRange($period);

        $totalClicks = $this->clickRepository->countByUrlId($urlId);
        $uniqueClicks = $this->clickRepository->countUniqueByUrlId($urlId);
        $topReferrers = $this->clickRepository->getTopReferrers($urlId);
        $countryBreakdown = $this->clickRepository->getCountryBreakdown($urlId);
        $deviceBreakdown = $this->clickRepository->getDeviceBreakdown($urlId);
        $browserBreakdown = $this->clickRepository->getBrowserBreakdown($urlId);
        $osBreakdown = $this->clickRepository->getOsBreakdown($urlId);
        $recentClicks = $this->clickRepository->getRecentClicks($urlId, 20);

        // Build clicks-by-date using date range
        $clicksByDate = [];
        if ($dateRange['from'] !== null) {
            $now = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d');
            $rows = $this->clickRepository->getClicksByDateRange($urlId, $dateRange['from'], $now);
            foreach ($rows as $row) {
                $clicksByDate[$row['date']] = $row['count'];
            }
        }

        return [
            'totalClicks' => $totalClicks,
            'uniqueClicks' => $uniqueClicks,
            'clicksByDate' => $clicksByDate,
            'topReferrers' => $topReferrers,
            'countryBreakdown' => $countryBreakdown,
            'deviceBreakdown' => $deviceBreakdown,
            'browserBreakdown' => $browserBreakdown,
            'osBreakdown' => $osBreakdown,
            'recentClicks' => $recentClicks,
        ];
    }

    /**
     * Retrieve dashboard-level statistics for a given user.
     *
     * @param int $userId The user ID whose stats to retrieve.
     *
     * @return array{
     *     totalLinks: array{active: int, inactive: int, expired: int},
     *     totalClicks: int,
     *     clicksLast7Days: array<string, int>,
     *     topLinks: list<array<string, mixed>>,
     * }
     */
    public function getDashboardStats(int $userId): array
    {
        $linkCounts = $this->urlRepository->countByUserGroupedByStatus($userId);
        $totalClicks = $this->clickRepository->getTotalClicksForUser($userId);
        $uniqueVisitors = $this->clickRepository->getUniqueVisitorsForUser($userId);
        $clicksToday = $this->clickRepository->countClicksForUserSince($userId, 'today');

        $clicksLast30DaysRaw = $this->clickRepository->getClicksForUserInLastDays($userId, 30);
        $clicksLast30Days = [];
        $clicksLast30DaysTotal = 0;
        $clicksLast7DaysTotal = 0;
        $sevenDaysAgo = date('Y-m-d', strtotime('-7 days'));
        foreach ($clicksLast30DaysRaw as $row) {
            $clicksLast30Days[] = ['date' => $row['date'], 'clicks' => (int) $row['count']];
            $clicksLast30DaysTotal += (int) $row['count'];
            if ($row['date'] >= $sevenDaysAgo) {
                $clicksLast7DaysTotal += (int) $row['count'];
            }
        }

        $topLinksArray = $this->urlRepository->getTopLinks($userId, 5);
        $topReferrers = $this->clickRepository->getTopReferrersForUser($userId, 10);
        $deviceBreakdown = $this->clickRepository->getDeviceBreakdownForUser($userId);
        $browserBreakdown = $this->clickRepository->getBrowserBreakdownForUser($userId, 8);
        $countryBreakdown = $this->clickRepository->getCountryBreakdownForUser($userId, 10);

        return [
            'totalLinks' => $linkCounts['active'] + $linkCounts['expired'] + $linkCounts['disabled'],
            'activeLinks' => $linkCounts['active'],
            'expiredLinks' => $linkCounts['expired'],
            'disabledLinks' => $linkCounts['disabled'],
            'totalClicks' => $totalClicks,
            'uniqueVisitors' => $uniqueVisitors,
            'clicksToday' => $clicksToday,
            'clicksLast30Days' => $clicksLast30Days,
            'clicksLast30DaysTotal' => $clicksLast30DaysTotal,
            'clicksLast7DaysTotal' => $clicksLast7DaysTotal,
            'topLinks' => $topLinksArray,
            'topReferrers' => $topReferrers,
            'deviceBreakdown' => $deviceBreakdown,
            'browserBreakdown' => $browserBreakdown,
            'countryBreakdown' => $countryBreakdown,
        ];
    }

    /**
     * Calculate a date range based on a period string.
     *
     * @param string $period The time period: '7d', '30d', '90d', or 'all'.
     *
     * @return array{from: string|null} The start date as 'Y-m-d H:i:s' or null for 'all'.
     */
    private function calculateDateRange(string $period): array
    {
        if ($period === 'all') {
            return ['from' => null];
        }

        $days = match ($period) {
            '30d' => 30,
            '90d' => 90,
            default => 7,
        };

        $from = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))
            ->modify(sprintf('-%d days', $days))
            ->format('Y-m-d H:i:s');

        return ['from' => $from];
    }
}
