<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';

class SymtomGroupController {
    private PDO $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    /** GET /symtom-groups */
    public function index(): void {
        $page   = max(1, (int)($_GET['page']  ?? 1));
        $limit  = min(100, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $search = $_GET['search'] ?? '';
        $where  = '';
        $params = [];

        if ($search !== '') {
            $where  = "WHERE code LIKE :s OR name_th LIKE :s2 OR name_en LIKE :s3";
            $params = [':s' => "%$search%", ':s2' => "%$search%", ':s3' => "%$search%"];
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM symtom_groups $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare("
            SELECT id, code,
                   CONCAT(name_th, IFNULL(CONCAT(' / ', name_en), '')) AS name,
                   name_th, name_en, description, status
            FROM symtom_groups $where
            ORDER BY code ASC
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

    /** GET /symtom-groups/{id} */
    public function show(int $id): void {
        $stmt = $this->db->prepare("
            SELECT id, code,
                   CONCAT(name_th, IFNULL(CONCAT(' / ', name_en), '')) AS name,
                   name_th, name_en, description, status
            FROM symtom_groups WHERE id = :id
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) Response::notFound('Symptom group not found');
        Response::success($row);
    }

    /** POST /symtom-groups */
    public function store(): void {
        $body = $this->getBody();
        if (empty($body['code']))    Response::error("Field 'code' is required");
        if (empty($body['name_th'])) Response::error("Field 'name_th' is required");

        $check = $this->db->prepare("SELECT id FROM symtom_groups WHERE code = :code");
        $check->execute([':code' => $body['code']]);
        if ($check->fetch()) Response::error('Symptom group code already exists');

        $stmt = $this->db->prepare("
            INSERT INTO symtom_groups (
                    code,
                    name_th,
                    name_en,
                    description,
                    status
              )
            VALUES (:code, :name_th, :name_en, :description, :status)
        ");
        $stmt->execute([
            ':code'    => $body['code'],
            ':name_th' => $body['name_th'],
            ':name_en' => $body['name_en'] ?? null,
            ':description' => $body['description'] ?? null,
            ':status' => $body['status'] ?? 1
        ]);

        $this->show((int)$this->db->lastInsertId());
    }

    /** PUT /symtom-groups/{id} */
    public function update(int $id): void {
        $body = $this->getBody();

        $stmt = $this->db->prepare("SELECT id FROM symtom_groups WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Symptom group not found');

        if (!empty($body['code'])) {
            $check = $this->db->prepare("SELECT id FROM symtom_groups WHERE code = :code AND id != :id");
            $check->execute([':code' => $body['code'], ':id' => $id]);
            if ($check->fetch()) Response::error('Symptom group code already exists');
        }

        $this->db->prepare("
            UPDATE symtom_groups SET
                code    = COALESCE(:code,    code),
                name_th = COALESCE(:name_th, name_th),
                name_en = COALESCE(:name_en, name_en),
                description = COALESCE(:description, description),
                status = COALESCE(:status, status)
            WHERE id = :id
        ")->execute([
            ':code'    => $body['code']    ?? null,
            ':name_th' => $body['name_th'] ?? null,
            ':name_en' => $body['name_en'] ?? null,
            ':description' => $body['description'] ?? null,
            ':status' => $body['status'] ?? null,
            ':id'      => $id,
        ]);

        $this->show($id);
    }

    /** DELETE /symtom-groups/{id} */
    public function destroy(int $id): void {
        $stmt = $this->db->prepare("SELECT id FROM symtom_groups WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Symptom group not found');

        $this->db->prepare("DELETE FROM symtom_groups WHERE id = :id")->execute([':id' => $id]);
        Response::success(null, 'Symptom group deleted successfully');
    }

    /** GET /symtom-groups/search?q= */
    public function search(): void {
        $q = trim($_GET['q'] ?? '');

        if ($q === '') {
            Response::success([]);
            return;
        }

        $stmt = $this->db->prepare("
            SELECT code,
                   CONCAT(name_th, IFNULL(CONCAT(' / ', name_en), '')) AS name,
                   name_th, name_en, description, status
            FROM symtom_groups
            WHERE code LIKE :q OR name_th LIKE :q2 OR name_en LIKE :q3
            ORDER BY code ASC
            LIMIT 30
        ");
        $stmt->execute([':q' => "%$q%", ':q2' => "%$q%", ':q3' => "%$q%"]);
        Response::success($stmt->fetchAll());
    }

    private function getBody(): array {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        if (json_last_error() !== JSON_ERROR_NONE) Response::error('Invalid JSON body');
        return $body;
    }
}
