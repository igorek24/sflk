<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddUserRateLimitExempt extends AbstractMigration
{
    public function up(): void
    {
        $this->table('users')
            ->addColumn('rate_limit_exempt', 'boolean', [
                'default' => false,
                'null' => false,
                'after' => 'custom_alias_expiry_exempt',
            ])
            ->update();
    }

    public function down(): void
    {
        $this->table('users')
            ->removeColumn('rate_limit_exempt')
            ->update();
    }
}
