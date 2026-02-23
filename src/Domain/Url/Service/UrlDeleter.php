<?php

declare(strict_types=1);

namespace App\Domain\Url\Service;

use App\Domain\Url\Repository\UrlRepository;
use App\Factory\LoggerFactory;
use Monolog\Logger;

/**
 * Domain service responsible for soft-deleting shortened URLs.
 */
final class UrlDeleter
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
        $this->logger = $loggerFactory->createLogger('url_deleter');
    }

    /**
     * Soft-delete a shortened URL.
     *
     * Sets the deleted_at timestamp on the record rather than removing it
     * from the database, preserving analytics data.
     *
     * @param int $urlId  The URL record ID to delete.
     * @param int $userId The user performing the deletion.
     *
     * @throws \RuntimeException When the URL is not found.
     */
    public function softDelete(int $urlId, int $userId): void
    {
        $this->urlRepository->softDelete($urlId);

        $this->logger->info('Short link deleted', [
            'url_id' => $urlId,
            'deleted_by_user_id' => $userId,
        ]);
    }
}
