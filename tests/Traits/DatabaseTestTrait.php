<?php

declare(strict_types=1);

namespace Tests\Traits;

use App\Domain\ApiKey\Data\ApiKeyData;
use App\Domain\Url\Data\UrlData;
use App\Domain\User\Data\UserData;
use App\Routing\JwtAuth;
use Odan\Session\SessionInterface;
use PDO;

trait DatabaseTestTrait
{
    protected function setUpDatabase(): void
    {
        // Destroy any lingering PHP session to prevent "Already started" errors
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        $pdo = $this->getPdo();

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        $pdo->exec('TRUNCATE TABLE clicks');
        $pdo->exec('TRUNCATE TABLE api_keys');
        $pdo->exec('TRUNCATE TABLE urls');
        $pdo->exec('TRUNCATE TABLE rate_limits');
        $pdo->exec('TRUNCATE TABLE password_resets');
        $pdo->exec('TRUNCATE TABLE email_verifications');
        $pdo->exec('TRUNCATE TABLE users');
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    protected function getPdo(): PDO
    {
        return $this->app->getContainer()->get(PDO::class);
    }

    protected function getJwtAuth(): JwtAuth
    {
        return $this->app->getContainer()->get(JwtAuth::class);
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array{user: UserData, password: string}
     */
    protected function createTestUser(array $overrides = []): array
    {
        $pdo = $this->getPdo();
        $password = $overrides['password'] ?? 'TestPass123!';

        $data = array_merge([
            'username' => 'testuser_' . bin2hex(random_bytes(4)),
            'email' => 'test_' . bin2hex(random_bytes(4)) . '@example.com',
            'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]),
            'role' => 'user',
            'is_active' => 1,
        ], $overrides);

        // Don't pass raw password to DB
        unset($data['password']);

        $stmt = $pdo->prepare(
            'INSERT INTO users (username, email, password_hash, role, is_active, created_at, updated_at)
             VALUES (:username, :email, :password_hash, :role, :is_active, NOW(), NOW())'
        );
        $stmt->execute([
            'username' => $data['username'],
            'email' => $data['email'],
            'password_hash' => $data['password_hash'],
            'role' => $data['role'],
            'is_active' => $data['is_active'],
        ]);

        $userId = (int) $pdo->lastInsertId();

        $row = $pdo->query("SELECT * FROM users WHERE id = {$userId}")->fetch(PDO::FETCH_ASSOC);
        $user = UserData::fromRow($row);

        return ['user' => $user, 'password' => $password];
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array{user: UserData, password: string}
     */
    protected function createAdminUser(array $overrides = []): array
    {
        return $this->createTestUser(array_merge(['role' => 'admin'], $overrides));
    }

    protected function getAuthToken(int $userId, string $role = 'user'): string
    {
        return $this->getJwtAuth()->createAccessToken($userId, $role);
    }

    protected function getRefreshToken(int $userId): string
    {
        return $this->getJwtAuth()->createRefreshToken($userId);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    protected function createTestLink(int $userId, array $overrides = []): UrlData
    {
        $pdo = $this->getPdo();
        $shortCode = $overrides['short_code'] ?? ('tst' . bin2hex(random_bytes(3)));

        $data = array_merge([
            'user_id' => $userId,
            'original_url' => 'https://example.com/' . bin2hex(random_bytes(4)),
            'short_code' => $shortCode,
            'custom_alias' => null,
            'title' => null,
            'password_hash' => null,
            'expires_at' => null,
            'is_active' => 1,
            'max_clicks' => null,
            'click_count' => 0,
        ], $overrides);

        $stmt = $pdo->prepare(
            'INSERT INTO urls (user_id, original_url, short_code, custom_alias, title, password_hash, expires_at, is_active, max_clicks, click_count, created_at, updated_at)
             VALUES (:user_id, :original_url, :short_code, :custom_alias, :title, :password_hash, :expires_at, :is_active, :max_clicks, :click_count, NOW(), NOW())'
        );
        $stmt->execute($data);

        $urlId = (int) $pdo->lastInsertId();
        $row = $pdo->query("SELECT * FROM urls WHERE id = {$urlId}")->fetch(PDO::FETCH_ASSOC);

        return UrlData::fromRow($row);
    }

    /**
     * @return array{raw_key: string, data: ApiKeyData}
     */
    protected function createTestApiKey(int $userId, array $overrides = []): array
    {
        $pdo = $this->getPdo();
        $rawKey = bin2hex(random_bytes(32));
        $keyHash = hash('sha256', $rawKey);
        $keyPrefix = substr($rawKey, 0, 8);

        $data = array_merge([
            'user_id' => $userId,
            'key_hash' => $keyHash,
            'key_prefix' => $keyPrefix,
            'name' => 'Test Key ' . bin2hex(random_bytes(2)),
            'expires_at' => null,
            'is_active' => 1,
        ], $overrides);

        $stmt = $pdo->prepare(
            'INSERT INTO api_keys (user_id, key_hash, key_prefix, name, expires_at, is_active, created_at)
             VALUES (:user_id, :key_hash, :key_prefix, :name, :expires_at, :is_active, NOW())'
        );
        $stmt->execute($data);

        $keyId = (int) $pdo->lastInsertId();
        $row = $pdo->query("SELECT * FROM api_keys WHERE id = {$keyId}")->fetch(PDO::FETCH_ASSOC);
        $apiKeyData = ApiKeyData::fromRow($row);

        return ['raw_key' => $rawKey, 'data' => $apiKeyData];
    }
}
