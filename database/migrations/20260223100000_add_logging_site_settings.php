<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddLoggingSiteSettings extends AbstractMigration
{
    public function up(): void
    {
        $defaults = [
            'log_level' => 'info',
            'log_channel' => 'stack',
            'log_daily_days' => '14',
            'graylog_host' => '',
            'graylog_port' => '12201',
            'graylog_transport' => 'udp',
            'graylog_facility' => 'shortener',
        ];

        $stmt = $this->getAdapter()->getConnection()->prepare(
            'INSERT INTO site_settings (`key`, `value`) VALUES (:k, :v) '
            . 'ON DUPLICATE KEY UPDATE `key` = `key`',
        );

        foreach ($defaults as $key => $value) {
            $stmt->execute(['k' => $key, 'v' => $value]);
        }
    }

    public function down(): void
    {
        $keys = [
            'log_level',
            'log_channel',
            'log_daily_days',
            'graylog_host',
            'graylog_port',
            'graylog_transport',
            'graylog_facility',
        ];

        $this->execute(
            "DELETE FROM site_settings WHERE `key` IN ('"
            . implode("','", $keys)
            . "')",
        );
    }
}
