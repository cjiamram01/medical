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
            $where  = "WHERE user_name LIKE :s OR staff_name LIKE :s2";
            $params = [':s' => "%$search%", ':s2' => "%$search%"];
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM users $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT id, user_name, staff_name, description, photo_profile, role, created_date
             FROM users $where ORDER BY id DESC LIMIT :limit OFFSET :offset"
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
                duty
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
                    duty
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
                :duty
              )
        ");
        $stmt->execute([
            ':user_name'     => $body['user_name'],
            ':staff_name'    => $body['staff_name'],
            ':description'   => $body['description']   ?? '',
            ':password'      => password_hash($body['password'], PASSWORD_BCRYPT),
            ':photo_profile' => $body['photo_profile'] ?? '',
            ':certificate_no' => $body['certificate_no'] ?? '',
            ':department' => $body['department'] ?? '',
            ':duty' => $body['duty'] ?? '',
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
                duty          = COALESCE(:duty,          duty)  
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
