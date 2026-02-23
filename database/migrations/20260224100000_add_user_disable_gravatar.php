<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddUserDisableGravatar extends AbstractMigration
{
    public function up(): void
    {
        $this->table('users')
            ->addColumn('disable_gravatar', 'boolean', [
                'default' => false,
                'null' => false,
                'after' => 'avatar_path',
            ])
            ->update();
    }

    public function down(): void
    {
        $this->table('users')
            ->removeColumn('disable_gravatar')
            ->update();
    }
}
