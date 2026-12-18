<?php

declare(strict_types=1);

class UserRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function listAll(): array
    {
        $stmt = $this->pdo->query(
            'SELECT u.id, u.username, u.fullname, u.department_id, d.name AS department, u.email, u.phone, u.role, u.is_active, u.created_at, u.updated_at
             FROM users u
             LEFT JOIN departments d ON d.id = u.department_id
             ORDER BY u.id DESC'
        );

        return $stmt->fetchAll();
    }

    public function listForDepartment(string $departmentName): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.username, u.fullname, u.department_id, d.name AS department, u.email, u.phone, u.role, u.is_active, u.created_at, u.updated_at
             FROM users u
             LEFT JOIN departments d ON d.id = u.department_id
             WHERE d.name = :department_name
             ORDER BY u.id DESC'
        );

        $stmt->execute([':department_name' => $departmentName]);

        return $stmt->fetchAll();
    }

    public function listDepartmentNames(): array
    {
        $stmt = $this->pdo->query('SELECT name FROM departments ORDER BY name ASC');
        $rows = $stmt->fetchAll();

        return array_map(
            static fn (array $row): string => (string) $row['name'],
            $rows
        );
    }

    public function create(array $data): void
    {
        $departmentId = null;
        if (isset($data['department_id'])) {
            $departmentId = (int) $data['department_id'];
        } elseif (isset($data['department'])) {
            $departmentId = $this->getDepartmentIdByName((string) $data['department']);
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO users (username, fullname, department_id, email, phone, role, password, is_active, created_at, updated_at)
             VALUES (:username, :fullname, :department_id, :email, :phone, :role, :password, :is_active, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
        );

        $stmt->execute([
            ':username' => $data['username'],
            ':fullname' => $data['fullname'],
            ':department_id' => $departmentId,
            ':email' => $data['email'] !== '' ? $data['email'] : null,
            ':phone' => $data['phone'],
            ':role' => $data['role'],
            ':password' => $data['password'],
            ':is_active' => $data['is_active'],
        ]);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.username, u.fullname, u.department_id, d.name AS department, u.email, u.phone, u.role, u.password, u.is_active, u.password_changed, u.two_factor_secret, u.two_factor_enabled
             FROM users u
             LEFT JOIN departments d ON d.id = u.department_id
             WHERE u.id = :id
             LIMIT 1'
        );

        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();

        return $user !== false ? $user : null;
    }

    public function update(int $id, array $data): void
    {
        $departmentId = null;
        if (isset($data['department'])) {
            $departmentId = $this->getDepartmentIdByName((string) $data['department']);
        }

        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET fullname = :fullname, department_id = :department_id, email = :email,
                 phone = :phone, role = :role, is_active = :is_active, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );

        $stmt->execute([
            ':id' => $id,
            ':fullname' => $data['fullname'],
            ':department_id' => $departmentId,
            ':email' => $data['email'] !== '' ? $data['email'] : null,
            ':phone' => $data['phone'],
            ':role' => $data['role'],
            ':is_active' => $data['is_active'],
        ]);
    }

    public function getDepartmentIdByName(string $name): ?int
    {
        $stmt = $this->pdo->prepare('SELECT id FROM departments WHERE name = :name LIMIT 1');
        $stmt->execute([':name' => $name]);
        $row = $stmt->fetch();
        return $row !== false ? (int) $row['id'] : null;
    }

    public function updateProfile(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET fullname = :fullname, email = :email, phone = :phone, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );

        $stmt->execute([
            ':id' => $id,
            ':fullname' => $data['fullname'],
            ':email' => $data['email'] !== '' ? $data['email'] : null,
            ':phone' => $data['phone'],
        ]);

        if (isset($data['password']) && $data['password'] !== '') {
            $this->updatePassword($id, password_hash($data['password'], PASSWORD_DEFAULT));
        }
    }

    public function updatePassword(int $id, string $password): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET password = :password, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );

        $stmt->execute([
            ':id' => $id,
            ':password' => $password,
        ]);
    }

    public function markPasswordChanged(int $id, string $password): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET password = :password, password_changed = 1, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );

        $stmt->execute([
            ':id' => $id,
            ':password' => $password,
        ]);
    }

    public function enable2FA(int $id, string $secret): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET two_factor_secret = :secret, two_factor_enabled = 1, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );

        $stmt->execute([
            ':id' => $id,
            ':secret' => $secret,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
