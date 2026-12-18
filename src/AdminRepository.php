<?php

declare(strict_types=1);

class AdminRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function listCategories(): array
    {
        $stmt = $this->pdo->query(
            'SELECT c.id, c.name, c.code, c.`type`, at.name AS type_name, c.description
             FROM categories c
             INNER JOIN types at ON at.id = c.`type`
             ORDER BY c.id DESC'
        );

        return $stmt->fetchAll();
    }

    public function listAssetTypes(): array
    {
        $stmt = $this->pdo->query('SELECT id, name FROM types ORDER BY id ASC');

        return $stmt->fetchAll();
    }

    public function createAssetType(array $data): void
    {
        $name = ucfirst(strtolower(trim($data['name'])));

        $stmt = $this->pdo->prepare(
            'INSERT INTO types (name, created_at, updated_at) VALUES (:name, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
        );

        $stmt->execute([
            ':name' => $name,
        ]);
    }

    public function findAssetTypeById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name FROM types WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function updateAssetType(int $id, array $data): void
    {
        $name = ucfirst(strtolower(trim($data['name'])));

        $stmt = $this->pdo->prepare('UPDATE types SET name = :name, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        $stmt->execute([
            ':id' => $id,
            ':name' => $name,
        ]);
    }

    public function deleteAssetType(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM types WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function createCategory(array $data): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO categories (name, code, description, `type`, created_at, updated_at)
             VALUES (:name, :code, :description, :type, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
        );

        $stmt->execute([
            ':name' => $data['name'],
            ':code' => strtoupper(trim((string) $data['code'])),
            ':description' => $data['description'] !== '' ? $data['description'] : null,
            ':type' => $data['type'],
        ]);
    }

    public function listSuppliers(): array
    {
        $stmt = $this->pdo->query('SELECT id, name, contact, email FROM suppliers ORDER BY id DESC');

        return $stmt->fetchAll();
    }

    public function findSupplierByName(string $name): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, contact, email FROM suppliers WHERE name = :name LIMIT 1');
        $stmt->execute([':name' => $name]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function createSupplier(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO suppliers (name, contact, email, created_at, updated_at)
             VALUES (:name, :contact, :email, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
        );

        $stmt->execute([
            ':name' => $data['name'],
            ':contact' => $data['contact'] !== '' ? $data['contact'] : null,
            ':email' => $data['email'] !== '' ? $data['email'] : null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function listLocations(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, name, type, district, state, postcode, address
             FROM locations
             ORDER BY id DESC'
        );

        return $stmt->fetchAll();
    }

    public function createLocation(array $data): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO locations (name, type, district, state, postcode, address, created_at, updated_at)
             VALUES (:name, :type, :district, :state, :postcode, :address, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
        );

        $stmt->execute([
            ':name' => $data['name'],
            ':type' => $data['type'],
            ':district' => $data['district'] !== '' ? $data['district'] : null,
            ':state' => $data['state'] !== '' ? $data['state'] : null,
            ':postcode' => $data['postcode'] !== '' ? $data['postcode'] : null,
            ':address' => $data['address'] !== '' ? $data['address'] : null,
        ]);
    }

    public function listDepartments(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, name, role
             FROM departments
             ORDER BY id DESC'
        );

        return $stmt->fetchAll();
    }

    public function createDepartment(array $data): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO departments (name, role, created_at, updated_at)
             VALUES (:name, :role, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
        );

        $stmt->execute([
            ':name' => $data['name'],
            ':role' => $data['role'] !== '' ? $data['role'] : null,
        ]);
    }

    public function listAssetsForSelect(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, asset_tags, name, status
             FROM assets
             ORDER BY asset_tags ASC'
        );

        return $stmt->fetchAll();
    }

    public function listActiveUsersForSelect(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, fullname, username
             FROM users
             WHERE is_active = 1
             ORDER BY fullname ASC'
        );

        return $stmt->fetchAll();
    }

    public function listAssignments(): array
    {
        $stmt = $this->pdo->query(
            'SELECT
                ass.id,
                ass.assigned_date,
                ass.expected_return,
                ass.actual_return,
                ass.notes,
                ass.handover_condition,
                a.asset_tags,
                a.name AS asset_name,
                u.fullname AS assigned_to,
                ab.fullname AS assigned_by_name
             FROM assignments ass
             INNER JOIN assets a ON a.id = ass.asset_id
             INNER JOIN users u ON u.id = ass.assigned_to
             INNER JOIN users ab ON ab.id = ass.assigned_by
             ORDER BY ass.id DESC'
        );

        return $stmt->fetchAll();
    }

    public function listAssignedAssetsForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                a.id,
                a.asset_tags,
                a.name,
                a.serial_no,
                a.brand,
                a.model,
                a.status,
                a.asset_condition,
                c.name AS category_name,
                l.name AS location_name,
                ass.assigned_date,
                ass.expected_return,
                ass.notes,
                ass.handover_condition
             FROM assignments ass
             INNER JOIN assets a ON a.id = ass.asset_id
             LEFT JOIN categories c ON c.id = a.category_id
             LEFT JOIN locations l ON l.id = a.location_id
             WHERE ass.assigned_to = :user_id
               AND ass.actual_return IS NULL
             ORDER BY ass.assigned_date DESC'
        );

        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function countAssets(): int
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) FROM assets');
        return (int) $stmt->fetchColumn();
    }

    public function countAssetsByStatus(): array
    {
        $stmt = $this->pdo->query(
            'SELECT status, COUNT(*) AS count
             FROM assets
             GROUP BY status'
        );
        return $stmt->fetchAll();
    }

    public function countAssetsByCondition(): array
    {
        $stmt = $this->pdo->query(
            'SELECT asset_condition AS asset_condition, COUNT(*) AS count
             FROM assets
             GROUP BY asset_condition'
        );
        return $stmt->fetchAll();
    }

    public function countAssetsByCategory(): array
    {
        $stmt = $this->pdo->query(
            'SELECT COALESCE(c.name, "Uncategorized") AS category_name, COUNT(a.id) AS count
             FROM assets a
             LEFT JOIN categories c ON c.id = a.category_id
             GROUP BY c.id, c.name
             ORDER BY count DESC'
        );
        return $stmt->fetchAll();
    }

    public function countAssetsByLocation(): array
    {
        $stmt = $this->pdo->query(
            'SELECT COALESCE(l.name, "Unknown Location") AS location_name, COUNT(a.id) AS count
             FROM assets a
             LEFT JOIN locations l ON l.id = a.location_id
             GROUP BY l.id, l.name
             ORDER BY count DESC'
        );
        return $stmt->fetchAll();
    }

    public function countAssetsByDepartment(): array
    {
        $stmt = $this->pdo->query(
            'SELECT COALESCE(d.name, "Unknown Department") AS department_name, COUNT(DISTINCT a.id) AS count
             FROM assets a
             INNER JOIN assignments ass ON ass.asset_id = a.id AND ass.actual_return IS NULL
             INNER JOIN users u ON u.id = ass.assigned_to
             LEFT JOIN departments d ON d.id = u.department_id
             GROUP BY d.id, d.name
             ORDER BY count DESC'
        );
        return $stmt->fetchAll();
    }

    public function countAssetsByPurchaseMonth(): array
    {
        $stmt = $this->pdo->query(
            'SELECT DATE_FORMAT(purchase_date, "%Y-%m") AS month, COUNT(*) AS count
             FROM assets
             WHERE purchase_date IS NOT NULL
             GROUP BY month
             ORDER BY month ASC'
        );
        return $stmt->fetchAll();
    }

    public function countActiveUsers(): int
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) FROM users WHERE is_active = 1');
        return (int) $stmt->fetchColumn();
    }

    public function countAssignments(): int
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) FROM assignments');
        return (int) $stmt->fetchColumn();
    }

    public function countMaintenances(): int
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) FROM maintenance');
        return (int) $stmt->fetchColumn();
    }

    public function listRecentAssignments(int $limit = 5): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                ass.id,
                a.asset_tags,
                a.name AS asset_name,
                u.fullname AS assigned_to,
                ass.assigned_date,
                ass.expected_return
             FROM assignments ass
             INNER JOIN assets a ON a.id = ass.asset_id
             INNER JOIN users u ON u.id = ass.assigned_to
             ORDER BY ass.assigned_date DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function listRecentMaintenance(int $limit = 5): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                m.id,
                a.asset_tags,
                a.name AS asset_name,
                m.date_performed,
                m.next_due,
                u.fullname AS performed_by_name
             FROM maintenance m
             INNER JOIN assets a ON a.id = m.asset_id
             LEFT JOIN users u ON u.id = m.performed_by
             ORDER BY m.date_performed DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function createAssignment(array $data): void
    {
        $this->pdo->beginTransaction();

        $stmt = $this->pdo->prepare(
            'INSERT INTO assignments (asset_id, assigned_to, assigned_by, assigned_date, expected_return, notes, handover_condition, updated_at)
             VALUES (:asset_id, :assigned_to, :assigned_by, :assigned_date, :expected_return, :notes, :handover_condition, CURRENT_TIMESTAMP)'
        );

        $stmt->execute([
            ':asset_id' => $data['asset_id'],
            ':assigned_to' => $data['user_id'] ?? $data['assigned_to'] ?? null,
            ':assigned_by' => $data['assigned_by'],
            ':assigned_date' => $data['assigned_date'],
            ':expected_return' => $data['expected_return'] !== '' ? $data['expected_return'] : null,
            ':notes' => $data['notes'] !== '' ? $data['notes'] : null,
            ':handover_condition' => $data['handover_condition'] !== '' ? $data['handover_condition'] : null,
        ]);

        $update = $this->pdo->prepare('UPDATE assets SET status = :status WHERE id = :asset_id');
        $update->execute([
            ':status' => 'assigned',
            ':asset_id' => $data['asset_id'],
        ]);

        $this->pdo->commit();
    }

    public function listMaintenances(): array
    {
        $stmt = $this->pdo->query(
            'SELECT
                m.id,
                m.description,
                m.cost,
                m.date_performed,
                m.next_due,
                a.asset_tags,
                a.name AS asset_name,
                u.fullname AS performed_by_name
             FROM maintenance m
             INNER JOIN assets a ON a.id = m.asset_id
             LEFT JOIN users u ON u.id = m.performed_by
             ORDER BY m.id DESC'
        );

        return $stmt->fetchAll();
    }

    public function createMaintenance(array $data): void
    {
        $this->pdo->beginTransaction();

        $stmt = $this->pdo->prepare(
            'INSERT INTO maintenance (asset_id, description, cost, date_performed, performed_by, next_due, created_at, updated_at)
             VALUES (:asset_id, :description, :cost, :date_performed, :performed_by, :next_due, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
        );

        $stmt->execute([
            ':asset_id' => $data['asset_id'],
            ':description' => $data['description'],
            ':cost' => $data['cost'] !== '' ? $data['cost'] : null,
            ':date_performed' => $data['date_performed'],
            ':performed_by' => $data['performed_by'] !== '' ? $data['performed_by'] : null,
            ':next_due' => $data['next_due'] !== '' ? $data['next_due'] : null,
        ]);

        $update = $this->pdo->prepare('UPDATE assets SET status = :status WHERE id = :asset_id');
        $update->execute([
            ':status' => 'maintenance',
            ':asset_id' => $data['asset_id'],
        ]);

        $this->pdo->commit();
    }

    // Category methods
    public function findCategoryById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.id, c.name, c.code, c.`type`, at.name AS type_name, c.description
             FROM categories c
             INNER JOIN types at ON at.id = c.`type`
             WHERE c.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function updateCategory(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE categories SET name = :name, code = :code, description = :description, `type` = :type, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute([
            ':id' => $id,
            ':name' => $data['name'],
            ':code' => strtoupper(trim((string) $data['code'])),
            ':description' => $data['description'] !== '' ? $data['description'] : null,
            ':type' => $data['type'],
        ]);
    }

    public function deleteCategory(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    // Supplier methods
    public function findSupplierById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, contact, email FROM suppliers WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function updateSupplier(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE suppliers SET name = :name, contact = :contact, email = :email, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute([
            ':id' => $id,
            ':name' => $data['name'],
            ':contact' => $data['contact'] !== '' ? $data['contact'] : null,
            ':email' => $data['email'] !== '' ? $data['email'] : null,
        ]);
    }

    public function deleteSupplier(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM suppliers WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    // Location methods
    public function findLocationById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, type, district, state, postcode, address FROM locations WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function updateLocation(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE locations SET name = :name, type = :type, district = :district, state = :state, postcode = :postcode, address = :address, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute([
            ':id' => $id,
            ':name' => $data['name'],
            ':type' => $data['type'],
            ':district' => $data['district'] !== '' ? $data['district'] : null,
            ':state' => $data['state'] !== '' ? $data['state'] : null,
            ':postcode' => $data['postcode'] !== '' ? $data['postcode'] : null,
            ':address' => $data['address'] !== '' ? $data['address'] : null,
        ]);
    }

    public function deleteLocation(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM locations WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    // Department methods
    public function findDepartmentById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, role FROM departments WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function updateDepartment(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE departments SET name = :name, role = :role, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute([
            ':id' => $id,
            ':name' => $data['name'],
            ':role' => $data['role'] !== '' ? $data['role'] : null,
        ]);
    }

    public function deleteDepartment(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM departments WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    // Assignment methods
    public function findAssignmentById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                ass.id,
                ass.asset_id,
                ass.assigned_to AS user_id,
                ass.assigned_by,
                ass.assigned_date,
                ass.expected_return,
                ass.actual_return,
                ass.notes,
                ass.handover_condition
             FROM assignments ass
             WHERE ass.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function updateAssignment(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE assignments SET assigned_to = :assigned_to, expected_return = :expected_return, notes = :notes, handover_condition = :handover_condition, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute([
            ':id' => $id,
            ':assigned_to' => $data['user_id'] ?? $data['assigned_to'] ?? null,
            ':expected_return' => $data['expected_return'] !== '' ? $data['expected_return'] : null,
            ':notes' => $data['notes'] !== '' ? $data['notes'] : null,
            ':handover_condition' => $data['handover_condition'] !== '' ? $data['handover_condition'] : null,
        ]);
    }

    public function deleteAssignment(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM assignments WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    // Maintenance methods
    public function findMaintenanceById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, asset_id, description, cost, date_performed, performed_by, next_due FROM maintenance WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function updateMaintenance(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE maintenance SET description = :description, cost = :cost, date_performed = :date_performed, performed_by = :performed_by, next_due = :next_due, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute([
            ':id' => $id,
            ':description' => $data['description'],
            ':cost' => $data['cost'] !== '' ? $data['cost'] : null,
            ':date_performed' => $data['date_performed'],
            ':performed_by' => $data['performed_by'] !== '' ? $data['performed_by'] : null,
            ':next_due' => $data['next_due'] !== '' ? $data['next_due'] : null,
        ]);
    }

    public function deleteMaintenance(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM maintenance WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
