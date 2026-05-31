<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';

class ReportController {
    private PDO $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // ── shared helpers ────────────────────────────────────────────────────────

    private function dateParams(array &$where, array &$params, string $col = 'A.created_date'): void {
        if (!empty($_GET['date_from'])) {
            $where[] = "$col >= :date_from";
            $params[':date_from'] = $_GET['date_from'];
        }
        if (!empty($_GET['date_to'])) {
            $where[] = "$col <= :date_to";
            $params[':date_to'] = $_GET['date_to'] . ' 23:59:59';
        }
    }

    private function paginate(string $sql, array $countSql_params, string $countSql, array $params): void {
        $page   = max(1, (int)($_GET['page']  ?? 1));
        $limit  = min(500, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $cStmt = $this->db->prepare($countSql);
        $cStmt->execute($countSql_params);
        $total = (int)$cStmt->fetchColumn();

        $stmt = $this->db->prepare("$sql LIMIT :limit OFFSET :offset");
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

    // ── GET /reports/drug-expense ─────────────────────────────────────────────
    public function drugExpense(): void {
        $where  = [];
        $params = [];

        $this->dateParams($where, $params, 'A.created_date');

        if (!empty($_GET['drug_code'])) {
            $where[] = 'A.drug_code = :drug_code';
            $params[':drug_code'] = $_GET['drug_code'];
        }
        if (!empty($_GET['drug_type'])) {
            $where[] = 'D.code = :drug_type';
            $params[':drug_type'] = $_GET['drug_type'];
        }

        $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "
            SELECT
                A.created_date,
                A.drug_code,
                C.drug_name,
                D.drug_type,
                A.quantity
            FROM opd_drugs_trans A
            INNER JOIN opd         B ON A.opd_no    = B.id
            INNER JOIN drugs_store C ON A.drug_code = C.drug_code
            INNER JOIN drug_type   D ON CAST(TRIM(C.drug_type) AS CHAR(10)) = CAST(TRIM(D.code) AS CHAR(10))
            $w
            ORDER BY A.created_date DESC
        ";

        $countSql = "
            SELECT COUNT(*) FROM opd_drugs_trans A
            INNER JOIN opd         B ON A.opd_no    = B.id
            INNER JOIN drugs_store C ON A.drug_code = C.drug_code
            INNER JOIN drug_type   D ON CAST(TRIM(C.drug_type) AS CHAR(10)) = CAST(TRIM(D.code) AS CHAR(10))
            $w
        ";

        $this->paginate($sql, $params, $countSql, $params);
    }

    // ── GET /reports/opd ──────────────────────────────────────────────────────
    public function opd(): void {
        $where  = [];
        $params = [];

        $this->dateParams($where, $params, 'A.admiss_date');

        if (!empty($_GET['department'])) {
            $where[] = 'B.department = :department';
            $params[':department'] = $_GET['department'];
        }
        if (!empty($_GET['shift_type'])) {
            $where[] = 'A.shift_type = :shift_type';
            $params[':shift_type'] = $_GET['shift_type'];
        }
        if (!empty($_GET['symtomp_group'])) {
            $where[] = 'A.symtomp_group = :symtomp_group';
            $params[':symtomp_group'] = $_GET['symtomp_group'];
        }

        $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "
            SELECT
                A.admiss_date,
                E.name_th   AS symptom_group,
                F.`reason_name` AS reason,
		        A.`reason` AS reason_code,
                A.symptom,
                C.department_name,
                D.shift_name
            FROM opd A
            INNER JOIN patients     B ON A.patient_code   = B.code
            INNER JOIN departments  C ON B.department     = C.code
            INNER JOIN shift_types  D ON A.shift_type     = D.code
            INNER JOIN symtom_groups E ON A.symtomp_group = E.code
            INNER JOIN reasons F ON A.`reason`=F.`code`
            $w
            ORDER BY A.admiss_date DESC
        ";

        $countSql = "
            SELECT COUNT(*) FROM opd A
            INNER JOIN patients     B ON A.patient_code   = B.code
            INNER JOIN departments  C ON B.department     = C.code
            INNER JOIN shift_types  D ON A.shift_type     = D.code
            INNER JOIN symtom_groups E ON A.symtomp_group = E.code
            $w
        ";

        $this->paginate($sql, $params, $countSql, $params);
    }

    // ── GET /reports/stock-in ─────────────────────────────────────────────────
    public function stockIn(): void {
        $where  = [];
        $params = [];

        $this->dateParams($where, $params, 'A.received_date');

        if (!empty($_GET['drug_code'])) {
            $where[] = 'A.drug_code = :drug_code';
            $params[':drug_code'] = $_GET['drug_code'];
        }
        if (!empty($_GET['supplier'])) {
            $where[] = 'A.supplier = :supplier';
            $params[':supplier'] = $_GET['supplier'];
        }

        $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "
            SELECT
                A.drug_code,
                B.drug_name,
                A.lot_number,
                A.receive_stock,
                A.received_date,
                C.supplier_name,
                B.drug_type,
                D.drug_type AS drug_type_name
            FROM stock_in   A
            INNER JOIN drugs_store B ON A.drug_code = B.drug_code
            INNER JOIN suppliers   C ON A.supplier  = C.code
            INNER JOIN drug_type   D ON B.drug_type = D.code
            $w
            ORDER BY A.received_date DESC
        ";

        $countSql = "
            SELECT COUNT(*) FROM stock_in A
            INNER JOIN drugs_store B ON A.drug_code = B.drug_code
            INNER JOIN suppliers   C ON A.supplier  = C.code
            INNER JOIN drug_type   D ON B.drug_type = D.code
            $w
        ";

        $this->paginate($sql, $params, $countSql, $params);
    }

    // ── GET /reports/opd-crosstab ─────────────────────────────────────────────
    public function opdCrosstab(): void {
        $where  = [];
        $params = [];

        $this->dateParams($where, $params, 'A.admiss_date');

        if (!empty($_GET['customer_code'])) {
            $where[] = 'B.customer_code = :customer_code';
            $params[':customer_code'] = $_GET['customer_code'];
        }

        $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "
            SELECT
                A.id,
                A.admiss_date,
                D.name_th        AS symptom,
                B.gender,
                B.customer_code,
                F.company_name,
                A.charge,
                (
                    SELECT SUM(T.Total_price)
                    FROM opd_drugs_trans T
                    WHERE T.opd_no = A.id
                ) AS drug_charge
            FROM opd A
            INNER JOIN patients       B ON A.patient_code   = B.code
            INNER JOIN departments    C ON B.department      = C.code
            INNER JOIN symtom_groups  D ON A.symtomp_group   = D.code
            LEFT  JOIN company_profiles F ON B.customer_code = F.code
            $w
            ORDER BY A.admiss_date DESC
        ";

        $countSql = "
            SELECT COUNT(*)
            FROM opd A
            INNER JOIN patients       B ON A.patient_code   = B.code
            INNER JOIN departments    C ON B.department      = C.code
            INNER JOIN symtom_groups  D ON A.symtomp_group   = D.code
            LEFT  JOIN company_profiles F ON B.customer_code = F.code
            $w
        ";

        $this->paginate($sql, $params, $countSql, $params);
    }

    // ── GET /reports/department-crosstab ──────────────────────────────────────────────
    public function departmentCrosstab(): void {
        $where  = [];
        $params = [];

        $this->dateParams($where, $params, 'A.admiss_date');

        if (!empty($_GET['department_code'])) {
            $where[] = 'D.code LIKE :department_code';
            $params[':department_code'] = $_GET['department_code'] . '%';
        }

        $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "
            SELECT
                A.id,
                A.admiss_date,
                D.department_name,
                CAST(COALESCE(A.charge, 0) AS UNSIGNED)                   AS charge,
                C.company_name,
                C.code AS company_code,
                CAST(COALESCE((
                    SELECT SUM(total_price)
                    FROM opd_drugs_trans
                    WHERE opd_no = A.id
                ), 0) AS UNSIGNED)                                         AS drug_charge,
                1 AS count_no
            FROM opd A
            INNER JOIN patients          B ON A.patient_code  = B.code
            INNER JOIN company_profiles  C ON B.customer_code = C.code
            INNER JOIN departments       D ON B.department     = D.code
            $w
            ORDER BY A.admiss_date DESC
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->execute();

        Response::success($stmt->fetchAll());
    }

    // ── GET /reports/notifications ────────────────────────────────────────────
    public function notifications(): void {
        $where  = [];
        $params = [];

        $this->dateParams($where, $params, 'A.created_date');

        if (!empty($_GET['drug_code'])) {
            $where[] = 'A.drug_code = :drug_code';
            $params[':drug_code'] = $_GET['drug_code'];
        }
        if (!empty($_GET['reason'])) {
            $where[] = 'A.reason = :reason';
            $params[':reason'] = $_GET['reason'];
        }

        $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "
            SELECT
                A.drug_code,
                B.drug_name,
                C.drug_type,
                A.created_date,
                A.qty,
                D.reason_name_th AS reason
            FROM notifications A
            INNER JOIN drugs_store B ON A.drug_code = B.drug_code
            INNER JOIN drug_type   C ON B.drug_type = C.code
            INNER JOIN case_adjusts D ON A.reason   = D.code
            $w
            ORDER BY A.created_date DESC
        ";

        $countSql = "
            SELECT COUNT(*) FROM notifications A
            INNER JOIN drugs_store B ON A.drug_code = B.drug_code
            INNER JOIN drug_type   C ON B.drug_type = C.code
            INNER JOIN case_adjusts D ON A.reason   = D.code
            $w
        ";

        $this->paginate($sql, $params, $countSql, $params);
    }
}
