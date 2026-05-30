<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';

class CompanyController {
    private PDO $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    /** GET /company */
    public function index(): void {
        $page   = max(1, (int)($_GET['page']  ?? 1));
        $limit  = min(100, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;
        $search = $_GET['search'] ?? '';

        $where  = 'WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $where  .= " AND (company_name LIKE :s OR code LIKE :s2 OR address LIKE :s3)";
            $params = [':s' => "%$search%", ':s2' => "%$search%", ':s3' => "%$search%"];
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM company_profiles $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare("
            SELECT id, code, company_name, company_profile, address, logo, register_date,status ,created_date
            FROM company_profiles $where
            ORDER BY id ASC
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



    /** POST /company */
    public function store(): void {
        $body = $this->getBody();

        if (empty($body['company_name'])) Response::error("Field 'company_name' is required");

        $code = 'COM-' . strtoupper(uniqid());

        $stmt = $this->db->prepare("
            INSERT INTO company_profiles (code, company_name, company_profile, address, register_date, created_date)
            VALUES (:code, :company_name, :company_profile, :address , :register_date, NOW())
        ");
        $stmt->execute([
            ':code'            => $code,
            ':company_name'    => $body['company_name'],
            ':company_profile' => $body['company_profile'] ?? null,
            ':address'         => $body['address']         ?? null,
            ':register_date'   => $body['register_date']   ?? null,
        ]);

        $this->show((int)$this->db->lastInsertId());
    }

    /** GET /company/{id} */
    public function show(int $id): void {
        $stmt = $this->db->prepare("
            SELECT id, code, company_name, company_profile, address, logo, register_date, created_date
            FROM company_profiles WHERE id = :id
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) Response::notFound('Company profile not found');
        Response::success($row);
    }

    /** PUT /company/{id} — accepts JSON or multipart/form-data (with optional logo file) */
    public function update(int $id): void {
        $stmt = $this->db->prepare("SELECT id FROM company_profiles WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Company profile not found');

        // Support both JSON and multipart form-data
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($contentType, 'multipart/form-data')) {
            $body = $_POST;
        } else {
            $body = json_decode(file_get_contents('php://input'), true) ?? [];
        }

        $logoUrl = null;
        if (!empty($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $logoUrl = $this->processLogoFile($_FILES['logo'], $id);
        }

        $this->db->prepare("
            UPDATE company_profiles SET
                company_name    = COALESCE(:company_name,    company_name),
                company_profile = COALESCE(:company_profile, company_profile),
                address         = COALESCE(:address,         address),
                register_date   = COALESCE(:register_date,   register_date)
            WHERE id = :id
        ")->execute([
            ':company_name'    => ($body['company_name']    ?? null) ?: null,
            ':company_profile' => ($body['company_profile'] ?? null) ?: null,
            ':address'         => ($body['address']         ?? null) ?: null,
            ':register_date'   => ($body['register_date']   ?? null) ?: null,
            ':id'              => $id,
        ]);

        $this->show($id);
    }

 

    public function uploadPhoto(int $id): void {
        $stmt = $this->db->prepare("SELECT id FROM company_profiles WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Company profile not found');

        if (empty($_FILES['logo'])) {
            Response::error("No file uploaded. Expected field name: 'logo'");
        }

        $file     = $_FILES['logo'];
        $allowed  = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $maxBytes = 2 * 1024 * 1024; // 2 MB

        if ($file['error'] !== UPLOAD_ERR_OK) {
            Response::error('Upload error code: ' . $file['error']);
        }
        if (!in_array(mime_content_type($file['tmp_name']), $allowed, true)) {
            Response::error('Invalid file type. Allowed: JPEG, PNG, WEBP, GIF');
        }
        if ($file['size'] > $maxBytes) {
            Response::error('File exceeds the 2 MB limit');
        }

        $uploadDir = __DIR__ . '/../uploads/companies/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'user_' . $id . '_' . time() . '.' . $ext;
        $destPath = $uploadDir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            Response::error('Failed to save file', 500);
        }

        $logoUrl = '/uploads/companies/' . $filename;

        $this->db->prepare("UPDATE company_profiles SET logo = :url WHERE id = :id")
                 ->execute([':url' => $logoUrl, ':id' => $id]);

        Response::success(['logo' => $logoUrl], 'Logo uploaded successfully');
    }

    /** PUT /company/{id}/logo — upload via PUT (same logic, different verb) */
    public function saveLogo(int $id): void {
        $stmt = $this->db->prepare("SELECT id FROM company_profiles WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Company profile not found');

        if (empty($_FILES['logo']) || $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
            Response::error('No logo file uploaded');
        }

        $logoUrl = $this->processLogoFile($_FILES['logo'], $id);

        $this->db->prepare("UPDATE company_profiles SET logo = :logo WHERE id = :id")
            ->execute([':logo' => $logoUrl, ':id' => $id]);

        $this->show($id);
    }

    /** GET /company/{id}/status?status=0|1 */
    public function setStatus(int $id): void {
        $stmt = $this->db->prepare("SELECT id FROM company_profiles WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Company profile not found');

        $status = isset($_GET['status']) ? (int)$_GET['status'] : null;

        if (!in_array($status, [0, 1], true)) {
            Response::error("Field 'status' must be 0 (cancel) or 1 (active)");
        }

        $this->db->prepare("UPDATE company_profiles SET status = :status WHERE id = :id")
                 ->execute([':status' => $status, ':id' => $id]);

        $this->show($id);
    }

    /** GET /company/list */
    public function companyList(): void {
        $stmt = $this->db->query("SELECT code, company_name FROM company_profiles WHERE status = 1 ORDER BY company_name ASC");
        Response::success($stmt->fetchAll());
    }

    private function processLogoFile(array $file, int $id): string {
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $mime    = mime_content_type($file['tmp_name']);

        if (!in_array($mime, $allowed)) Response::error('Invalid file type. Allowed: jpg, png, gif, webp');
        if ($file['size'] > 5 * 1024 * 1024) Response::error('File too large. Max 5 MB');

        $uploadDir = __DIR__ . '/../uploads/logos/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'logo_' . $id . '_' . time() . '.' . $ext;

        if (!move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
            Response::error('Failed to save logo file', 500);
        }

        return '/uploads/logos/' . $filename;
    }

    private function getBody(): array {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        if (json_last_error() !== JSON_ERROR_NONE) Response::error('Invalid JSON body');
        return $body;
    }
}
