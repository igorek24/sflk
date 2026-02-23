<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddDomainsTable extends AbstractMigration
{
    public function change(): void
    {
        // Domains table — use BIGINT UNSIGNED PK to match urls.domain_id FK type
        $this->table('domains', ['id' => false, 'primary_key' => ['id'], 'signed' => false])
            ->addColumn('id', 'biginteger', ['identity' => true, 'signed' => false])
            ->addColumn('domain', 'string', ['limit' => 255])
            ->addColumn('is_default', 'boolean', ['default' => false])
            ->addColumn('is_active', 'boolean', ['default' => true])
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['domain'], ['unique' => true])
            ->create();

        // Add domain_id column to urls table
        $this->table('urls')
            ->addColumn('domain_id', 'biginteger', [
                'null' => true,
                'signed' => false,
                'after' => 'user_id',
            ])
            ->addIndex(['domain_id'])
            ->addForeignKey('domain_id', 'domains', 'id', [
                'delete' => 'SET_NULL',
                'update' => 'CASCADE',
            ])
            ->update();
    }
}
