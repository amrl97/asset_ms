<?php

declare(strict_types=1);

class AuthRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function authenticate(string $username, string $password): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, username, fullname, role, password, password_changed, two_factor_secret, two_factor_enabled
             FROM users
             WHERE username = :username AND is_active = 1
             LIMIT 1'
        );

        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        if (!$user) {
            return null;
        }

        $storedPassword = (string) $user['password'];
        $isHashValid = password_verify($password, $storedPassword);
        $isLegacyPasswordValid = hash_equals($storedPassword, $password);

        if (!$isHashValid && !$isLegacyPasswordValid) {
            return null;
        }

        return [
            'id' => (int) $user['id'],
            'username' => (string) $user['username'],
            'fullname' => (string) $user['fullname'],
            'role' => (string) $user['role'],
            'password_changed' => (int) ($user['password_changed'] ?? 0),
            'two_factor_secret' => (string) ($user['two_factor_secret'] ?? ''),
            'two_factor_enabled' => (int) ($user['two_factor_enabled'] ?? 0),
        ];
    }
}
