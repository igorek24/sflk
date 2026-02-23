<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddApiDailyLimitSetting extends AbstractMigration
{
    public function up(): void
    {
        $stmt = $this->getAdapter()->getConnection()->prepare(
            'INSERT INTO site_settings (`key`, `value`) VALUES (:k, :v) '
            . 'ON DUPLICATE KEY UPDATE `key` = `key`',
        );

        $stmt->execute(['k' => 'api_daily_limit', 'v' => '500']);
    }

    public function down(): void
    {
        $this->execute("DELETE FROM site_settings WHERE `key` = 'api_daily_limit'");
    }
}
