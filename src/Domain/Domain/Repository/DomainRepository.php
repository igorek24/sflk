<?php

declare(strict_types=1);

namespace App\Domain\Domain\Repository;

use App\Domain\Domain\Data\DomainData;
use PDO;

/**
 * Repository for domain CRUD operations.
 *
 * All methods check whether the domains table exists before querying.
 * Read methods return safe defaults (empty arrays / null / 0) when the
 * table is missing.  Write methods throw a RuntimeException so callers
 * can show a meaningful error.
 */
final class DomainRepository
{
    /** @var bool|null Cached result of the table-existence check. */
    private ?bool $tableExists = null;

    public function __construct(
        private readonly PDO $pdo,
    ) {
    }

    // ------------------------------------------------------------------
    //  Read methods — degrade gracefully
    // ------------------------------------------------------------------

    /**
     * @return DomainData[]
     */
    public function findAll(): array
    {
        if (!$this->tableExists()) {
            return [];
        }

        $stmt = $this->pdo->query(
            'SELECT * FROM domains ORDER BY is_default DESC, domain ASC',
        );

        return array_map(DomainData::fromRow(...), $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * @return DomainData[]
     */
    public function findAllActive(): array
    {
        if (!$this->tableExists()) {
            return [];
        }

        $stmt = $this->pdo->query(
            'SELECT * FROM domains WHERE is_active = 1 ORDER BY is_default DESC, domain ASC',
        );

        return array_map(DomainData::fromRow(...), $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function findById(int $id): ?DomainData
    {
        if (!$this->tableExists()) {
            return null;
        }

        $stmt = $this->pdo->prepare('SELECT * FROM domains WHERE id = :id');
        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? DomainData::fromRow($row) : null;
    }

    public function findDefault(): ?DomainData
    {
        if (!$this->tableExists()) {
            return null;
        }

        $stmt = $this->pdo->query('SELECT * FROM domains WHERE is_default = 1 LIMIT 1');

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? DomainData::fromRow($row) : null;
    }

    public function countLinksUsingDomain(int $id): int
    {
        if (!$this->tableExists()) {
            return 0;
        }

        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM urls WHERE domain_id = :id AND deleted_at IS NULL',
        );
        $stmt->execute(['id' => $id]);

        return (int) $stmt->fetchColumn();
    }

    public function domainExists(string $domain, ?int $excludeId = null): bool
    {
        if (!$this->tableExists()) {
            return false;
        }

        if ($excludeId !== null) {
            $stmt = $this->pdo->prepare(
                'SELECT COUNT(*) FROM domains WHERE domain = :domain AND id != :id',
            );
            $stmt->execute(['domain' => $domain, 'id' => $excludeId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM domains WHERE domain = :domain');
            $stmt->execute(['domain' => $domain]);
        }

        return (int) $stmt->fetchColumn() > 0;
    }

    // ------------------------------------------------------------------
    //  Write methods — require the table to exist
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $data Column-value pairs.
     *
     * @return int The last inserted ID.
     */
    public function insert(array $data): int
    {
        $this->requireTable();

        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_map(
            static fn(string $col): string => ":{$col}",
            array_keys($data),
        ));

        $stmt = $this->pdo->prepare("INSERT INTO domains ({$columns}) VALUES ({$placeholders})");
        $stmt->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param int                  $id   The domain ID.
     * @param array<string, mixed> $data Column-value pairs to update.
     */
    public function update(int $id, array $data): void
    {
        $this->requireTable();

        $sets = implode(', ', array_map(
            static fn(string $col): string => "{$col} = :{$col}",
            array_keys($data),
        ));

        $data['id'] = $id;

        $stmt = $this->pdo->prepare("UPDATE domains SET {$sets} WHERE id = :id");
        $stmt->execute($data);
    }

    public function delete(int $id): void
    {
        $this->requireTable();

        $stmt = $this->pdo->prepare('DELETE FROM domains WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function setDefault(int $id): void
    {
        $this->requireTable();

        $this->pdo->beginTransaction();

        try {
            $this->pdo->exec('UPDATE domains SET is_default = 0 WHERE is_default = 1');

            $stmt = $this->pdo->prepare('UPDATE domains SET is_default = 1 WHERE id = :id');
            $stmt->execute(['id' => $id]);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ------------------------------------------------------------------
    //  Table-existence helpers
    // ------------------------------------------------------------------

    /**
     * Check whether the domains table exists (cached per request).
     */
    private function tableExists(): bool
    {
        if ($this->tableExists !== null) {
            return $this->tableExists;
        }

        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'domains'",
        );
        $stmt->execute();
        $this->tableExists = (int) $stmt->fetchColumn() > 0;

        return $this->tableExists;
    }

    /**
     * Throw if the table is missing — used by write methods.
     */
    private function requireTable(): void
    {
        if (!$this->tableExists()) {
            throw new \RuntimeException(
                'The "domains" table does not exist. Please run the database migration first.',
            );
        }
    }
}
