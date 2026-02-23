<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class InitialSchema extends AbstractMigration
{
    public function change(): void
    {
        // Users table
        $this->table('users', ['signed' => false])
            ->addColumn('username', 'string', ['limit' => 50])
            ->addColumn('email', 'string', ['limit' => 255])
            ->addColumn('password_hash', 'string', ['limit' => 255])
            ->addColumn('role', 'enum', ['values' => ['user', 'admin'], 'default' => 'user'])
            ->addColumn('is_active', 'boolean', ['default' => true])
            ->addColumn('email_verified_at', 'datetime', ['null' => true])
            ->addColumn('remember_token', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('failed_login_attempts', 'integer', ['default' => 0, 'signed' => false])
            ->addColumn('locked_until', 'datetime', ['null' => true])
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['username'], ['unique' => true])
            ->addIndex(['email'], ['unique' => true])
            ->addIndex(['role'])
            ->addIndex(['is_active'])
            ->create();

        // URLs table
        $this->table('urls', ['signed' => false])
            ->addColumn('user_id', 'biginteger', ['null' => true, 'signed' => false])
            ->addColumn('original_url', 'text')
            ->addColumn('short_code', 'string', ['limit' => 20])
            ->addColumn('custom_alias', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('title', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('notes', 'text', ['null' => true])
            ->addColumn('password_hash', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('expires_at', 'datetime', ['null' => true])
            ->addColumn('is_active', 'boolean', ['default' => true])
            ->addColumn('max_clicks', 'integer', ['null' => true, 'signed' => false])
            ->addColumn('click_count', 'biginteger', ['default' => 0, 'signed' => false])
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addColumn('deleted_at', 'datetime', ['null' => true])
            ->addIndex(['short_code'], ['unique' => true])
            ->addIndex(['custom_alias'], ['unique' => true])
            ->addIndex(['user_id'])
            ->addIndex(['is_active'])
            ->addIndex(['expires_at'])
            ->addIndex(['deleted_at'])
            ->addIndex(['created_at'])
            ->addForeignKey('user_id', 'users', 'id', ['delete' => 'SET_NULL', 'update' => 'CASCADE'])
            ->create();

        // Clicks table
        $this->table('clicks', ['signed' => false])
            ->addColumn('url_id', 'biginteger', ['signed' => false])
            ->addColumn('ip_address', 'string', ['limit' => 45])
            ->addColumn('user_agent', 'string', ['limit' => 500, 'null' => true])
            ->addColumn('referer', 'string', ['limit' => 2048, 'null' => true])
            ->addColumn('country_code', 'char', ['limit' => 2, 'null' => true])
            ->addColumn('country_name', 'string', ['limit' => 100, 'null' => true])
            ->addColumn('city', 'string', ['limit' => 100, 'null' => true])
            ->addColumn('device_type', 'enum', ['values' => ['desktop', 'mobile', 'tablet', 'bot'], 'null' => true])
            ->addColumn('browser', 'string', ['limit' => 100, 'null' => true])
            ->addColumn('os', 'string', ['limit' => 100, 'null' => true])
            ->addColumn('clicked_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['url_id'])
            ->addIndex(['clicked_at'])
            ->addIndex(['country_code'])
            ->addIndex(['device_type'])
            ->addIndex(['ip_address'])
            ->addForeignKey('url_id', 'urls', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();

        // API keys table
        $this->table('api_keys', ['signed' => false])
            ->addColumn('user_id', 'biginteger', ['signed' => false])
            ->addColumn('key_hash', 'string', ['limit' => 64])
            ->addColumn('key_prefix', 'string', ['limit' => 8])
            ->addColumn('name', 'string', ['limit' => 100])
            ->addColumn('last_used_at', 'datetime', ['null' => true])
            ->addColumn('expires_at', 'datetime', ['null' => true])
            ->addColumn('is_active', 'boolean', ['default' => true])
            ->addColumn('requests_today', 'integer', ['default' => 0, 'signed' => false])
            ->addColumn('requests_today_date', 'date', ['null' => true])
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['key_hash'], ['unique' => true])
            ->addIndex(['user_id'])
            ->addIndex(['key_prefix'])
            ->addIndex(['is_active'])
            ->addForeignKey('user_id', 'users', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();

        // Rate limits table
        $this->table('rate_limits', ['signed' => false])
            ->addColumn('identifier', 'string', ['limit' => 255])
            ->addColumn('type', 'enum', ['values' => ['anonymous_create', 'api_request', 'login_attempt', 'password_reset', 'authenticated_create']])
            ->addColumn('requests', 'integer', ['default' => 0, 'signed' => false])
            ->addColumn('window_start', 'datetime')
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['identifier', 'type', 'window_start'], ['unique' => true])
            ->addIndex(['window_start'])
            ->create();

        // Password resets table
        $this->table('password_resets', ['signed' => false])
            ->addColumn('email', 'string', ['limit' => 255])
            ->addColumn('token_hash', 'string', ['limit' => 64])
            ->addColumn('expires_at', 'datetime')
            ->addColumn('used_at', 'datetime', ['null' => true])
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['token_hash'], ['unique' => true])
            ->addIndex(['email'])
            ->addIndex(['expires_at'])
            ->create();

        // Email verifications table
        $this->table('email_verifications', ['signed' => false])
            ->addColumn('user_id', 'biginteger', ['signed' => false])
            ->addColumn('token_hash', 'string', ['limit' => 64])
            ->addColumn('expires_at', 'datetime')
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['token_hash'], ['unique' => true])
            ->addIndex(['user_id'])
            ->addForeignKey('user_id', 'users', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();

        // Site settings table
        $this->table('site_settings', ['id' => false, 'primary_key' => ['key']])
            ->addColumn('key', 'string', ['limit' => 100])
            ->addColumn('value', 'text', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->create();

        // Insert default site settings
        $this->table('site_settings')->insert([
            ['key' => 'site_name', 'value' => 'MyShortener'],
            ['key' => 'short_code_length', 'value' => '6'],
            ['key' => 'max_custom_alias_length', 'value' => '50'],
            ['key' => 'anonymous_shortening', 'value' => 'true'],
            ['key' => 'maintenance_mode', 'value' => 'false'],
        ])->saveData();
    }
}
