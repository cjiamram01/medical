<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';

class OpdDrugTransController {
    private PDO $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    /** GET /opd-drug-trans */
    public function index(): void {
        $page   = max(1, (int)($_GET['page']  ?? 1));
        $limit  = min(100, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $conditions = [];
        $params     = [];

        if (!empty($_GET['opd_no'])) {
            $conditions[] = 't.opd_no = :opd_no';
            $params[':opd_no'] = (int)$_GET['opd_no'];
        }
        if (!empty($_GET['drug_code'])) {
            $conditions[] = 't.drug_code = :drug_code';
            $params[':drug_code'] = $_GET['drug_code'];
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM opd_drugs_trans t $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare("
            SELECT t.*, d.drug_name, d.unit
            FROM opd_drugs_trans t
            LEFT JOIN drugs_store d ON d.drug_code = t.drug_code
            $where
            ORDER BY t.id DESC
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

    /** GET /opd-drug-trans/{id} */
    public function show(int $id): void {
        $stmt = $this->db->prepare("
            SELECT t.*, d.drug_name, d.unit
            FROM opd_drugs_trans t
            LEFT JOIN drugs_store d ON d.drug_code = t.drug_code
            WHERE t.id = :id
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) Response::notFound('Drug transaction not found');
        Response::success($row);
    }

    private function decreaseLotStock(string $drugCode, int $quantity): void {
      

        $sql="SELECT lot_number,qty FROM stock_in WHERE drug_code=:drug_code AND qty>0 ORDER BY created_date ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':drug_code' => $drugCode]);
        foreach ($stmt->fetchAll() as $lot) {
            if ($quantity <= 0) break;
            $deduct = min($quantity, (int)$lot['qty']);
            $this->db->prepare("
                UPDATE stock_in SET qty = qty - :deduct, updated_date = NOW()
                WHERE lot_number = :lot_number
            ")->execute([
                ':deduct'     => $deduct,
                ':lot_number' => $lot['lot_number'],
            ]);
            $quantity -= $deduct;
        }
    }

    private function restoreLotStock(string $drugCode, int $quantity): void {
        $sql="SELECT lot_number,qty FROM stock_in WHERE drug_code=:drug_code ORDER BY created_date ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':drug_code' => $drugCode]);
        foreach ($stmt->fetchAll() as $lot) {
            if ($quantity <= 0) break;
            $restore = min($quantity, (int)$lot['qty']);
            $this->db->prepare("
                UPDATE stock_in SET qty = qty + :restore, updated_date = NOW()
                WHERE lot_number = :lot_number
            ")->execute([
                ':restore'    => $restore,
                ':lot_number' => $lot['lot_number'],
            ]);
            $quantity -= $restore;
        }
    }


    /** POST /opd-drug-trans */
    public function store(): void {
        $body     = $this->getBody();
        $required = ['opd_no', 'drug_code', 'quantity'];
        foreach ($required as $field) {
            if (empty($body[$field])) Response::error("Field '$field' is required");
        }

        $qty = (int)$body['quantity'];
        if ($qty <= 0) Response::error("Field 'quantity' must be greater than 0");

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                INSERT INTO opd_drugs_trans (opd_no, drug_code, quantity, created_date)
                VALUES (:opd_no, :drug_code, :quantity, NOW())
            ");
            $stmt->execute([
                ':opd_no'    => (int)$body['opd_no'],
                ':drug_code' => $body['drug_code'],
                ':quantity'  => $qty,
            ]);
            $newId = (int)$this->db->lastInsertId();

            $this->db->prepare("
                UPDATE drugs_store SET stock = stock - :qty, updated_date = NOW()
                WHERE drug_code = :drug_code AND stock >= :qty2
            ")->execute([
                ':qty'       => $qty,
                ':drug_code' => $body['drug_code'],
                ':qty2'      => $qty,
            ]);

            $this->decreaseLotStock($body['drug_code'], $qty);

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            Response::error('Failed to create drug transaction: ' . $e->getMessage(), 500);
        }

        $this->show($newId);
    }

    /** PUT /opd-drug-trans/{id} */
    public function update(int $id): void {
        $body = $this->getBody();

        $stmt = $this->db->prepare("SELECT * FROM opd_drugs_trans WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $existing = $stmt->fetch();
        if (!$existing) Response::notFound('Drug transaction not found');

        $newQty = isset($body['quantity']) ? (int)$body['quantity'] : (int)$existing['quantity'];
        if ($newQty <= 0) Response::error("Field 'quantity' must be greater than 0");

        $diff = $newQty - (int)$existing['quantity'];

        $this->db->beginTransaction();
        try {
            $this->db->prepare("
                UPDATE opd_drugs_trans SET quantity = :quantity WHERE id = :id
            ")->execute([':quantity' => $newQty, ':id' => $id]);

            // Adjust stock: deduct more if qty increased, restore if qty decreased
            if ($diff !== 0) {
                $this->db->prepare("
                    UPDATE drugs_store SET stock = stock - :diff, updated_date = NOW()
                    WHERE drug_code = :drug_code
                ")->execute([
                    ':diff'      => $diff,
                    ':drug_code' => $existing['drug_code'],
                ]);
            }

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            Response::error('Failed to update drug transaction: ' . $e->getMessage(), 500);
        }

        $this->show($id);
    }

    /** DELETE /opd-drug-trans/{id} */
    public function destroy(int $id): void {
        $stmt = $this->db->prepare("SELECT * FROM opd_drugs_trans WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $existing = $stmt->fetch();
        if (!$existing) Response::notFound('Drug transaction not found');

        $this->db->beginTransaction();
        try {

            // Restore lot stock before deleting the transaction
            $this->restoreLotStock($existing['drug_code'], (int)$existing['quantity']);
            $this->db->prepare("DELETE FROM opd_drugs_trans WHERE id = :id")->execute([':id' => $id]);

            // Restore stock
            $this->db->prepare("
                UPDATE drugs_store SET stock = stock + :qty, updated_date = NOW()
                WHERE drug_code = :drug_code
            ")->execute([
                ':qty'       => (int)$existing['quantity'],
                ':drug_code' => $existing['drug_code'],
            ]);

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            Response::error('Failed to delete drug transaction: ' . $e->getMessage(), 500);
        }

        Response::success(null, 'Drug transaction deleted');
    }

    private function getBody(): array {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        if (json_last_error() !== JSON_ERROR_NONE) Response::error('Invalid JSON body');
        return $body;
    }
}
