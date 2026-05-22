<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';

class ReasonController {
    private PDO $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    /** GET /reasons */
    public function index(): void {
        $page   = max(1, (int)($_GET['page']  ?? 1));
        $limit  = min(100, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $search = $_GET['search'] ?? '';
        $where  = '';
        $params = [];

        if ($search !== '') {
            $where  = "WHERE code LIKE :s OR reason_name LIKE :s2";
            $params = [':s' => "%$search%", ':s2' => "%$search%"];
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM reasons $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT id, code, reason_name FROM reasons $where ORDER BY code ASC LIMIT :limit OFFSET :offset"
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

    /** GET /reasons/{id} */
    public function show(int $id): void {
        $stmt = $this->db->prepare("SELECT id, code, reason_name FROM reasons WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) Response::notFound('Reason not found');
        Response::success($row);
    }

    /** POST /reasons */
    public function store(): void {
        $body = $this->getBody();
        if (empty($body['code']))        Response::error("Field 'code' is required");
        if (empty($body['reason_name'])) Response::error("Field 'reason_name' is required");

        $check = $this->db->prepare("SELECT id FROM reasons WHERE code = :code");
        $check->execute([':code' => $body['code']]);
        if ($check->fetch()) Response::error('Reason code already exists');

        $stmt = $this->db->prepare(
            "INSERT INTO reasons (code, reason_name) VALUES (:code, :reason_name)"
        );
        $stmt->execute([
            ':code'        => $body['code'],
            ':reason_name' => $body['reason_name'],
        ]);

        $this->show((int)$this->db->lastInsertId());
    }

    /** PUT /reasons/{id} */
    public function update(int $id): void {
        $body = $this->getBody();

        $stmt = $this->db->prepare("SELECT id FROM reasons WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Reason not found');

        if (!empty($body['code'])) {
            $check = $this->db->prepare("SELECT id FROM reasons WHERE code = :code AND id != :id");
            $check->execute([':code' => $body['code'], ':id' => $id]);
            if ($check->fetch()) Response::error('Reason code already exists');
        }

        $this->db->prepare("
            UPDATE reasons SET
                code        = COALESCE(:code,        code),
                reason_name = COALESCE(:reason_name, reason_name)
            WHERE id = :id
        ")->execute([
            ':code'        => $body['code']        ?? null,
            ':reason_name' => $body['reason_name'] ?? null,
            ':id'          => $id,
        ]);

        $this->show($id);
    }

    /** DELETE /reasons/{id} */
    public function destroy(int $id): void {
        $stmt = $this->db->prepare("SELECT id FROM reasons WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Reason not found');

        $this->db->prepare("DELETE FROM reasons WHERE id = :id")->execute([':id' => $id]);
        Response::success(null, 'Reason deleted successfully');
    }

    /** GET /reasons/search?q= */
    public function search(): void {
        $q = trim($_GET['q'] ?? '');

        if ($q === '') {
            Response::success([]);
            return;
        }

        $stmt = $this->db->prepare("
            SELECT code, reason_name
            FROM reasons
            WHERE code LIKE :q OR reason_name LIKE :q2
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
