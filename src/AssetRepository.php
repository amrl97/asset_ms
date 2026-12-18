<?php

declare(strict_types=1);

class AssetRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function getCategories(): array
    {
        $stmt = $this->pdo->query('SELECT id, name, code FROM categories ORDER BY name ASC');

        return $stmt->fetchAll();
    }

    public function getLocations(): array
    {
        $stmt = $this->pdo->query('SELECT id, name FROM locations ORDER BY name ASC');

        return $stmt->fetchAll();
    }

    public function getSuppliers(): array
    {
        $stmt = $this->pdo->query('SELECT id, name FROM suppliers ORDER BY name ASC');

        return $stmt->fetchAll();
    }

    public function getUsers(): array
    {
        $stmt = $this->pdo->query("SELECT id, fullname FROM users WHERE is_active = 1 ORDER BY fullname ASC");

        return $stmt->fetchAll();
    }

    public function findSupplierByName(string $name): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, contact, email FROM suppliers WHERE name = :name LIMIT 1');
        $stmt->execute([':name' => $name]);

        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function createSupplier(string $name, string $contact = '', string $email = ''): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO suppliers (name, contact, email, created_at, updated_at) VALUES (:name, :contact, :email, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)');
        $stmt->execute([':name' => $name, ':contact' => $contact !== '' ? $contact : null, ':email' => $email !== '' ? $email : null]);

        return (int) $this->pdo->lastInsertId();
    }

    public function findUserByName(string $name): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, fullname FROM users WHERE fullname = :name LIMIT 1');
        $stmt->execute([':name' => $name]);

        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function getCategoryCodeById(int $id): ?string
    {
        $stmt = $this->pdo->prepare('SELECT code FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row['code'] ?? null;
    }

    public function getNextAssetSequence(string $companyCode, string $categoryCode, string $year): int
    {
        // Sequence is scoped to company + category + year so each category gets its own 0001, 0002, ...
        $prefix = $companyCode . '/' . $categoryCode . '/' . $year . '/';
        $stmt = $this->pdo->prepare(
            'SELECT MAX(CAST(RIGHT(asset_tags, 4) AS UNSIGNED)) AS max_seq
             FROM assets
             WHERE asset_tags LIKE :prefix'
        );
        $stmt->execute([':prefix' => $prefix . '%']);

        $maxSeq = $stmt->fetchColumn();

        return ((int) $maxSeq) + 1;
    }

    public function getSupplierById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, contact, email FROM suppliers WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);

        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function getUserById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, fullname FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);

        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function list(string $search = '', string $status = ''): array
    {
        $conditions = [];
        $params = [];

        if ($search !== '') {
            $conditions[] = '(a.asset_tags LIKE :search OR a.name LIKE :search OR c.name LIKE :search OR l.name LIKE :search OR u.fullname LIKE :search OR s.name LIKE :search OR a.serial_no LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }

        if ($status !== '') {
            $conditions[] = 'a.status = :status';
            $params[':status'] = $status;
        }

        $whereClause = '';
        if ($conditions !== []) {
            $whereClause = 'WHERE ' . implode(' AND ', $conditions);
        }

        $sql = "
            SELECT
                a.id,
                a.asset_tags,
                a.name,
                a.serial_no,
                a.brand,
                a.model,
                a.purchase_date,
                a.warranty_end,
                a.status,
                a.asset_condition,
                c.id AS category_id,
                c.name AS category_name,
                l.id AS location_id,
                l.name AS location_name,
                s.id AS supplier_id,
                s.name AS supplier_name,
                u.id AS owner_id,
                u.fullname AS owner_name
            FROM assets a
            LEFT JOIN categories c ON c.id = a.category_id
            LEFT JOIN locations l ON l.id = a.location_id
            LEFT JOIN suppliers s ON s.id = a.supplier_id
            LEFT JOIN assignments ass ON ass.asset_id = a.id AND ass.actual_return IS NULL
            LEFT JOIN users u ON u.id = ass.assigned_to
            $whereClause
            ORDER BY a.id DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "
            SELECT
                a.id,
                a.asset_tags,
                a.category_id,
                a.supplier_id,
                a.location_id,
                a.name,
                a.serial_no,
                a.model,
                a.brand,
                a.purchase_date,
                a.warranty_end,
                a.specs,
                a.status,
                a.asset_condition,
                ass.assigned_to AS owner_id
            FROM assets a
            LEFT JOIN assignments ass ON ass.asset_id = a.id AND ass.actual_return IS NULL
            WHERE a.id = :id
            LIMIT 1
            "
        );
        $stmt->execute([':id' => $id]);
        $asset = $stmt->fetch();

        return $asset ?: null;
    }

    public function create(array $data): void
    {
        $this->pdo->beginTransaction();
        $stmt = $this->pdo->prepare(
            'INSERT INTO assets (asset_tags, category_id, supplier_id, location_id, name, serial_no, model, brand, purchase_date, warranty_end, specs, status, asset_condition, created_at, updated_at)
             VALUES (:asset_tags, :category_id, :supplier_id, :location_id, :name, :serial_no, :model, :brand, :purchase_date, :warranty_end, :specs, :status, :asset_condition, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
        );

        $stmt->execute([
            ':asset_tags' => $data['asset_tags'],
            ':category_id' => $data['category_id'],
            ':supplier_id' => $data['supplier_id'] !== '' ? $data['supplier_id'] : null,
            ':location_id' => $data['location_id'],
            ':name' => $data['name'],
            ':serial_no' => $data['serial_no'] !== '' ? $data['serial_no'] : null,
            ':model' => $data['model'] !== '' ? $data['model'] : null,
            ':brand' => $data['brand'] !== '' ? $data['brand'] : null,
            ':purchase_date' => $data['purchase_date'] !== '' ? $data['purchase_date'] : null,
            ':warranty_end' => $data['warranty_end'] !== '' ? $data['warranty_end'] : null,
            ':specs' => $data['specs'] !== '' ? $data['specs'] : null,
            ':status' => $data['status'],
            ':asset_condition' => $data['asset_condition'],
        ]);

        $assetId = (int) $this->pdo->lastInsertId();

        // Generate asset tag if not provided: COMPANY/CATEGORYCODE/YEAR/0001
        if (!isset($data['asset_tags']) || $data['asset_tags'] === '') {
            $company = defined('COMPANY_CODE') ? COMPANY_CODE : 'COMP';
            $categoryCode = $this->getCategoryCodeById((int) $data['category_id']) ?? 'CAT';
            $year = '';
            if (!empty($data['purchase_date'])) {
                $year = substr($data['purchase_date'], 0, 4);
            }
            if ($year === '') {
                $year = date('Y');
            }

            $sequence = $this->getNextAssetSequence($company, $categoryCode, $year);
            $generated = sprintf('%s/%s/%s/%04d', $company, $categoryCode, $year, $sequence);
            $this->pdo->prepare('UPDATE assets SET asset_tags = :asset_tags WHERE id = :id')
                ->execute([':asset_tags' => $generated, ':id' => $assetId]);
        }

        $this->pdo->commit();
    }

    public function update(int $id, array $data): void
    {
        $this->pdo->beginTransaction();

        $stmt = $this->pdo->prepare(
            'UPDATE assets
             SET asset_tags = :asset_tags,
                 category_id = :category_id,
                 supplier_id = :supplier_id,
                 location_id = :location_id,
                 name = :name,
                 serial_no = :serial_no,
                 model = :model,
                 brand = :brand,
                 purchase_date = :purchase_date,
                 warranty_end = :warranty_end,
                 specs = :specs,
                 status = :status,
                 asset_condition = :asset_condition,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );

        $stmt->execute([
            ':id' => $id,
            ':asset_tags' => $data['asset_tags'],
            ':category_id' => $data['category_id'],
            ':supplier_id' => $data['supplier_id'] !== '' ? $data['supplier_id'] : null,
            ':location_id' => $data['location_id'],
            ':name' => $data['name'],
            ':serial_no' => $data['serial_no'] !== '' ? $data['serial_no'] : null,
            ':model' => $data['model'] !== '' ? $data['model'] : null,
            ':brand' => $data['brand'] !== '' ? $data['brand'] : null,
            ':purchase_date' => $data['purchase_date'] !== '' ? $data['purchase_date'] : null,
            ':warranty_end' => $data['warranty_end'] !== '' ? $data['warranty_end'] : null,
            ':specs' => $data['specs'] !== '' ? $data['specs'] : null,
            ':status' => $data['status'],
            ':asset_condition' => $data['asset_condition'],
        ]);

        $this->pdo->prepare('UPDATE assignments SET actual_return = CURDATE() WHERE asset_id = :asset_id AND actual_return IS NULL')
            ->execute([':asset_id' => $id]);

        $this->pdo->commit();
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM assignments WHERE asset_id = :id');
        $stmt->execute([':id' => $id]);

        $stmt = $this->pdo->prepare('DELETE FROM assets WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
