<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class OrderItem extends Model {
    /**
     * Add an item to an order
     */
    public function create(array $data): int|string|false {
        $db = $this->getDb();

        $sql = "INSERT INTO order_items (order_id, product_id, quantity)
                VALUES (:order_id, :product_id, :quantity)";
        $isPgsql = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
        if ($isPgsql) {
            $sql .= " RETURNING id";
        }

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':order_id', (int)$data['order_id'], PDO::PARAM_INT);
        $stmt->bindValue(':product_id', (int)$data['product_id'], PDO::PARAM_INT);
        $stmt->bindValue(':quantity', max(1, (int)$data['quantity']), PDO::PARAM_INT);
        $success = $stmt->execute();

        if (!$success) {
            return false;
        }
        return $isPgsql ? (int)$stmt->fetchColumn() : $db->lastInsertId();
    }

    /**
     * Get all items for a given order from vw_order_items_details
     */
    public function findByOrder(int|string $orderId): array {
        $stmt = $this->getDb()->prepare(
            "SELECT *
             FROM order_items_details_v
             WHERE order_id = :order_id
             ORDER BY id ASC"
        );
        $stmt->execute([':order_id' => (int)$orderId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
