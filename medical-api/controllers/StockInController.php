<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';

class StockInController {
    private PDO $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    /** GET /stock-in */
    public function index(): void {
        $page   = max(1, (int)($_GET['page']  ?? 1));
        $limit  = min(100, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $search   = $_GET['search']    ?? '';
        $supplier = $_GET['supplier']  ?? '';
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo   = $_GET['date_to']   ?? '';

        $where  = [];
        $params = [];

        if ($search !== '') {
            $where[]          = "(A.drug_code LIKE :s OR A.lot_number LIKE :s2 OR D.drug_name LIKE :s3)";
            $params[':s']     = "%$search%";
            $params[':s2']    = "%$search%";
            $params[':s3']    = "%$search%";
        }
        if ($supplier !== '') {
            $where[]             = "A.supplier = :supplier";
            $params[':supplier'] = $supplier;
        }
        if ($dateFrom !== '') {
            $where[]              = "A.created_date >= :date_from";
            $params[':date_from'] = $dateFrom;
        }
        if ($dateTo !== '') {
            $where[]            = "A.created_date <= :date_to";
            $params[':date_to'] = $dateTo . ' 23:59:59';
        }

        $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $joinClause  = 'FROM stock_in A LEFT JOIN drugs_store D ON A.drug_code = D.drug_code 
        INNER JOIN suppliers S ON A.supplier = S.code
        ';

        $countStmt = $this->db->prepare("SELECT COUNT(*) $joinClause $whereClause");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT 
                    A.id, 
                    A.drug_code,
                    D.drug_name,
                    A.lot_number,
                    A.qty,
                    A.unit_price,
                    S.supplier_name AS supplier, 
                    A.created_date
             $joinClause 
             $whereClause
             ORDER BY A.created_date DESC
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

    /** GET /stock-in/{id} */
    public function show(int $id): void {
        $stmt = $this->db->prepare(
            "SELECT id, drug_code, lot_number, qty, unit_price, supplier, created_date FROM stock_in WHERE id = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) Response::notFound('Stock-in record not found');
        Response::success($row);
    }


    private function updateReceiveStock(int $insertId, int $qty): void {
        $this->db->prepare(
            "UPDATE stock_in SET receive_stock = :qty, updated_date = NOW() WHERE id=:id"
        )->execute([
            ':qty' => $qty,
            ':id'  => $insertId,
        ]);
    }

    /** POST /stock-in */
    public function store(): void {
        $body = $this->getBody();
        if (empty($body['drug_code'])) Response::error("Field 'drug_code' is required");
        if (!isset($body['qty']) || (int)$body['qty'] <= 0) Response::error("Field 'qty' must be a positive integer");

        $lotNumber = $this->generateLotNumber();

        $createdDate  = $body['created_date']  ?? date('Y-m-d H:i:s');
        $receivedDate = $body['received_date'] ?? date('Y-m-d H:i:s');

        $expireDay   = $this->getExpireDayByDrugCode($body['drug_code']);
        $expiredDate = $expireDay > 0
            ? date('Y-m-d H:i:s', strtotime($receivedDate . " +{$expireDay} days"))
            : null;

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                "INSERT INTO stock_in (
                        drug_code,
                        lot_number,
                        qty,
                        unit_price,
                        supplier,
                        created_date,
                        received_date,
                        expired_date
                )
                 VALUES (
                        :drug_code,
                        :lot_number,
                        :qty, 
                        :unit_price,
                        :supplier,
                        :created_date,
                        :received_date,
                        :expired_date
                )"
            )->execute([
                ':drug_code'    => $body['drug_code'],
                ':lot_number'   => $lotNumber,
                ':qty'          => (int)$body['qty'],
                ':unit_price'   => (float)$body['unit_price'] ?? 0,
                ':supplier'     => $body['supplier']  ?? null,
                ':created_date' => $createdDate,
                ':received_date' => $receivedDate,
                ':expired_date' => $expiredDate,
            ]);

            $insertId = (int)$this->db->lastInsertId();

            $this->updateReceiveStock($insertId, (int)$body['qty']);

            $this->db->prepare(
                "UPDATE drugs_store SET stock = stock + :qty, updated_date = NOW() WHERE drug_code = :drug_code"
            )->execute([
                ':qty'       => (int)$body['qty'],
                ':drug_code' => $body['drug_code']
            ]);

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            Response::error('Failed to create stock-in: ' . $e->getMessage(), 500);
        }

        $this->show($insertId);
    }

