<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';

class CaseAdjustController {
    private PDO $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    /** GET /case-adjusts */
    public function index(): void {
        $page   = max(1, (int)($_GET['page']  ?? 1));
        $limit  = min(100, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $search = $_GET['search'] ?? '';
        $where  = '';
        $params = [];

        if ($search !== '') {
            $where  = "WHERE code LIKE :s OR reason_name_th LIKE :s2 OR reason_name_en LIKE :s3";
            $params = [':s' => "%$search%", ':s2' => "%$search%", ':s3' => "%$search%"];
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM case_adjusts $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT id, code, reason_name_th, reason_name_en
             FROM case_adjusts $where
             ORDER BY code ASC
             LIMIT :limit OFFSET :offset"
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

    /** GET /case-adjusts/{id} */
    public function show(int $id): void {
        $stmt = $this->db->prepare(
            "SELECT id, code, reason_name_th, reason_name_en FROM case_adjusts WHERE id = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) Response::notFound('Case adjust not found');
        Response::success($row);
    }

    /** POST /case-adjusts */
    public function store(): void {
        $body = $this->getBody();
        if (empty($body['code']))           Response::error("Field 'code' is required");
        if (empty($body['reason_name_th'])) Response::error("Field 'reason_name_th' is required");

        $check = $this->db->prepare("SELECT id FROM case_adjusts WHERE code = :code");
        $check->execute([':code' => $body['code']]);
        if ($check->fetch()) Response::error('Case adjust code already exists');

        $this->db->prepare(
            "INSERT INTO case_adjusts (code, reason_name_th, reason_name_en)
             VALUES (:code, :reason_name_th, :reason_name_en)"
        )->execute([
            ':code'           => $body['code'],
            ':reason_name_th' => $body['reason_name_th'],
            ':reason_name_en' => $body['reason_name_en'] ?? null,
        ]);

        $this->show((int)$this->db->lastInsertId());
    }

    /** PUT /case-adjusts/{id} */
    public function update(int $id): void {
        $body = $this->getBody();

        $stmt = $this->db->prepare("SELECT id FROM case_adjusts WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Case adjust not found');

        if (!empty($body['code'])) {
            $check = $this->db->prepare("SELECT id FROM case_adjusts WHERE code = :code AND id != :id");
            $check->execute([':code' => $body['code'], ':id' => $id]);
            if ($check->fetch()) Response::error('Case adjust code already exists');
        }

        $this->db->prepare("
            UPDATE case_adjusts SET
                code           = COALESCE(:code,           code),
                reason_name_th = COALESCE(:reason_name_th, reason_name_th),
                reason_name_en = COALESCE(:reason_name_en, reason_name_en)
            WHERE id = :id
        ")->execute([
            ':code'           => $body['code']           ?? null,
            ':reason_name_th' => $body['reason_name_th'] ?? null,
            ':reason_name_en' => $body['reason_name_en'] ?? null,
            ':id'             => $id,
        ]);

        $this->show($id);
    }

    /** DELETE /case-adjusts/{id} */
    public function destroy(int $id): void {
        $stmt = $this->db->prepare("SELECT id FROM case_adjusts WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Case adjust not found');

        $this->db->prepare("DELETE FROM case_adjusts WHERE id = :id")->execute([':id' => $id]);
        Response::success(null, 'Case adjust deleted successfully');
    }

    /** GET /case-adjusts/search?q= */
    public function search(): void {
        $q = trim($_GET['q'] ?? '');

        if ($q === '') {
            Response::success([]);
            return;
        }

        $stmt = $this->db->prepare("
            SELECT id, code, reason_name_th, reason_name_en
            FROM case_adjusts
            WHERE code LIKE :q OR reason_name_th LIKE :q2 OR reason_name_en LIKE :q3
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
