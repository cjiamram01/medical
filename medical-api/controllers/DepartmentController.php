<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';

class DepartmentController {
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
            $where    = 'WHERE code LIKE :s OR department_name LIKE :s2';
            $params   = [':s' => "%$search%", ':s2' => "%$search%"];
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM departments $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare("SELECT * FROM departments $where ORDER BY id DESC LIMIT :limit OFFSET :offset");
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
        $stmt = $this->db->prepare('SELECT * FROM departments WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $record = $stmt->fetch();
        if (!$record) Response::notFound('Department not found');
        Response::success($record);
    }

    public function store(): void {
        $body = $this->getBody();

        if (empty($body['department_name'])) {
            Response::error("Field 'department_name' is required");
        }

        $code = $body['code'] ?? ('DEPT-' . strtoupper(substr(md5(uniqid()), 0, 6)));

        $stmt = $this->db->prepare('
            INSERT INTO departments (code, department_name)
            VALUES (:code, :department_name)
        ');
        $stmt->execute([
            ':code'            => $code,
            ':department_name' => $body['department_name'],
        ]);

        $this->show((int)$this->db->lastInsertId());
    }

    public function update(int $id): void {
        $body = $this->getBody();

        $stmt = $this->db->prepare('SELECT id FROM departments WHERE id = :id');
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Department not found');

        $stmt = $this->db->prepare('
            UPDATE departments SET
                code            = COALESCE(:code, code),
                department_name = COALESCE(:department_name, department_name)
            WHERE id = :id
        ');
        $stmt->execute([
            ':code'            => $body['code']            ?? null,
            ':department_name' => $body['department_name'] ?? null,
            ':id'              => $id,
        ]);

        $this->show($id);
    }

    public function destroy(int $id): void {
        $stmt = $this->db->prepare('SELECT id FROM departments WHERE id = :id');
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Department not found');

        $this->db->prepare('DELETE FROM departments WHERE id = :id')->execute([':id' => $id]);
        Response::success(null, 'Department deleted successfully');
    }

    public function search(): void {
        $q = trim($_GET['q'] ?? '');
        if ($q === '') {
            Response::success([]);
            return;
        }

        $stmt = $this->db->prepare('
            SELECT id, code, department_name
            FROM departments
            WHERE code LIKE :q OR department_name LIKE :q2
            ORDER BY department_name ASC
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