    /** PUT /stock-in/{id} */
    public function update(int $id): void {
        $body = $this->getBody();

        $stmt = $this->db->prepare("SELECT id FROM stock_in WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) Response::notFound('Stock-in record not found');

        if (isset($body['qty']) && (int)$body['qty'] <= 0) {
            Response::error("Field 'qty' must be a positive integer");
        }

        $expireDay   = $this->getExpireDayByDrugCode($body['drug_code']);
        $expiredDate = $expireDay > 0
            ? date('Y-m-d H:i:s', strtotime($receivedDate . " +{$expireDay} days"))
            : null;

        $this->db->prepare("
            UPDATE stock_in SET
                drug_code    = COALESCE(:drug_code,    drug_code),
                lot_number   = COALESCE(:lot_number,   lot_number),
                qty          = COALESCE(:qty,          qty),
                unit_price   = COALESCE(:unit_price,   unit_price),
                supplier     = COALESCE(:supplier,     supplier),
                created_date = COALESCE(:created_date, created_date),
                received_date = COALESCE(:received_date, received_date),
                expired_date = COALESCE(:expired_date, expired_date)
            WHERE id = :id  
        ")->execute([
            ':drug_code'    => $body['drug_code']    ?? null,
            ':lot_number'   => $body['lot_number']   ?? null,
            ':qty'          => isset($body['qty']) ? (int)$body['qty'] : null,
            ':unit_price'   => isset($body['unit_price']) ? (float)$body['unit_price'] : null,  
            ':supplier'     => $body['supplier']     ?? null,
            ':created_date' => $body['created_date'] ?? null,
            ':received_date' => $body['received_date'] ?? null,
            ':expired_date' => $expiredDate,
            ':id'           => $id,
        ]);

        $this->show($id);
    }

    /** DELETE /stock-in/{id} */
    public function destroy(int $id): void {
        $stmt = $this->db->prepare("SELECT drug_code, qty FROM stock_in WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) Response::notFound('Stock-in record not found');

        $this->db->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM stock_in WHERE id = :id")
                ->execute([':id' => $id]);

            $this->db->prepare(
                "UPDATE drugs_store SET stock = stock - :qty, updated_date = NOW() WHERE drug_code = :drug_code"
            )->execute([':qty' => (int)$row['qty'], ':drug_code' => $row['drug_code']]);

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            Response::error('Failed to cancel stock-in: ' . $e->getMessage(), 500);
        }

        Response::success(null, 'Stock-in record cancelled successfully');
    }

    /** GET /stock-in/lots?drug_code= */
    public function lotsByDrugCode(): void {
        $drugCode = trim($_GET['drug_code'] ?? '');

        if ($drugCode === '') {
            Response::error("Parameter 'drug_code' is required");
        }

        $stmt = $this->db->prepare("
            SELECT 
                lot_number, 
                qty, 
                unit_price,
                created_date,
                expired_date
            FROM stock_in
            WHERE drug_code = :drug_code
            ORDER BY created_date DESC LIMIT 100
        ");
        $stmt->execute([':drug_code' => $drugCode]);
        Response::success($stmt->fetchAll());
    }

    private function getExpireDayByDrugCode(string $drug_code): int {
        $stmt = $this->db->prepare('SELECT expire_day FROM drugs_store WHERE drug_code = :drug_code LIMIT 1');
        $stmt->execute([':drug_code' => $drug_code]);
        $row = $stmt->fetch();
        return $row ? (int)$row['expire_day'] : 0;
    }

    private function generateLotNumber(): string {
        return 'LOT-' . strtoupper(bin2hex(random_bytes(8)));
    }

    private function getBody(): array {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        if (json_last_error() !== JSON_ERROR_NONE) Response::error('Invalid JSON body');
        return $body;
    }
}
