<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';

class PatientsController {
    private PDO $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    /** GET /patients */
    public function index(): void {
        $page  = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $search = $_GET['search'] ?? '';
        $where  = '';
        $params = [];

        if ($search !== '') {
            $where    = "WHERE first_name LIKE :s OR last_name LIKE :s2 OR code LIKE :s3";
            $params   = [':s' => "%$search%", ':s2' => "%$search%", ':s3' => "%$search%"];
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM patients A LEFT JOIN departments B ON A.`department` = B.`code` $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare("
            SELECT A.*, B.`department_name`
            FROM patients A
            LEFT JOIN departments B ON A.`department` = B.`code`
            $where
            ORDER BY A.id DESC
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

    /** GET /patients/{id} */
    public function show(int $id): void {
        $stmt = $this->db->prepare("SELECT * FROM patients WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $patient = $stmt->fetch();

        if (!$patient) Response::notFound('Patient not found');
        Response::success($patient);
    }

    /** POST /patients */
    public function store(): void {
        $body = $this->getBody();
        $required = ['first_name', 'last_name', 'gender'];
        foreach ($required as $field) {
            if (empty($body[$field])) Response::error("Field '$field' is required");
        }

        $code = 'PAT-' . strtoupper(uniqid());

        $stmt = $this->db->prepare("
            INSERT INTO patients (code, first_name, last_name, department, position, gender, birth_date, customer_code, created_date)
            VALUES (:code, :first_name, :last_name, :department, :position, :gender, :birth_date, :customer_code, NOW())
        ");
        $stmt->execute([
            ':code'          => $code,
            ':first_name'    => $body['first_name'],
            ':last_name'     => $body['last_name'],
            ':department'    => $body['department']    ?? null,
            ':position'      => $body['position']      ?? null,
            ':gender'        => $body['gender'],
            ':birth_date'    => $body['birth_date']    ?? null,
            ':customer_code' => $body['customer_code'] ?? null,
        ]);

        $this->show((int)$this->db->lastInsertId());
    }

    /** PUT /patients/{id} */
    public function update(int $id): void {
        $body = $this->getBody();

        $stmt = $this->db->prepare("SELECT id FROM patients WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Patient not found');

        $stmt = $this->db->prepare("
            UPDATE patients SET
                first_name    = COALESCE(:first_name, first_name),
                last_name     = COALESCE(:last_name,  last_name),
                department    = COALESCE(:department,  department),
                position      = COALESCE(:position,    position),
                gender        = COALESCE(:gender,      gender),
                birth_date    = COALESCE(:birth_date,  birth_date),
                customer_code = COALESCE(:customer_code, customer_code)
            WHERE id = :id
        ");
        $stmt->execute([
            ':first_name'    => $body['first_name']    ?? null,
            ':last_name'     => $body['last_name']     ?? null,
            ':department'    => $body['department']    ?? null,
            ':position'      => $body['position']      ?? null,
            ':gender'        => $body['gender']        ?? null,
            ':birth_date'    => $body['birth_date']    ?? null,
            ':customer_code' => $body['customer_code'] ?? null,
            ':id'            => $id,
        ]);

        $this->show($id);
    }

    /** DELETE /patients/{id} */
    public function destroy(int $id): void {
        $stmt = $this->db->prepare("SELECT id FROM patients WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Patient not found');

        $this->db->prepare("DELETE FROM patients WHERE id = :id")->execute([':id' => $id]);
        Response::success(null, 'Patient deleted successfully');
    }

    /** GET /patients/search?q= */
    public function search(): void {
        $q = trim($_GET['q'] ?? '');

        if ($q === '') {
            Response::success([]);
            return;
        }

        $stmt = $this->db->prepare("
            SELECT code, CONCAT(first_name, ' ', last_name) AS patient
            FROM patients
            WHERE CONCAT(code, ' ', first_name, ' ', last_name) LIKE :q
            ORDER BY first_name, last_name
            LIMIT 30
        ");
        $stmt->execute([':q' => "%$q%"]);
        Response::success($stmt->fetchAll());
    }

    private function getBody(): array {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        if (json_last_error() !== JSON_ERROR_NONE) Response::error('Invalid JSON body');
        return $body;
    }
}
