<?php

declare(strict_types=1);

namespace App\Domain\User\Repository;

use App\Domain\User\Data\UserData;
use PDO;

/**
 * Repository for user account CRUD operations and authentication helpers.
 *
 * Every query uses PDO prepared statements to prevent SQL injection.
 */
final class UserRepository
{
    /**
     * @param PDO $pdo The database connection.
     */
    public function __construct(
        private readonly PDO $pdo,
    ) {
    }

    /**
     * Find a user by primary key.
     *
     * @param int $id The user ID.
     *
     * @return UserData|null The user data or null if not found.
     */
    public function findById(int $id): ?UserData
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? UserData::fromRow($row) : null;
    }

    /**
     * Find a user by email address.
     *
     * @param string $email The email to look up.
     *
     * @return UserData|null The user data or null if not found.
     */
    public function findByEmail(string $email): ?UserData
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? UserData::fromRow($row) : null;
    }

    /**
     * Find a user by username.
     *
     * @param string $username The username to look up.
     *
     * @return UserData|null The user data or null if not found.
     */
    public function findByUsername(string $username): ?UserData
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE username = :username');
        $stmt->execute(['username' => $username]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? UserData::fromRow($row) : null;
    }

    /**
     * Check if a user with the given email already exists.
     */
    public function existsByEmail(string $email): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Check if a user with the given username already exists.
     */
    public function existsByUsername(string $username): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Find a user by either email or username (for login forms).
     *
     * @param string $login The email or username to look up.
     *
     * @return UserData|null The user data or null if not found.
     */
    public function findByEmailOrUsername(string $login): ?UserData
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = :login1 OR username = :login2 LIMIT 1');
        $stmt->execute(['login1' => $login, 'login2' => $login]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? UserData::fromRow($row) : null;
    }

    /**
     * Insert a new user record.
     *
     * @param array<string, mixed> $data Column-value pairs to insert.
     *
     * @return int The last inserted ID.
     */
    public function insert(array $data): int
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_map(static fn(string $col): string => ":{$col}", array_keys($data)));

        $sql = "INSERT INTO users ({$columns}) VALUES ({$placeholders})";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update an existing user record.
     *
     * @param int                  $id   The user ID.
     * @param array<string, mixed> $data Column-value pairs to update.
     */
    public function update(int $id, array $data): void
    {
        $sets = implode(', ', array_map(static fn(string $col): string => "{$col} = :{$col}", array_keys($data)));

        $sql = "UPDATE users SET {$sets} WHERE id = :id";

        $data['id'] = $id;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($data);
    }

    /**
     * Permanently delete a user record.
     *
     * @param int $id The user ID.
     */
    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * List all users with optional search and role filtering.
     *
     * @param int         $limit  Maximum rows to return.
     * @param int         $offset Number of rows to skip.
     * @param string|null $search Optional search term matched against username and email.
     * @param string|null $role   Optional role filter.
     *
     * @return UserData[] List of matching user records.
     */
    public function findAll(int $limit = 20, int $offset = 0, ?string $search = null, ?string $role = null): array
    {
        $where = 'WHERE 1=1';
        $params = [];

        if ($search !== null && $search !== '') {
            $where .= ' AND (username LIKE :search1 OR email LIKE :search2)';
            $params['search1'] = "%{$search}%";
            $params['search2'] = "%{$search}%";
        }

        if ($role !== null && $role !== '') {
            $where .= ' AND role = :role';
            $params['role'] = $role;
        }

        $sql = "SELECT * FROM users {$where} ORDER BY created_at DESC LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(UserData::fromRow(...), $rows);
    }

    /**
     * Count all users with optional search and role filtering.
     *
     * @param string|null $search Optional search term matched against username and email.
     * @param string|null $role   Optional role filter.
     *
     * @return int The total count.
     */
    public function countAll(?string $search = null, ?string $role = null): int
    {
        $where = 'WHERE 1=1';
        $params = [];

        if ($search !== null && $search !== '') {
            $where .= ' AND (username LIKE :search1 OR email LIKE :search2)';
            $params['search1'] = "%{$search}%";
            $params['search2'] = "%{$search}%";
        }

        if ($role !== null && $role !== '') {
            $where .= ' AND role = :role';
            $params['role'] = $role;
        }

        $sql = "SELECT COUNT(*) FROM users {$where}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Increment the failed login attempt counter for a user.
     *
     * @param int $id The user ID.
     */
    public function incrementFailedLogin(int $id): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET failed_login_attempts = failed_login_attempts + 1 WHERE id = :id',
        );
        $stmt->execute(['id' => $id]);
    }

    /**
     * Reset the failed login attempt counter to zero.
     *
     * @param int $id The user ID.
     */
    public function resetFailedLogin(int $id): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET failed_login_attempts = 0, locked_until = NULL WHERE id = :id',
        );
        $stmt->execute(['id' => $id]);
    }

    /**
     * Lock a user account until a specified timestamp.
     *
     * @param int    $id    The user ID.
     * @param string $until The datetime string until which the account is locked (Y-m-d H:i:s).
     */
    public function lockAccount(int $id, string $until): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET locked_until = :until WHERE id = :id');
        $stmt->execute(['id' => $id, 'until' => $until]);
    }

    /**
     * Mark a user's email as verified by setting the email_verified_at timestamp.
     *
     * @param int $id The user ID.
     */
    public function verifyEmail(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET email_verified_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * Update the remember-me token hash for a user.
     *
     * @param int    $userId      The user ID.
     * @param string $hashedToken The SHA-256 hash of the token.
     */
    public function updateRememberToken(int $userId, string $hashedToken): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET remember_token = :token WHERE id = :id');
        $stmt->execute(['token' => $hashedToken, 'id' => $userId]);
    }

    /**
     * Find a user by their remember-me token hash.
     *
     * @param string $hashedToken The SHA-256 hash of the token.
     *
     * @return UserData|null The user data or null if not found.
     */
    public function findByRememberToken(string $hashedToken): ?UserData
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE remember_token = :token AND is_active = 1');
        $stmt->execute(['token' => $hashedToken]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? UserData::fromRow($row) : null;
    }
}
