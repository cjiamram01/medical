<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';

class ShiftTypeController {
    private PDO $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    /** GET /shift-types */
    public function index(): void {
        $page   = max(1, (int)($_GET['page']  ?? 1));
        $limit  = min(100, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $search = $_GET['search'] ?? '';
        $where  = '';
        $params = [];

        if ($search !== '') {
            $where  = "WHERE code LIKE :s OR shift_name LIKE :s2";
            $params = [':s' => "%$search%", ':s2' => "%$search%"];
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM shift_types $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT id, code, shift_name FROM shift_types $where ORDER BY code ASC LIMIT :limit OFFSET :offset"
        );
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

    /** GET /shift-types/{id} */
    public function show(int $id): void {
        $stmt = $this->db->prepare("SELECT id, code, shift_name FROM shift_types WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) Response::notFound('Shift type not found');
        Response::success($row);
    }

    /** POST /shift-types */
    public function store(): void {
        $body = $this->getBody();
        if (empty($body['code']))       Response::error("Field 'code' is required");
        if (empty($body['shift_name'])) Response::error("Field 'shift_name' is required");

        $check = $this->db->prepare("SELECT id FROM shift_types WHERE code = :code");
        $check->execute([':code' => $body['code']]);
        if ($check->fetch()) Response::error('Shift type code already exists');

        $stmt = $this->db->prepare(
            "INSERT INTO shift_types (code, shift_name) VALUES (:code, :shift_name)"
        );
        $stmt->execute([
            ':code'       => $body['code'],
            ':shift_name' => $body['shift_name'],
        ]);

        $this->show((int)$this->db->lastInsertId());
    }

    /** PUT /shift-types/{id} */
    public function update(int $id): void {
        $body = $this->getBody();

        $stmt = $this->db->prepare("SELECT id FROM shift_types WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Shift type not found');

        if (!empty($body['code'])) {
            $check = $this->db->prepare("SELECT id FROM shift_types WHERE code = :code AND id != :id");
            $check->execute([':code' => $body['code'], ':id' => $id]);
            if ($check->fetch()) Response::error('Shift type code already exists');
        }

        $this->db->prepare("
            UPDATE shift_types SET
                code       = COALESCE(:code,       code),
                shift_name = COALESCE(:shift_name, shift_name)
            WHERE id = :id
        ")->execute([
            ':code'       => $body['code']       ?? null,
            ':shift_name' => $body['shift_name'] ?? null,
            ':id'         => $id,
        ]);

        $this->show($id);
    }

    /** DELETE /shift-types/{id} */
    public function destroy(int $id): void {
        $stmt = $this->db->prepare("SELECT id FROM shift_types WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Shift type not found');

        $this->db->prepare("DELETE FROM shift_types WHERE id = :id")->execute([':id' => $id]);
        Response::success(null, 'Shift type deleted successfully');
    }

    /** GET /shift-types/search?q= */
    public function search(): void {
        $q = trim($_GET['q'] ?? '');

        if ($q === '') {
            Response::success([]);
            return;
        }

        $stmt = $this->db->prepare("
            SELECT code, shift_name
            FROM shift_types
            WHERE code LIKE :q OR shift_name LIKE :q2
            ORDER BY code ASC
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
