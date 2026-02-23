<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddSmtpCertSettings extends AbstractMigration
{
    public function up(): void
    {
        $defaults = [
            'smtp_verify_peer' => '1',
            'smtp_allow_self_signed' => '0',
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
        $this->execute(
            "DELETE FROM site_settings WHERE `key` IN ('smtp_verify_peer','smtp_allow_self_signed')",
        );
    }
}
