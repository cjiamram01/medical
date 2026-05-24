<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';

class SuppliersController {
    private PDO $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function index(): void {
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $limit  = min(100, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;
        $search = $_GET['search'] ?? '';

        $where  = '';
        $params = [];

        if ($search !== '') {
            $where  = "WHERE supplier_name LIKE :s OR code LIKE :s2";
            $params = [':s' => "%$search%", ':s2' => "%$search%"];
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM suppliers $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare("SELECT * FROM suppliers $where ORDER BY id DESC LIMIT :limit OFFSET :offset");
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

    public function show(int $id): void {
        $stmt = $this->db->prepare("SELECT * FROM suppliers WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $s = $stmt->fetch();
        if (!$s) Response::notFound('Supplier not found');
        Response::success($s);
    }

    public function store(): void {
        $body = $this->getBody();
        if (empty($body['supplier_name'])) Response::error("Field 'supplier_name' is required");

        $code = 'SUP-' . strtoupper(substr(md5(uniqid()), 0, 8));

        $stmt = $this->db->prepare("
            INSERT INTO suppliers (code, supplier_name, address, district, province, tel_no, email, created_date)
            VALUES (:code, :supplier_name, :address, :district, :province, :tel_no, :email, NOW())
        ");
        $stmt->execute([
            ':code'          => $code,
            ':supplier_name' => $body['supplier_name'],
            ':address'       => $body['address']  ?? null,
            ':district'      => $body['district'] ?? null,
            ':province'      => $body['province'] ?? null,
            ':tel_no'        => $body['tel_no']   ?? null,
            ':email'         => $body['email']    ?? null,
        ]);

        $this->show((int)$this->db->lastInsertId());
    }

    public function update(int $id): void {
        $body = $this->getBody();

        $stmt = $this->db->prepare("SELECT id FROM suppliers WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Supplier not found');

        $stmt = $this->db->prepare("
            UPDATE suppliers SET
                supplier_name = COALESCE(:supplier_name, supplier_name),
                address       = COALESCE(:address,       address),
                district      = COALESCE(:district,      district),
                province      = COALESCE(:province,      province),
                tel_no        = COALESCE(:tel_no,        tel_no),
                email         = COALESCE(:email,         email)
            WHERE id = :id
        ");
        $stmt->execute([
            ':supplier_name' => $body['supplier_name'] ?? null,
            ':address'       => $body['address']       ?? null,
            ':district'      => $body['district']      ?? null,
            ':province'      => $body['province']      ?? null,
            ':tel_no'        => $body['tel_no']        ?? null,
            ':email'         => $body['email']         ?? null,
            ':id'            => $id,
        ]);

        $this->show($id);
    }

    public function destroy(int $id): void {
        $stmt = $this->db->prepare("SELECT id FROM suppliers WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Supplier not found');

        $this->db->prepare("DELETE FROM suppliers WHERE id = :id")->execute([':id' => $id]);
        Response::success(null, 'Supplier deleted');
    }

    /** GET /suppliers/search?q= */
    public function search(): void {
        $q = trim($_GET['q'] ?? '');

        if ($q === '') {
            Response::success([]);
            return;
        }

        $stmt = $this->db->prepare("
            SELECT id, code, supplier_name, province, tel_no
            FROM suppliers
            WHERE code LIKE :q OR supplier_name LIKE :q2
            ORDER BY supplier_name ASC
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
