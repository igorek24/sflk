<?php

/**
 * Cleanup command.
 *
 * Marks expired links as inactive, purges old soft-deleted links,
 * and resets daily rate limit counters. Designed to run via cron.
 */

declare(strict_types=1);

namespace App\Console;

use App\Domain\ApiKey\Repository\ApiKeyRepository;
use App\Domain\Url\Repository\UrlRepository;
use App\Factory\LoggerFactory;
use Monolog\Logger;
use PDO;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:cleanup', description: 'Run cleanup tasks: expire links, purge deleted, reset rate limits')]
final class CleanupCommand extends Command
{

    private Logger $logger;

    public function __construct(
        private readonly PDO $pdo,
        private readonly UrlRepository $urlRepository,
        private readonly ApiKeyRepository $apiKeyRepository,
        LoggerFactory $loggerFactory,
    ) {
        parent::__construct();
        $this->logger = $loggerFactory->createLogger('cleanup');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $start = microtime(true);
        $this->logger->info('Cleanup run started');
        $output->writeln('<info>Starting cleanup...</info>');

        // 1. Mark expired links as inactive
        $expiredCount = $this->markExpiredLinks();
        $output->writeln("  Expired links marked inactive: {$expiredCount}");

        // 2. Purge soft-deleted links older than 30 days
        $purgedCount = $this->purgeSoftDeleted();
        $output->writeln("  Soft-deleted links purged: {$purgedCount}");

        // 3. Reset old rate limit counters
        $rateLimitCount = $this->resetRateLimits();
        $output->writeln("  Rate limit counters reset: {$rateLimitCount}");

        // 4. Reset daily API key counters
        $apiKeyCount = $this->resetApiKeyCounters();
        $output->writeln("  API key daily counters reset: {$apiKeyCount}");

        // 5. Purge revoked API keys older than 7 days
        $purgedApiKeys = $this->apiKeyRepository->purgeRevokedOlderThan(7);
        $output->writeln("  Revoked API keys purged: {$purgedApiKeys}");

        $duration = round((microtime(true) - $start) * 1000);

        $this->logger->info('Cleanup run completed', [
            'expired_links' => $expiredCount,
            'purged_links' => $purgedCount,
            'rate_limits_reset' => $rateLimitCount,
            'api_keys_reset' => $apiKeyCount,
            'purged_api_keys' => $purgedApiKeys,
            'duration_ms' => $duration,
        ]);

        $output->writeln("<info>Cleanup completed in {$duration}ms</info>");

        return Command::SUCCESS;
    }

    private function markExpiredLinks(): int
    {
        $sql = "UPDATE urls SET is_active = 0
                WHERE is_active = 1
                AND expires_at IS NOT NULL
                AND expires_at < NOW()
                AND deleted_at IS NULL";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $count = $stmt->rowCount();

        if ($count > 0) {
            $this->logger->info('Expired links marked inactive', ['count' => $count]);
        }

        return $count;
    }

    private function purgeSoftDeleted(): int
    {
        $sql = "DELETE FROM urls
                WHERE deleted_at IS NOT NULL
                AND deleted_at < DATE_SUB(NOW(), INTERVAL 30 DAY)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $count = $stmt->rowCount();

        if ($count > 0) {
            $this->logger->info('Soft-deleted links purged', ['count' => $count]);
        }

        return $count;
    }

    private function resetRateLimits(): int
    {
        $sql = "DELETE FROM rate_limits
                WHERE window_start < DATE_SUB(NOW(), INTERVAL 1 DAY)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $count = $stmt->rowCount();

        if ($count > 0) {
            $this->logger->info('Rate limit counters reset', ['count' => $count]);
        }

        return $count;
    }

    private function resetApiKeyCounters(): int
    {
        $sql = "UPDATE api_keys SET requests_today = 0, requests_today_date = CURDATE()
                WHERE requests_today_date IS NULL OR requests_today_date < CURDATE()";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->rowCount();
    }
}
