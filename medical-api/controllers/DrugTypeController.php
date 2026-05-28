<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';

class DrugTypeController {
    private PDO $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function index(): void {
        $page   = max(1, (int)($_GET['page']  ?? 1));
        $limit  = min(100, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;
        $search = $_GET['search'] ?? '';

        $where  = '';
        $params = [];
        if ($search !== '') {
            $where  = 'WHERE code LIKE :s OR drug_type LIKE :s2';
            $params = [':s' => "%$search%", ':s2' => "%$search%"];
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM drug_type $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare("SELECT * FROM drug_type $where ORDER BY id DESC LIMIT :limit OFFSET :offset");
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
        $stmt = $this->db->prepare('SELECT * FROM drug_type WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $record = $stmt->fetch();
        if (!$record) Response::notFound('Drug type not found');
        Response::success($record);
    }

    public function store(): void {
        $body = $this->getBody();

        if (empty($body['drug_type'])) {
            Response::error("Field 'drug_type' is required");
        }

        $code = $body['code'] ?? ('DT-' . strtoupper(substr(md5(uniqid()), 0, 6)));

        $stmt = $this->db->prepare('INSERT INTO drug_type (code, drug_type) VALUES (:code, :drug_type)');
        $stmt->execute([
            ':code'      => $code,
            ':drug_type' => $body['drug_type'],
        ]);

        $this->show((int)$this->db->lastInsertId());
    }

    public function update(int $id): void {
        $body = $this->getBody();

        $stmt = $this->db->prepare('SELECT id FROM drug_type WHERE id = :id');
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Drug type not found');

        $stmt = $this->db->prepare('
            UPDATE drug_type SET
                code      = COALESCE(:code, code),
                drug_type = COALESCE(:drug_type, drug_type)
            WHERE id = :id
        ');
        $stmt->execute([
            ':code'      => $body['code']      ?? null,
            ':drug_type' => $body['drug_type'] ?? null,
            ':id'        => $id,
        ]);

        $this->show($id);
    }

    public function destroy(int $id): void {
        $stmt = $this->db->prepare('SELECT id FROM drug_type WHERE id = :id');
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Drug type not found');

        $this->db->prepare('DELETE FROM drug_type WHERE id = :id')->execute([':id' => $id]);
        Response::success(null, 'Drug type deleted successfully');
    }

    public function getByCode(): void {
        $code = trim($_GET['code'] ?? '');
        if ($code === '') {
            Response::error("Parameter 'code' is required");
            return;
        }

        $stmt = $this->db->prepare('SELECT id, code, drug_type FROM drug_type WHERE code = :code LIMIT 1');
        $stmt->execute([':code' => $code]);
        $record = $stmt->fetch();

        if (!$record) Response::notFound('Drug type not found');
        Response::success(['drug_type' => $record['drug_type']]);
    }

    public function search(): void {
        $q = trim($_GET['q'] ?? '');
        if ($q === '') {
            Response::success([]);
            return;
        }

        $stmt = $this->db->prepare('
            SELECT id, code, drug_type
            FROM drug_type
            WHERE code LIKE :q OR drug_type LIKE :q2
            ORDER BY drug_type ASC
            LIMIT 30
        ');
        $stmt->execute([':q' => "%$q%", ':q2' => "%$q%"]);
        Response::success($stmt->fetchAll());
    }

    private function getBody(): array {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        if (json_last_error() !== JSON_ERROR_NONE) Response::error('Invalid JSON body');
        return $body;
    }
}
