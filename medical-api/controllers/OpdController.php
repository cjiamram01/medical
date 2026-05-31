<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';

class OpdController {
    private PDO $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    /** GET /opd */
    public function index(): void {
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $limit  = min(100, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $conditions = [];
        $params     = [];

        if (!empty($_GET['patient_code'])) {
            $conditions[] = 'o.patient_code = :patient_code';
            $params[':patient_code'] = $_GET['patient_code'];
        }
        if (!empty($_GET['date_from'])) {
            $conditions[] = 'o.admiss_date >= :date_from';
            $params[':date_from'] = $_GET['date_from'];
        }
        if (!empty($_GET['date_to'])) {
            $conditions[] = 'o.admiss_date <= :date_to';
            $params[':date_to'] = $_GET['date_to'];
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM opd o $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare("
            SELECT o.*, CONCAT(p.first_name, ' ', p.last_name) AS patient_name
            FROM opd o
            LEFT JOIN patients p ON p.code = o.patient_code
            $where
            ORDER BY o.id DESC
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

    /** GET /opd/{id} */
    public function show(int $id): void {
        $stmt = $this->db->prepare("
            SELECT o.*, CONCAT(p.first_name, ' ', p.last_name) AS patient_name
            FROM opd o
            LEFT JOIN patients p ON p.code = o.patient_code
            WHERE o.id = :id
        ");
        $stmt->execute([':id' => $id]);
        $opd = $stmt->fetch();
        if (!$opd) Response::notFound('OPD record not found');

        // Fetch related drug transactions
        $dStmt = $this->db->prepare("
            SELECT t.*, d.drug_name, d.unit
            FROM opd_drugs_trans t
            LEFT JOIN drugs_store d ON d.drug_code = t.drug_code
            WHERE t.opd_no = :opd_no
        ");
        $dStmt->execute([':opd_no' => $id]);
        $opd['drugs'] = $dStmt->fetchAll();

        Response::success($opd);
    }

    
    private function fetchPriceByCode(string $code): ?float {
        $stmt = $this->db->prepare('SELECT unit_price FROM drugs_store WHERE drug_code = :code LIMIT 1');
        $stmt->execute([':code' => $code]);
        $row = $stmt->fetch();
        return $row ? (float)$row['unit_price'] : null;
    }

    private function getPriceByCode(string $code): float {
      
        if ($code === '') {
            Response::error("Parameter 'drug_code' is required");
            return 0;
        }
        $price = $this->fetchPriceByCode($code);
        if ($price === null) {
            Response::notFound('Drug not found');
            return 0;
        }
        return $price;
        // Response::success(['drug_code' => $code, 'unit_price' => $price]);
    }

    /** POST /opd */
    public function store(): void {
        $body     = $this->getBody();
        $required = ['patient_code', 'admiss_date'];
        foreach ($required as $field) {
            if (empty($body[$field])) Response::error("Field '$field' is required");
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                INSERT INTO opd (patient_code, admiss_date, admiss_time, shift_type, reason, bp, temperature,
                    pulse, symtomp_group, symtomp_type, rest_from, rest_to, is_transfer, hospital,
                    issue_start, issue_end, is_issue, symptom, suggestion, charge,document_path)
                VALUES (:patient_code, :admiss_date, :admiss_time, :shift_type, :reason, :bp, :temperature,
                    :pulse, :symtomp_group, :symtomp_type, :rest_from, :rest_to, :is_transfer, :hospital,
                    :issue_start, :issue_end, :is_issue, :symptom, :suggestion, :charge)
            ");
            $stmt->execute([
                ':patient_code'  => $body['patient_code'],
                ':admiss_date'   => $body['admiss_date'],
                ':admiss_time'   => $this->dt($body['admiss_time']   ?? null),
                ':shift_type'    => $body['shift_type']    ?? null,
                ':reason'        => $body['reason']        ?? null,
                ':bp'            => $body['bp']            ?? null,
                ':temperature'   => $body['temperature']   ?? null,
                ':pulse'         => $body['pulse']         ?? null,
                ':symtomp_group' => $body['symtomp_group'] ?? null,
                ':symtomp_type'  => $body['symtomp_type']  ?? null,
                ':rest_from'     => $this->dt($body['rest_from']     ?? null),
                ':rest_to'       => $this->dt($body['rest_to']       ?? null),
                ':is_transfer'   => (int)(bool)($body['is_transfer'] ?? 0),
                ':hospital'      => $body['hospital']      ?? null,
                ':issue_start'   => $this->dt($body['issue_start']   ?? null),
                ':issue_end'     => $this->dt($body['issue_end']     ?? null),
                ':is_issue'      => (int)(bool)($body['is_issue']    ?? 0),
                ':symptom'       => $body['symptom']       ?? null,
                ':suggestion'    => $body['suggestion']    ?? null,
                ':charge'        => $body['charge']        ?? null,
              
            ]);
            $opdId = (int)$this->db->lastInsertId();

            // Insert drug transactions if provided
            if (!empty($body['drugs']) && is_array($body['drugs'])) {
                //  $this->db->prepare("UPDATE opd SET total_price=:total_price WHERE id=:id")->execute([':total_price'=>$totalPrice, ':id'=>$opdId]);
                $dStmt = $this->db->prepare("
                    INSERT INTO opd_drugs_trans (
                        opd_no, 
                        drug_code, 
                        quantity, 
                        total_price,
                        created_date
                    )
                    VALUES (:opd_no, :drug_code, :quantity, :total_price, NOW())
                ");
                foreach ($body['drugs'] as $drug) {
                    if (empty($drug['drug_code']) || empty($drug['quantity'])) continue;
                    $price=$this->fetchPriceByCode($body['drugs'][0]['drug_code']);
                    $totalPrice=$price*(int)$body['drugs'][0]['quantity'];

                    $dStmt->execute([
                        ':opd_no'    => $opdId,
                        ':drug_code' => $drug['drug_code'],
                        ':quantity'  => (int)$drug['quantity'],
                        ':total_price' => $totalPrice,

                    ]);
                    // Deduct stock
                    $this->db->prepare("
                        UPDATE drugs_store SET stock = stock - :qty, updated_date = NOW()
                        WHERE drug_code = :drug_code AND stock >= :qty2
                    ")->execute([
                        ':qty'       => (int)$drug['quantity'],
                        ':drug_code' => $drug['drug_code'],
                        ':qty2'      => (int)$drug['quantity'],
                    ]);
                }
            }

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            Response::error('Failed to create OPD record: ' . $e->getMessage(), 500);
        }

        $this->show($opdId);
    }

    /** PUT /opd/{id} */
    public function update(int $id): void {
        $stmt = $this->db->prepare("SELECT id FROM opd WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('OPD record not found');

        $body = $this->getBody();

        $this->db->beginTransaction();
        try {
            $this->db->prepare("
                UPDATE opd SET
                    patient_code   = :patient_code,
                    admiss_date    = :admiss_date,
                    admiss_time    = :admiss_time,
                    shift_type     = :shift_type,
                    reason         = :reason,
                    bp             = :bp,
                    temperature    = :temperature,
                    pulse          = :pulse,
                    symtomp_group  = :symtomp_group,
                    symtomp_type   = :symtomp_type,
                    rest_from      = :rest_from,
                    rest_to        = :rest_to,
                    is_transfer    = :is_transfer,
                    hospital       = :hospital,
                    issue_start    = :issue_start,
                    issue_end      = :issue_end,
                    is_issue       = :is_issue,
                    symptom        = :symptom,
                    suggestion     = :suggestion,
                    charge         = :charge
                WHERE id = :id
            ")->execute([
                ':id'            => $id,
                ':patient_code'  => $body['patient_code']  ?? null,
                ':admiss_date'   => $body['admiss_date']   ?? null,
                ':admiss_time'   => $this->dt($body['admiss_time']   ?? null),
                ':shift_type'    => $body['shift_type']    ?? null,
                ':reason'        => $body['reason']        ?? null,
                ':bp'            => $body['bp']            ?? null,
                ':temperature'   => $body['temperature']   ?? null,
                ':pulse'         => $body['pulse']         ?? null,
                ':symtomp_group' => $body['symtomp_group'] ?? null,
                ':symtomp_type'  => $body['symtomp_type']  ?? null,
                ':rest_from'     => $this->dt($body['rest_from']     ?? null),
                ':rest_to'       => $this->dt($body['rest_to']       ?? null),
                ':is_transfer'   => (int)(bool)($body['is_transfer'] ?? 0),
                ':hospital'      => $body['hospital']      ?? null,
                ':issue_start'   => $this->dt($body['issue_start']   ?? null),
                ':issue_end'     => $this->dt($body['issue_end']     ?? null),
                ':is_issue'      => (int)(bool)($body['is_issue']    ?? 0),
                ':symptom'       => $body['symptom']       ?? null,
                ':suggestion'    => $body['suggestion']    ?? null,
                ':charge'        => $body['charge']        ?? null
            ]);

            if (array_key_exists('drugs', $body)) {
                // Restore stock for existing drug transactions
                $existing = $this->db->prepare("SELECT drug_code, quantity FROM opd_drugs_trans WHERE opd_no = :id");
                $existing->execute([':id' => $id]);
                foreach ($existing->fetchAll() as $row) {
                    $this->db->prepare("
                        UPDATE drugs_store SET stock = stock + :qty, updated_date = NOW()
                        WHERE drug_code = :drug_code
                    ")->execute([':qty' => $row['quantity'], ':drug_code' => $row['drug_code']]);
                }

                $this->db->prepare("DELETE FROM opd_drugs_trans WHERE opd_no = :id")->execute([':id' => $id]);

                if (is_array($body['drugs'])) {
                    $dStmt = $this->db->prepare("
                        INSERT INTO opd_drugs_trans (opd_no, drug_code, quantity, created_date)
                        VALUES (:opd_no, :drug_code, :quantity, NOW())
                    ");
                    foreach ($body['drugs'] as $drug) {
                        if (empty($drug['drug_code']) || empty($drug['quantity'])) continue;
                        $dStmt->execute([
                            ':opd_no'    => $id,
                            ':drug_code' => $drug['drug_code'],
                            ':quantity'  => (int)$drug['quantity'],
                        ]);
                        $this->db->prepare("
                            UPDATE drugs_store SET stock = stock - :qty, updated_date = NOW()
                            WHERE drug_code = :drug_code AND stock >= :qty2
                        ")->execute([
                            ':qty'       => (int)$drug['quantity'],
                            ':drug_code' => $drug['drug_code'],
                            ':qty2'      => (int)$drug['quantity'],
                        ]);
                    }
                }
            }

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            Response::error('Failed to update OPD record: ' . $e->getMessage(), 500);
        }

        $this->show($id);
    }

    /** DELETE /opd/{id} */
    public function destroy(int $id): void {
        $stmt = $this->db->prepare("SELECT id FROM opd WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('OPD record not found');

        $this->db->prepare("DELETE FROM opd_drugs_trans WHERE opd_no = :id")->execute([':id' => $id]);
        $this->db->prepare("DELETE FROM opd WHERE id = :id")->execute([':id' => $id]);
        Response::success(null, 'OPD record deleted');
    }

    /** POST /opd/{id}/document — multipart/form-data, field: document */
    public function uploadDocument(int $id): void {
        $stmt = $this->db->prepare("SELECT id FROM opd WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('OPD record not found');

        if (empty($_FILES['document'])) {
            Response::error("File field 'document' is required");
        }

        $file     = $_FILES['document'];
        $maxBytes = 10 * 1024 * 1024; // 10 MB

        $allowed = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif',
        ];

        $mime = mime_content_type($file['tmp_name']);
        if (!in_array($mime, $allowed, true)) {
            Response::error('Invalid file type. Allowed: PDF, JPEG, PNG, WEBP, GIF');
        }
        if ($file['size'] > $maxBytes) {
            Response::error('File exceeds the 10 MB limit');
        }

        $uploadDir = __DIR__ . '/../uploads/opd-docs/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Remove old file if one exists
        $existing = $this->db->prepare("SELECT document_path FROM opd WHERE id = :id");
        $existing->execute([':id' => $id]);
        $oldPath = $existing->fetchColumn();
        if ($oldPath) {
            $absOld = __DIR__ . '/..' . $oldPath;
            if (is_file($absOld)) @unlink($absOld);
        }

        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'opd_' . $id . '_' . time() . '.' . $ext;
        $destPath = $uploadDir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            Response::error('Failed to save file', 500);
        }

        $docUrl = '/uploads/opd-docs/' . $filename;

        $this->db->prepare("UPDATE opd SET document_path = :url WHERE id = :id")
                 ->execute([':url' => $docUrl, ':id' => $id]);

        Response::success(['document_path' => $docUrl], 'Document uploaded successfully');
    }

    /** DELETE /opd/{id}/document */
    public function deleteDocument(int $id): void {
        $stmt = $this->db->prepare("SELECT document_path FROM opd WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) Response::notFound('OPD record not found');

        if ($row['document_path']) {
            $absPath = __DIR__ . '/..' . $row['document_path'];
            if (is_file($absPath)) @unlink($absPath);
        }

        $this->db->prepare("UPDATE opd SET document_path = NULL WHERE id = :id")
                 ->execute([':id' => $id]);

        Response::success(null, 'Document removed');
    }

    private function getBody(): array {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        if (json_last_error() !== JSON_ERROR_NONE) Response::error('Invalid JSON body');
        return $body;
    }

    private function dt(?string $value): ?string {
        return ($value === null || trim($value) === '') ? null : $value;
    }
}
