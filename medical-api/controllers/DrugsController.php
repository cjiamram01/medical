<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';

class DrugsController {
    private PDO $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    /** GET /drugs/price?drug_code= */
    public function getPriceByCode(): void {
        $code = trim($_GET['drug_code'] ?? '');
        if ($code === '') {
            Response::error("Parameter 'drug_code' is required");
            return;
        }
        $price = $this->fetchPriceByCode($code);
        if ($price === null) Response::notFound('Drug not found');
        Response::success(['drug_code' => $code, 'unit_price' => $price]);
    }

    private function fetchPriceByCode(string $code): ?float {
        $stmt = $this->db->prepare('SELECT unit_price FROM drugs_store WHERE drug_code = :code LIMIT 1');
        $stmt->execute([':code' => $code]);
        $row = $stmt->fetch();
        return $row ? (float)$row['unit_price'] : null;
    }

    private function getByCode(string $code): ?string {
        $stmt = $this->db->prepare('SELECT drug_type FROM drug_type WHERE code = :code LIMIT 1');
        $stmt->execute([':code' => $code]);
        $row = $stmt->fetch();
        return $row ? $row['drug_type'] : null;
    }

    /** GET /drugs */
    public function index(): void {
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $limit  = min(100, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;
        $search = $_GET['search'] ?? '';

        $where  = '';
        $params = [];

        if ($search !== '') {
            $where  = "WHERE ds.drug_name LIKE :s OR ds.drug_code LIKE :s2";
            $params = [':s' => "%$search%", ':s2' => "%$search%"];
        }

        // low_stock filter
        if (isset($_GET['low_stock']) && $_GET['low_stock'] === '1') {
            $where = $where ? "$where AND ds.stock <= ds.min_stock" : "WHERE ds.stock <= ds.min_stock";
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM drugs_store ds $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare("
            SELECT ds.*, dt.drug_type AS drug_type_name
            FROM drugs_store ds
            LEFT JOIN drug_type dt ON dt.code = ds.drug_type
            $where
            ORDER BY ds.id DESC
            LIMIT :limit OFFSET :offset
        ");
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        Response::success([
            'items'       => $stmt->fetchAll(),
            'total'       => $total,
            'page'        => $page,
            'limit'       => $limit,
            'total_pages' => (int)ceil($total / $limit),
        ]);
    }

    /** GET /drugs/{id} */
    public function show(int $id): void {
        $stmt = $this->db->prepare("
            SELECT ds.*, dt.drug_type AS drug_type_name
            FROM drugs_store ds
            LEFT JOIN drug_type dt ON dt.code = ds.drug_type
            WHERE ds.id = :id
        ");
        $stmt->execute([':id' => $id]);
        $drug = $stmt->fetch();
        if (!$drug) Response::notFound('Drug not found');
        Response::success($drug);
    }

    /** POST /drugs */
    public function store(): void {
        $body     = $this->getBody();
        $required = ['drug_name', 'drug_type', 'unit'];
        foreach ($required as $field) {
            if (empty($body[$field])) Response::error("Field '$field' is required");
        }

        $code = 'DRG-' . strtoupper(substr(md5(uniqid()), 0, 8));

        $stmt = $this->db->prepare("
            INSERT INTO drugs_store (
                    drug_code,
                    drug_name,
                    drug_type,
                    unit,
                    min_stock,
                    stock,
                    bar_code,
                    unit_price,
                    expire_day,
                    created_date,
                    updated_date
            )
            VALUES (
                    :drug_code,
                    :drug_name,
                    :drug_type,
                    :unit,
                    :min_stock,
                    :stock,
                    :bar_code,
                    :unit_price,
                    :expire_day,
                    NOW(),
                    NOW()
            )
        ");
        $stmt->execute([
            ':drug_code' => $code,
            ':drug_name' => $body['drug_name'],
            ':drug_type' => $body['drug_type'],
            ':unit'      => $body['unit'],
            ':min_stock' => $body['min_stock'] ?? 0,
            ':stock'     => $body['stock']     ?? 0,
            ':bar_code'  => $body['bar_code']  ?? null,
            ':unit_price' => $body['unit_price'] ?? 0,
            ':expire_day' => $body['expire_day'] ?? 0,
        ]);

        $this->show((int)$this->db->lastInsertId());
    }

    /** PUT /drugs/{id} */
    public function update(int $id): void {
        $body = $this->getBody();

        $stmt = $this->db->prepare("SELECT id FROM drugs_store WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Drug not found');

        $stmt = $this->db->prepare("
            UPDATE drugs_store SET
                drug_name    = COALESCE(:drug_name, drug_name),
                drug_type    = COALESCE(:drug_type, drug_type),
                unit         = COALESCE(:unit,      unit),
                min_stock    = COALESCE(:min_stock,  min_stock),
                stock        = COALESCE(:stock,      stock),
                bar_code     = COALESCE(:bar_code,   bar_code),
                unit_price   = COALESCE(:unit_price, unit_price),
                expire_day   = COALESCE(:expire_day, expire_day),
                updated_date = NOW()
            WHERE id = :id
        ");
        $stmt->execute([
            ':drug_name' => $body['drug_name'] ?? null,
            ':drug_type' => $body['drug_type'] ?? null,
            ':unit'      => $body['unit']      ?? null,
            ':min_stock' => $body['min_stock'] ?? null,
            ':stock'     => $body['stock']     ?? null,
            ':bar_code'  => $body['bar_code']  ?? null,
            ':unit_price' => $body['unit_price'] ?? null,
            ':expire_day' => $body['expire_day'] ?? 0,
            ':id'        => $id,
        ]);

        $this->show($id);
    }

    /** DELETE /drugs/{id} */
    public function destroy(int $id): void {
        $stmt = $this->db->prepare("SELECT id FROM drugs_store WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Drug not found');

        $this->db->prepare("DELETE FROM drugs_store WHERE id = :id")->execute([':id' => $id]);
        Response::success(null, 'Drug deleted successfully');
    }

    /** GET /drugs/expire-day?drug_code= */
    public function getExpireDay(): void {
        $drug_code = trim($_GET['drug_code'] ?? '');
        if ($drug_code === '') {
            Response::error("Parameter 'drug_code' is required");
            return;
        }

        $stmt = $this->db->prepare('SELECT drug_code, drug_name, expire_day, unit_price FROM drugs_store WHERE drug_code = :drug_code LIMIT 1');
        $stmt->execute([':drug_code' => $drug_code]);
        $row = $stmt->fetch();

        if (!$row) Response::notFound('Drug not found');
        Response::success(['drug_code' => $row['drug_code'], 'drug_name' => $row['drug_name'], 'expire_day' => (int)$row['expire_day'], 'unit_price' => (float)$row['unit_price']]);
    }

    /** GET /drugs/search?q= */
    public function search(): void {
        $q = trim($_GET['q'] ?? '');

        if ($q === '') {
            Response::success([]);
            return;
        }

        $stmt = $this->db->prepare("
            SELECT drug_code, drug_name, unit, stock
            FROM drugs_store
            WHERE drug_code LIKE :q OR drug_name LIKE :q2
            ORDER BY drug_name ASC
            LIMIT 30
        ");
        $stmt->execute([':q' => "%$q%", ':q2' => "%$q%"]);
        Response::success($stmt->fetchAll());
    }

    private function getBody(): array {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        if (json_last_error() !== JSON_ERROR_NONE) Response::error('Invalid JSON body');
        return $body;
    }
}
