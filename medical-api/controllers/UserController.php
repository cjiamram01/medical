<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';

class UserController {
    private PDO $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    /** GET /users */
    public function index(): void {
        $page   = max(1, (int)($_GET['page']  ?? 1));
        $limit  = min(100, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $search = $_GET['search'] ?? '';
        $where  = '';
        $params = [];

        if ($search !== '') {
            $where  = "WHERE A.user_name LIKE :s OR A.staff_name LIKE :s2";
            $params = [':s' => "%$search%", ':s2' => "%$search%"];
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM users A $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT 
                A.id,
                A.user_name,
                A.staff_name,
                A.description,
                A.photo_profile,
                A.role,
                B.company_name,
                A.created_date
             FROM users A INNER JOIN company_profiles B 
             ON A.company = B.code $where ORDER BY id DESC LIMIT :limit OFFSET :offset"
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

    /** GET /users/{id} */
    public function show(int $id): void {
        $stmt = $this->db->prepare(
            "SELECT 
                id,
                user_name,
                staff_name,
                description,
                photo_profile,
                role,
                certificate_no,
                department,
                duty,
                company
             FROM users WHERE id = :id"
        );
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();

        if (!$user) Response::notFound('User not found');
        Response::success($user);
    }

    /** POST /users */
    public function store(): void {
        $body     = $this->getBody();
        $required = ['user_name', 'staff_name', 'password'];
        foreach ($required as $field) {
            if (empty($body[$field])) Response::error("Field '$field' is required");
        }

        $check = $this->db->prepare("SELECT id FROM users WHERE user_name = :user_name");
        $check->execute([':user_name' => $body['user_name']]);
        if ($check->fetch()) Response::error('Username already taken');

        $stmt = $this->db->prepare("
            INSERT INTO users (
                    user_name, 
                    staff_name,
                    description,
                    password,
                    photo_profile,
                    created_date,
                    role,
                    certificate_no,
                    department,
                    duty,
                    company
            )
            VALUES (
                    :user_name, 
                    :staff_name,
                    :description, 
                    :password, 
                    :photo_profile, 
                    CURDATE(), 
                    :role, 
                    :certificate_no,
                    :department,
                    :duty,
                    :company
              )
        ");
        $stmt->execute([
            ':user_name'      => $body['user_name'],
            ':staff_name'     => $body['staff_name'],
            ':description'    => $body['description']    ?? '',
            ':password'       => password_hash($body['password'], PASSWORD_BCRYPT),
            ':photo_profile'  => $body['photo_profile']  ?? '',
            ':role'           => $body['role']           ?? 'staff',
            ':certificate_no' => $body['certificate_no'] ?? '',
            ':department'     => $body['department']     ?? '',
            ':duty'           => $body['duty']           ?? '',
            ':company'        => $body['company']        ?? '',
        ]);

        $this->show((int)$this->db->lastInsertId());
    }

    /** PUT /users/{id} */
    public function update(int $id): void {
        $body = $this->getBody();

        $stmt = $this->db->prepare("SELECT id FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('User not found');

        if (!empty($body['user_name'])) {
            $check = $this->db->prepare("SELECT id FROM users WHERE user_name = :user_name AND id != :id");
            $check->execute([':user_name' => $body['user_name'], ':id' => $id]);
            if ($check->fetch()) Response::error('Username already taken');
        }

        $hashedPassword = (isset($body['password']) && $body['password'] !== '')
            ? password_hash($body['password'], PASSWORD_BCRYPT)
            : null;

        $stmt = $this->db->prepare("
            UPDATE users SET
                user_name     = COALESCE(:user_name,     user_name),
                staff_name    = COALESCE(:staff_name,    staff_name),
                description   = COALESCE(:description,   description),
                password      = COALESCE(:password,      password),
                photo_profile = COALESCE(:photo_profile, photo_profile),
                role          = COALESCE(:role,          role),
                certificate_no = COALESCE(:certificate_no, certificate_no),
                department    = COALESCE(:department,    department),
                duty          = COALESCE(:duty,          duty),
                company         = COALESCE(:company,         company)
            WHERE id = :id
        ");
        $stmt->execute([
            ':user_name'     => $body['user_name']     ?? null,
            ':staff_name'    => $body['staff_name']    ?? null,
            ':description'   => $body['description']   ?? null,
            ':password'      => $hashedPassword,
            ':photo_profile' => $body['photo_profile'] ?? null,
            ':role'          => $body['role']          ?? null,
            ':certificate_no' => $body['certificate_no'] ?? null,
            ':department' => $body['department'] ?? null,
            ':duty' => $body['duty'] ?? null,
            ':company' => $body['company'] ?? null,
            ':id'            => $id,
        ]);

        $this->show($id);
    }

    /** GET /users/by-username?user_name=xxx */
    public function showByUsername(): void {
        $username = trim($_GET['user_name'] ?? '');
        if ($username === '') Response::error("Query param 'user_name' is required");

        $stmt = $this->db->prepare("
            SELECT
                id,
                user_name,
                staff_name,
                description,
                photo_profile,
                department,
                role,
                certificate_no,
                duty,
                company
            FROM users
            WHERE user_name LIKE :user_name
            ORDER BY id ASC
            LIMIT 20
        ");
        $stmt->execute([':user_name' => "%$username%"]);
        Response::success($stmt->fetchAll());
    }

    /** POST /users/{id}/photo — upload profile photo */
    public function uploadPhoto(int $id): void {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('User not found');

        if (empty($_FILES['photo'])) {
            Response::error("No file uploaded. Expected field name: 'photo'");
        }

        $file     = $_FILES['photo'];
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

        $uploadDir = __DIR__ . '/../uploads/profiles/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'user_' . $id . '_' . time() . '.' . $ext;
        $destPath = $uploadDir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            Response::error('Failed to save file', 500);
        }

        $photoUrl = '/uploads/profiles/' . $filename;

        $this->db->prepare("UPDATE users SET photo_profile = :url WHERE id = :id")
                 ->execute([':url' => $photoUrl, ':id' => $id]);

        Response::success(['photo_profile' => $photoUrl], 'Photo uploaded successfully');
    }

    /** PUT /users/{id}/profile — owner edits own data only */
    public function updateProfile(int $id): void {
        $body = $this->getBody();

        $stmt = $this->db->prepare("SELECT id FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('User not found');

        $hashedPassword = (!empty($body['password']))
            ? password_hash($body['password'], PASSWORD_BCRYPT)
            : null;

        $stmt = $this->db->prepare("
            UPDATE users SET
                staff_name    = COALESCE(:staff_name,    staff_name),
                description   = COALESCE(:description,   description),
                password      = COALESCE(:password,      password),
                photo_profile = COALESCE(:photo_profile, photo_profile),
                department    = COALESCE(:department,    department)
            WHERE id = :id
        ");
        $stmt->execute([
            ':staff_name'    => $body['staff_name']    ?? null,
            ':description'   => $body['description']   ?? null,
            ':password'      => $hashedPassword,
            ':photo_profile' => $body['photo_profile'] ?? null,
            ':department'    => $body['department']    ?? null,
            ':id'            => $id,
        ]);

        $this->show($id);
    }

    /** DELETE /users/{id} */
    public function destroy(int $id): void {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('User not found');

        $this->db->prepare("DELETE FROM users WHERE id = :id")->execute([':id' => $id]);
        Response::success(null, 'User deleted successfully');
    }

    /** POST /users/login */
    public function login(): void {
        $body = $this->getBody();
        if (empty($body['user_name']) || empty($body['password'])) {
            Response::error("Fields 'user_name' and 'password' are required");
        }

        $stmt = $this->db->prepare("SELECT * FROM users WHERE user_name = :user_name");
        $stmt->execute([':user_name' => $body['user_name']]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($body['password'], $user['password'])) {
            Response::error('Invalid username or password', 401);
        }

        unset($user['password']);
        Response::success($user, 'Login successful');
    }

    private function getBody(): array {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        if (json_last_error() !== JSON_ERROR_NONE) Response::error('Invalid JSON body');
        return $body;
    }
}
