<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';

class NotificationsController {
    private PDO $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function index(): void {
        $stmt = $this->db->prepare("
            SELECT n.*, d.drug_name, d.unit
            FROM notifications n
            LEFT JOIN drugs_store d ON d.drug_code = n.drug_code
            ORDER BY n.created_date DESC
        ");
        $stmt->execute();
        Response::success($stmt->fetchAll());
    }

    

    public function store(): void {
        $body = $this->getBody();
        $required = ['drug_code', 'lot_number', 'qty'];
        foreach ($required as $field) {
            if (!isset($body[$field]) || $body[$field] === '') Response::error("Field '$field' is required");
        }

        // Get current stock
        $stockStmt = $this->db->prepare("SELECT stock FROM drugs_store WHERE drug_code = :code");
        $stockStmt->execute([':code' => $body['drug_code']]);
        $drug = $stockStmt->fetch();
        if (!$drug) Response::notFound('Drug not found with given drug_code');

        $newStock = $drug['stock'] - (int)$body['qty'];
        if ($newStock < 0) Response::error('Insufficient stock: available ' . $drug['stock']);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                INSERT INTO notifications (
                            drug_code, 
                            lot_number,
                            qty,
                            stock,
                            reason,
                            description,
                            created_date,
                            updated_date
                )
                VALUES (
                            :drug_code,
                            :lot_number,
                            :qty,
                            :stock,
                            :reason,
                            :description, 
                            NOW(), 
                            NOW()
                    )
            ");
            $stmt->execute([
                ':drug_code'  => $body['drug_code'],
                ':lot_number' => $body['lot_number'],
                ':qty'        => (int)$body['qty'],
                ':stock'      => $newStock,
                ':reason'     => $body['reason'] ?? null,
                ':description' => $body['description'] ?? null,
            ]);

            // Update drug stock
            $this->db->prepare("
                UPDATE drugs_store SET stock = :stock, updated_date = NOW() WHERE drug_code = :code
            ")->execute([':stock' => $newStock, ':code' => $body['drug_code']]);

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            Response::error('Failed to create notification: ' . $e->getMessage(), 500);
        }

        Response::created(['new_stock' => $newStock], 'Stock updated successfully');
    }

    public function delete(int $id): void {
        $stmt = $this->db->prepare("SELECT drug_code, lot_number, qty FROM notifications WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $notification = $stmt->fetch();
        if (!$notification) Response::notFound('Notification not found');

        $this->db->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM notifications WHERE id = :id")
                ->execute([':id' => $id]);

            // Restore qty in stock_in by lot_number
            $this->db->prepare("
                UPDATE stock_in
                SET qty = qty + :qty
                WHERE lot_number = :lot_number
            ")->execute([':qty' => $notification['qty'], ':lot_number' => $notification['lot_number']]);

            // Add qty back to drugs_store and update updated_date
            $this->db->prepare("
                UPDATE drugs_store
                SET stock = stock + :qty, updated_date = NOW()
                WHERE drug_code = :code
            ")->execute([':qty' => $notification['qty'], ':code' => $notification['drug_code']]);

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            Response::error('Failed to delete notification: ' . $e->getMessage(), 500);
        }

        Response::success(null, 'Notification deleted and stock restored');
    }

    private function getBody(): array {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        if (json_last_error() !== JSON_ERROR_NONE) Response::error('Invalid JSON body');
        return $body;
    }
}
